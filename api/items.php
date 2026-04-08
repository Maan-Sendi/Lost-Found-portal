<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_items(array $parts): void {
  $user = require_login();
  $pdo = db();

  // CREATE
  if (count($parts)===1 && $_SERVER['REQUEST_METHOD']==='POST') {
    $title = trim((string)field('title',''));
    $terminal_id = (int)field('terminal_id',0);
    $found_by = (int)field('found_by',0);
    $request_id = (int)field('request_id',0);

    if ($title==='' || $terminal_id<=0) json_out(['error'=>'Missing required fields'], 400);

    $photo_path = save_image_upload('photo', __DIR__ . '/../uploads/items', '/uploads/items');

    $pdo->beginTransaction();

    $status = 'lost';
    $request_id_to_save = null;

    if ($request_id>0) {
      $rq = $pdo->prepare("SELECT status FROM requests WHERE id=? FOR UPDATE");
      $rq->execute([$request_id]);
      $r = $rq->fetch();
      if (!$r) { $pdo->rollBack(); json_out(['error'=>'Request not found'], 404); }
      if ($r['status']!=='open') { $pdo->rollBack(); json_out(['error'=>'Request is not open'], 400); }

      // Found item that matches a request should go to FOUND (awaiting requester claim)
      $status = 'found';
      $request_id_to_save = $request_id;
    }

    $foundByVal = ($found_by>0 ? $found_by : (int)$user['id']);

    $pdo->prepare("
      INSERT INTO items(title,terminal_id,status,photo_path,created_by,found_by,request_id)
      VALUES(?,?,?,?,?,?,?)
    ")->execute([
      $title,
      $terminal_id,
      $status,
      $photo_path,
      $user['id'],
      $foundByVal,
      $request_id_to_save
    ]);

    $id = (int)$pdo->lastInsertId();

    $note = ($request_id_to_save) ? "Item registered and linked request #$request_id_to_save (request closed)" : "Item registered";
    $pdo->prepare("INSERT INTO status_history(item_id,from_status,to_status,note,changed_by) VALUES(?,?,?,?,?)")
      ->execute([$id,$status,$status,$note,$user['id']]);

    if ($request_id_to_save) {
      $pdo->prepare("UPDATE requests SET status='closed', matched_item_id=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
        ->execute([$id,$request_id_to_save]);
    }

    $pdo->commit();
    json_out(['ok'=>true,'id'=>$id], 201);
  }

  // LIST
  if (count($parts)===1 && $_SERVER['REQUEST_METHOD']==='GET') {
    $statusRaw = trim($_GET['status'] ?? '');
    $q = trim($_GET['q'] ?? '');
    $terminal_id = (int)($_GET['terminal_id'] ?? 0);
    $archived = trim($_GET['archived'] ?? ''); // only / with / default exclude

    $where=[]; $params=[];

    if ($statusRaw!=='') {
      $arr = array_values(array_filter(array_map('trim', explode(',', $statusRaw))));
      $valid = ['lost','found','claimed'];
      $arr = array_values(array_filter($arr, fn($s)=>in_array($s,$valid,true)));

      if (count($arr)===1) { $where[]="i.status=?"; $params[]=$arr[0]; }
      elseif (count($arr)>1) {
        $where[]="i.status IN (".implode(",", array_fill(0,count($arr),"?")).")";
        foreach($arr as $s) $params[]=$s;
      }
    }

    if ($q!=='') {
      if (ctype_digit($q)) { $where[]="(i.title LIKE ? OR i.id=?)"; $params[]="%$q%"; $params[]=(int)$q; }
      else { $where[]="i.title LIKE ?"; $params[]="%$q%"; }
    }

    if ($terminal_id>0) { $where[]="i.terminal_id=?"; $params[]=$terminal_id; }

    if ($archived==='only') $where[]="i.archived_at IS NOT NULL";
    elseif ($archived==='with') { /* include all */ }
    else $where[]="i.archived_at IS NULL";

    $sql = "
      SELECT i.id,i.title,i.status,i.photo_path,i.created_at,i.updated_at,
             i.archived_at,i.request_id,
             t.name terminal,
             i.claimer_name,i.claimer_phone,i.claimer_email,i.claimer_national_id,i.claimed_at
      FROM items i
      JOIN terminals t ON t.id=i.terminal_id
    ";
    if ($where) $sql .= " WHERE ".implode(" AND ",$where);
    $sql .= " ORDER BY COALESCE(i.updated_at,i.created_at) DESC LIMIT 400";

    $st=$pdo->prepare($sql);
    $st->execute($params);
    json_out(['items'=>$st->fetchAll()]);
  }

  // DETAILS + HISTORY
  if (count($parts)===2 && $_SERVER['REQUEST_METHOD']==='GET') {
    $id = route_param_id($parts,1);

    $st = $pdo->prepare("
      SELECT i.*, t.name terminal
      FROM items i JOIN terminals t ON t.id=i.terminal_id
      WHERE i.id=?
    ");
    $st->execute([$id]);
    $item=$st->fetch();
    if(!$item) json_out(['error'=>'Item not found'],404);

    $h = $pdo->prepare("
      SELECT sh.from_status,sh.to_status,sh.note,sh.changed_at,u.full_name changed_by_name
      FROM status_history sh JOIN users u ON u.id=sh.changed_by
      WHERE sh.item_id=? ORDER BY sh.changed_at DESC
    ");
    $h->execute([$id]);

    json_out(['item'=>$item,'history'=>$h->fetchAll()]);
  }

  // STATUS CHANGE
  if (count($parts)===3 && $parts[2]==='status' && $_SERVER['REQUEST_METHOD']==='POST') {
    $id = route_param_id($parts,1);
    $new = trim((string)field('new_status',''));
    $note = trim((string)field('note',''));

    if(!in_array($new,['lost','found','claimed'],true)) json_out(['error'=>'Invalid status'],400);

    $claimer_name = trim((string)field('claimer_name',''));
    $claimer_nid = trim((string)field('claimer_national_id',''));
    $claimer_phone = trim((string)field('claimer_phone',''));
    $claimer_email = trim((string)field('claimer_email',''));

    $pdo->beginTransaction();

    $cur=$pdo->prepare("SELECT status, archived_at FROM items WHERE id=? FOR UPDATE");
    $cur->execute([$id]);
    $row=$cur->fetch();
    if(!$row){ $pdo->rollBack(); json_out(['error'=>'Item not found'],404); }
    if($row['archived_at']!==null){ $pdo->rollBack(); json_out(['error'=>'Item is archived'],400); }

    $old=$row['status'];

    if($new==='claimed' && $old!=='found'){ $pdo->rollBack(); json_out(['error'=>"Item must be 'found' before claimed"],400); }

    if($new==='claimed'){
      if($claimer_name===''||$claimer_nid===''||$claimer_phone===''||$claimer_email===''){
        $pdo->rollBack(); json_out(['error'=>'Claim requires name, national ID, phone, email'],400);
      }
      $pdo->prepare("
        UPDATE items SET status='claimed',
          claimer_name=?, claimer_national_id=?, claimer_phone=?, claimer_email=?,
          claimed_at=NOW(), updated_at=CURRENT_TIMESTAMP
        WHERE id=?
      ")->execute([$claimer_name,$claimer_nid,$claimer_phone,$claimer_email,$id]);
    } elseif ($new==='found') {
      // Start claim: capture who started the claim
      $pdo->prepare("UPDATE items SET status='found', found_by=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
        ->execute([(int)$user['id'], $id]);

      if($old==='claimed'){
        $pdo->prepare("UPDATE items SET claimer_name=NULL, claimer_national_id=NULL, claimer_phone=NULL, claimer_email=NULL, claimed_at=NULL WHERE id=?")
          ->execute([$id]);
      }
    } else {
      $pdo->prepare("UPDATE items SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
        ->execute([$new,$id]);

      if($old==='claimed'){
        $pdo->prepare("UPDATE items SET claimer_name=NULL, claimer_national_id=NULL, claimer_phone=NULL, claimer_email=NULL, claimed_at=NULL WHERE id=?")
          ->execute([$id]);
      }
    }

    $pdo->prepare("INSERT INTO status_history(item_id,from_status,to_status,note,changed_by) VALUES(?,?,?,?,?)")
      ->execute([$id,$old,$new,($note!==''?$note:null),(int)$user['id']]);

    $pdo->commit();
    json_out(['ok'=>true]);
  }

  // ARCHIVE (soft delete)
  if (count($parts)===3 && $parts[2]==='archive' && $_SERVER['REQUEST_METHOD']==='POST') {
    $id = route_param_id($parts,1);

    $pdo->beginTransaction();
    $st=$pdo->prepare("SELECT status, archived_at FROM items WHERE id=? FOR UPDATE");
    $st->execute([$id]);
    $it=$st->fetch();
    if(!$it){ $pdo->rollBack(); json_out(['error'=>'Item not found'],404); }
    if($it['archived_at']!==null){ $pdo->rollBack(); json_out(['error'=>'Already archived'],400); }

    $pdo->prepare("UPDATE items SET archived_at=NOW(), archived_by=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
      ->execute([(int)$user['id'],$id]);

    $pdo->prepare("INSERT INTO status_history(item_id,from_status,to_status,note,changed_by) VALUES(?,?,?,?,?)")
      ->execute([$id,$it['status'],$it['status'],'Item archived',(int)$user['id']]);

    $pdo->commit();
    json_out(['ok'=>true]);
  }

  // RESTORE (admin)
  if (count($parts)===3 && $parts[2]==='restore' && $_SERVER['REQUEST_METHOD']==='POST') {
    require_admin();
    $id = route_param_id($parts,1);

    $pdo->beginTransaction();
    $st=$pdo->prepare("SELECT status, archived_at FROM items WHERE id=? FOR UPDATE");
    $st->execute([$id]);
    $it=$st->fetch();
    if(!$it){ $pdo->rollBack(); json_out(['error'=>'Item not found'],404); }
    if($it['archived_at']===null){ $pdo->rollBack(); json_out(['error'=>'Not archived'],400); }

    $pdo->prepare("UPDATE items SET archived_at=NULL, archived_by=NULL, updated_at=CURRENT_TIMESTAMP WHERE id=?")
      ->execute([$id]);

    $pdo->prepare("INSERT INTO status_history(item_id,from_status,to_status,note,changed_by) VALUES(?,?,?,?,?)")
      ->execute([$id,$it['status'],$it['status'],'Item restored',(int)$_SESSION['uid']]);

    $pdo->commit();
    json_out(['ok'=>true]);
  }

  json_out(['error'=>'Not found'],404);
}
