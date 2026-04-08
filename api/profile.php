<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_profile(array $parts): void {
  $me = require_login();
  $pdo = db();

  if ($_SERVER['REQUEST_METHOD']==='GET') {
    $st=$pdo->prepare("SELECT id,full_name,username,role,phone,email,photo_path,national_id,age,sex,created_at FROM users WHERE id=?");
    $st->execute([(int)$me['id']]);
    $u=$st->fetch();
    if(!$u) json_out(['error'=>'User not found'],404);

    $cutoff = date('Y-m-d H:i:s', time() - 7*86400);

    $hist = $pdo->prepare("
      (SELECT sh.changed_at ts,'item' kind,sh.item_id ref_id,i.title title,sh.from_status,sh.to_status,sh.note
       FROM status_history sh JOIN items i ON i.id=sh.item_id
       WHERE sh.changed_by=? AND sh.changed_at>=?
      )
      UNION ALL
      (SELECT r.created_at ts,'request' kind,r.id ref_id,r.description title,NULL,NULL, CONCAT('Request created: ', r.lost_location)
       FROM requests r
       WHERE r.created_by=? AND r.created_at>=?
      )
      ORDER BY ts DESC LIMIT 80
    ");
    $hist->execute([(int)$me['id'],$cutoff,(int)$me['id'],$cutoff]);

    json_out(['user'=>$u,'history'=>$hist->fetchAll()]);
  }

  if ($_SERVER['REQUEST_METHOD']==='POST') {
    $username = trim((string)field('username',''));
    $phone = trim((string)field('phone',''));
    $email = trim((string)field('email',''));
    $new_password = (string)field('new_password','');

    if ($username==='') json_out(['error'=>'Username is required'],400);
    if ($new_password!=='' && strlen($new_password)<6) json_out(['error'=>'Password must be 6+ chars'],400);

    $photo_path = save_image_upload('photo', __DIR__ . '/../uploads/users', '/uploads/users');

    $sql="UPDATE users SET username=?, phone=?, email=?";
    $params=[
      $username,
      ($phone!==''?$phone:null),
      ($email!==''?$email:null),
    ];

    if ($photo_path) { $sql.=", photo_path=?"; $params[]=$photo_path; }
    if ($new_password!=='') { $sql.=", password_hash=?"; $params[]=password_hash($new_password,PASSWORD_DEFAULT); }

    $sql.=" WHERE id=?";
    $params[]=(int)$me['id'];

    try { $pdo->prepare($sql)->execute($params); }
    catch(PDOException $e){
      if (str_contains($e->getMessage(),'Duplicate')) json_out(['error'=>'Username already exists'],409);
      throw $e;
    }

    json_out(['ok'=>true]);
  }

  json_out(['error'=>'Method not allowed'],405);
}
