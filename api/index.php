<?php
require_once __DIR__ . '/utils.php';

$path = $_GET['path'] ?? '';
$path = trim($path, '/');
$parts = $path === '' ? [''] : explode('/', $path);

$root = $parts[0] ?? '';

/*
  Router contract:
  - each handler defines handle_<name>(array $parts): void
  - handlers are included here
*/

switch ($root) {
  case 'auth':
    require_once __DIR__ . '/auth.php';
    handle_auth($parts);
    break;

  case 'meta':
    require_once __DIR__ . '/meta.php';
    handle_meta($parts);
    break;

  case 'dashboard':
    require_once __DIR__ . '/dashboard.php';
    handle_dashboard($parts);
    break;

  case 'items':
    require_once __DIR__ . '/items.php';
    handle_items($parts);
    break;

  case 'requests':
    require_once __DIR__ . '/requests.php';
    handle_requests($parts);
    break;

  case 'profile':
    require_once __DIR__ . '/profile.php';
    handle_profile($parts);
    break;

  case 'search':
    require_once __DIR__ . '/search.php';
    handle_search($parts);
    break;

  case 'users':
    require_once __DIR__ . '/users.php';
    handle_users($parts);
    break;

  default:
    json_out(['error' => 'Not found'], 404);
}
