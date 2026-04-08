<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_auth(array $parts): void {
  $pdo = db();

  if (count($parts)===2 && $parts[1]==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $in = json_body();
    $username = trim($in['username'] ?? '');
    $password = (string)($in['password'] ?? '');

    if ($username==='' || $password==='') json_out(['error'=>'Username and password required'], 400);

    $st = $pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) json_out(['error'=>'Invalid credentials'], 401);

    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];

    json_out(['ok'=>true]);
  }

  if (count($parts)===2 && $parts[1]==='logout' && $_SERVER['REQUEST_METHOD']==='POST') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
      $params = session_get_cookie_params();
      setcookie(session_name(), '', time()-42000, $params["path"], $params["domain"] ?? '', $params["secure"] ?? false, $params["httponly"] ?? true);
    }
    session_destroy();
    json_out(['ok'=>true]);
  }

  if (count($parts)===2 && $parts[1]==='me' && $_SERVER['REQUEST_METHOD']==='GET') {
    $u = require_login();
    json_out(['user'=>$u]);
  }

  json_out(['error'=>'Not found'], 404);
}
