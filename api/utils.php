<?php
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => false, // set true only if HTTPS
  ]);
  session_start();
}

function json_out(array $data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

function json_body(): array {
  $raw = file_get_contents('php://input');
  if (!$raw) return [];
  $d = json_decode($raw, true);
  return is_array($d) ? $d : [];
}

function field(string $key, $default = null) {
  if (isset($_POST[$key])) return $_POST[$key];
  $b = json_body();
  return $b[$key] ?? $default;
}

function route_param_id(array $parts, int $idx): int {
  $v = $parts[$idx] ?? '';
  if (!ctype_digit((string)$v)) json_out(['error' => 'Invalid id'], 400);
  return (int)$v;
}

function require_login(): array {
  if (empty($_SESSION['uid'])) json_out(['error' => 'Unauthorized'], 401);
  require_once __DIR__ . '/db.php';
  $pdo = db();

  $st = $pdo->prepare("SELECT id,full_name,username,role,phone,email,photo_path,national_id,age,sex,created_at FROM users WHERE id=?");
  $st->execute([(int)$_SESSION['uid']]);
  $u = $st->fetch();
  if (!$u) {
    session_destroy();
    json_out(['error' => 'Unauthorized'], 401);
  }
  return $u;
}

function require_admin(): array {
  $u = require_login();
  if (($u['role'] ?? '') !== 'admin') json_out(['error' => 'Forbidden'], 403);
  return $u;
}

function save_image_upload(string $fieldName, string $fsDir, string $publicPrefix): ?string {
  if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) return null;
  if (($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;

  if (!is_dir($fsDir)) @mkdir($fsDir, 0777, true);

  $tmp = $_FILES[$fieldName]['tmp_name'];
  $name = $_FILES[$fieldName]['name'] ?? 'upload.jpg';
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if (!in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) $ext = 'jpg';

  $fname = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
  $dest = rtrim($fsDir, '/\\') . DIRECTORY_SEPARATOR . $fname;

  if (!move_uploaded_file($tmp, $dest)) json_out(['error'=>'Failed to save upload'], 500);

  return rtrim($publicPrefix,'/') . '/' . $fname;
}
