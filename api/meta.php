<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_meta(array $parts): void {
  require_login();
  $pdo = db();

  if (count($parts)===2 && $parts[1]==='terminals' && $_SERVER['REQUEST_METHOD']==='GET') {
    $rows = $pdo->query("SELECT id,name FROM terminals ORDER BY id ASC")->fetchAll();
    json_out(['terminals'=>$rows]);
  }

  if (count($parts)===2 && $parts[1]==='users' && $_SERVER['REQUEST_METHOD']==='GET') {
    $rows = $pdo->query("SELECT id,full_name,role FROM users ORDER BY full_name ASC")->fetchAll();
    json_out(['users'=>$rows]);
  }

  if (count($parts)===2 && $parts[1]==='finders' && $_SERVER['REQUEST_METHOD']==='GET') {
    $rows = $pdo->query("SELECT id,name FROM finders WHERE active=1 ORDER BY name")->fetchAll();
    json_out(['finders' => $rows]);
  }

  json_out(['error'=>'Not found'], 404);
}
