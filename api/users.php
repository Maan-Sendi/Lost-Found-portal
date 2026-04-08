<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_users(array $parts): void {
  $admin = require_admin();
  $pdo = db();

  // GET /users
  if (count($parts) === 1 && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = $pdo->query("
      SELECT id, full_name, username, role,
             national_id, age, sex,
             phone, email, photo_path, created_at
      FROM users
      ORDER BY id DESC
    ")->fetchAll();
    json_out(['users' => $rows]);
  }

  // POST /users  (create)
  if (count($parts) === 1 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_body();

    $full_name = trim((string)($in['full_name'] ?? ''));
    $username  = trim((string)($in['username'] ?? ''));
    $password  = (string)($in['password'] ?? '');
    $role      = (string)($in['role'] ?? 'staff');

    $national_id = trim((string)($in['national_id'] ?? ''));
    $age = ($in['age'] ?? '') !== '' ? (int)$in['age'] : null;
    $sex = (string)($in['sex'] ?? '');

    $phone = trim((string)($in['phone'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));

    if ($full_name === '' || $username === '' || $password === '') {
      json_out(['error' => 'Missing required fields'], 400);
    }
    if (!in_array($role, ['staff','admin'], true)) json_out(['error' => 'Invalid role'], 400);
    if ($sex !== '' && !in_array($sex, ['Male','Female'], true)) json_out(['error' => 'Invalid sex'], 400);
    if ($password !== '' && strlen($password) < 6) json_out(['error' => 'Password must be 6+ chars'], 400);

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
      $pdo->prepare("
        INSERT INTO users(full_name, username, password_hash, role, national_id, age, sex, phone, email)
        VALUES(?,?,?,?,?,?,?,?,?)
      ")->execute([
        $full_name,
        $username,
        $hash,
        $role,
        ($national_id !== '' ? $national_id : null),
        $age,
        ($sex !== '' ? $sex : null),
        ($phone !== '' ? $phone : null),
        ($email !== '' ? $email : null),
      ]);
    } catch (PDOException $e) {
      if (str_contains($e->getMessage(), 'Duplicate')) json_out(['error' => 'Username already exists'], 409);
      throw $e;
    }

    json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
  }

  // POST /users/{id} (update)
  if (count($parts) === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = route_param_id($parts, 1);
    $in = json_body();

    $full_name = trim((string)($in['full_name'] ?? ''));
    $username  = trim((string)($in['username'] ?? ''));
    $role      = (string)($in['role'] ?? '');
    $password  = (string)($in['password'] ?? '');

    $national_id = trim((string)($in['national_id'] ?? ''));
    $age = ($in['age'] ?? '') !== '' ? (int)$in['age'] : null;
    $sex = (string)($in['sex'] ?? '');

    $phone = trim((string)($in['phone'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));

    if ($full_name === '' || $username === '' || !in_array($role, ['staff','admin'], true)) {
      json_out(['error' => 'Missing/invalid fields'], 400);
    }
    if ($sex !== '' && !in_array($sex, ['Male','Female'], true)) json_out(['error' => 'Invalid sex'], 400);
    if ($password !== '' && strlen($password) < 6) json_out(['error' => 'Password must be 6+ chars'], 400);

    $sql = "
      UPDATE users SET
        full_name=?,
        username=?,
        role=?,
        national_id=?,
        age=?,
        sex=?,
        phone=?,
        email=?
    ";
    $params = [
      $full_name,
      $username,
      $role,
      ($national_id !== '' ? $national_id : null),
      $age,
      ($sex !== '' ? $sex : null),
      ($phone !== '' ? $phone : null),
      ($email !== '' ? $email : null),
    ];

    if ($password !== '') {
      $sql .= ", password_hash=?";
      $params[] = password_hash($password, PASSWORD_DEFAULT);
    }

    $sql .= " WHERE id=?";
    $params[] = $id;

    try {
      $pdo->prepare($sql)->execute($params);
    } catch (PDOException $e) {
      if (str_contains($e->getMessage(), 'Duplicate')) json_out(['error' => 'Username already exists'], 409);
      throw $e;
    }

    json_out(['ok' => true]);
  }

  // DELETE /users/{id}
  if (count($parts) === 2 && $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = route_param_id($parts, 1);
    if ($id === (int)$admin['id']) json_out(['error' => "You can't delete your own user"], 400);

    // Block deletion if user is referenced
    $c1 = $pdo->prepare("SELECT COUNT(*) c FROM items WHERE created_by=? OR found_by=? OR archived_by=?");
    $c1->execute([$id, $id, $id]);
    $c2 = $pdo->prepare("SELECT COUNT(*) c FROM requests WHERE created_by=?");
    $c2->execute([$id]);

    if ((int)$c1->fetch()['c'] > 0 || (int)$c2->fetch()['c'] > 0) {
      json_out(['error' => 'Cannot delete user (has items/requests/history)'], 400);
    }

    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    json_out(['ok' => true]);
  }

  json_out(['error' => 'Not found'], 404);
}
