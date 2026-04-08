<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_requests(array $parts): void {
  $user = require_login();
  $pdo = db();

  // CREATE REQUEST
  if (count($parts)===1 && $_SERVER['REQUEST_METHOD']==='POST') {
    $description = trim((string)field('description',''));
    $terminal_id = (int)field('terminal_id',0);
    $lost_location = trim((string)field('lost_location',''));
    $lost_datetime = trim((string)field('lost_datetime',''));
    $requester_name = trim((string)field('requester_name',''));

    $requester_phone = trim((string)field('requester_phone',''));
    $requester_email = trim((string)field('requester_email',''));
    $requester_national_id = trim((string)field('requester_national_id',''));

    if ($description==='' || $terminal_id<=0 || $lost_location==='' || $lost_datetime==='' || $requester_name==='') {
      json_out(['error'=>'Missing required fields'], 400);
    }

    $lost_datetime = str_replace('T',' ', $lost_datetime);
    $photo_path = save_image_upload('photo', __DIR__ . '/../uploads/items', '/uploads/items');

    $stmt = $pdo->prepare("
      INSERT INTO requests(
        photo_path,description,terminal_id,lost_location,lost_datetime,
        requester_name,requester_phone,requester_email,requester_national_id,
        status,created_by
      ) VALUES (?,?,?,?,?,?,?,?,?,'open',?)
    ");
    $stmt->execute([
      $photo_path,$description,$terminal_id,$lost_location,$lost_datetime,
      $requester_name,
      ($requester_phone!==''?$requester_phone:null),
      ($requester_email!==''?$requester_email:null),
      ($requester_national_id!==''?$requester_national_id:null),
      $user['id']
    ]);

    json_out(['ok'=>true,'id'=>(int)$pdo->lastInsertId()], 201);
  }

  // LIST REQUESTS
  if (count($parts)===1 && $_SERVER['REQUEST_METHOD']==='GET') {
    $status = trim($_GET['status'] ?? 'open');
    $q = trim($_GET['q'] ?? '');

    $where=[]; $params=[];
    if (in_array($status,['open','closed','matched'],true)) { $where[]="r.status=?"; $params[]=$status; }
    if ($q!=='') { $where[]="(r.description LIKE ? OR r.requester_name LIKE ? OR r.lost_location LIKE ?)"; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; }

    $sql = "
      SELECT r.id,r.description,r.lost_location,r.lost_datetime,r.photo_path,
             r.requester_name,r.status,r.created_at,t.name terminal,
             r.matched_item_id
      FROM requests r JOIN terminals t ON t.id=r.terminal_id
    ";
    if ($where) $sql .= " WHERE ".implode(" AND ",$where);
    $sql .= " ORDER BY r.created_at DESC LIMIT 300";

    $st=$pdo->prepare($sql);
    $st->execute($params);
    json_out(['requests'=>$st->fetchAll()]);
  }

  // REQUEST DETAILS
  if (count($parts)===2 && $_SERVER['REQUEST_METHOD']==='GET') {
    $id = route_param_id($parts,1);

    $st = $pdo->prepare("
      SELECT r.*, t.name terminal, u.full_name created_by_name
      FROM requests r
      JOIN terminals t ON t.id=r.terminal_id
      JOIN users u ON u.id=r.created_by
      WHERE r.id=?
    ");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) json_out(['error'=>'Request not found'], 404);

    json_out(['request'=>$r]);
  }

  // CONVERT REQUEST -> FOUND ITEM (request closes + disappears from open list)
  if (count($parts)===3 && $parts[2]==='convert' && $_SERVER['REQUEST_METHOD']==='POST') {
    $id = route_param_id($parts,1);

    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT * FROM requests WHERE id=? FOR UPDATE");
    $st->execute([$id]);
    $req = $st->fetch();
    if (!$req) { $pdo->rollBack(); json_out(['error'=>'Request not found'], 404); }
    if ($req['status']!=='open') { $pdo->rollBack(); json_out(['error'=>'Request not open'], 400); }

    $title = mb_substr((string)$req['description'], 0, 160);

    $pdo->prepare("
      INSERT INTO items(title,terminal_id,status,photo_path,created_by,found_by,request_id)
      VALUES(?,?,'found',?,?,?,?)
    ")->execute([
      $title,
      $req['terminal_id'],
      $req['photo_path'],
      $user['id'],
      $user['id'],
      $id
    ]);
    $itemId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO status_history(item_id,from_status,to_status,note,changed_by)
      VALUES(?,?,?,?,?)")->execute([$itemId,'found','found','Created from request #'.$id.' (request closed)', $user['id']]);

    $pdo->prepare("UPDATE requests SET status='closed', matched_item_id=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
      ->execute([$itemId,$id]);

    $pdo->commit();
    json_out(['ok'=>true,'item_id'=>$itemId]);
  }

  json_out(['error'=>'Not found'], 404);
}
