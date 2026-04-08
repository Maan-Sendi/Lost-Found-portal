<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_search(array $parts): void {
  require_login();
  if ($_SERVER['REQUEST_METHOD']!=='GET') json_out(['error'=>'Method not allowed'],405);

  $pdo=db();
  $q=trim($_GET['q'] ?? '');
  if($q==='') json_out(['items'=>[],'requests'=>[]]);

  $limit=10;

  $itemsSql="
    SELECT i.id,i.title,i.status,i.photo_path,t.name terminal,i.created_at
    FROM items i JOIN terminals t ON t.id=i.terminal_id
    WHERE i.archived_at IS NULL
      AND (i.title LIKE ? ".(ctype_digit($q)?" OR i.id=?":"").")
    ORDER BY COALESCE(i.updated_at,i.created_at) DESC
    LIMIT $limit
  ";
  $st=$pdo->prepare($itemsSql);
  if(ctype_digit($q)) $st->execute(["%$q%",(int)$q]); else $st->execute(["%$q%"]);
  $items=$st->fetchAll();

  $reqSql="
    SELECT r.id,r.description,r.lost_location,r.lost_datetime,r.status,t.name terminal,r.created_at
    FROM requests r JOIN terminals t ON t.id=r.terminal_id
    WHERE r.status='open'
      AND (r.description LIKE ? OR r.requester_name LIKE ? OR r.lost_location LIKE ? ".(ctype_digit($q)?" OR r.id=?":"").")
    ORDER BY r.created_at DESC
    LIMIT $limit
  ";
  $st2=$pdo->prepare($reqSql);
  if(ctype_digit($q)) $st2->execute(["%$q%","%$q%","%$q%",(int)$q]); else $st2->execute(["%$q%","%$q%","%$q%"]);
  $reqs=$st2->fetchAll();

  json_out(['items'=>$items,'requests'=>$reqs]);
}
