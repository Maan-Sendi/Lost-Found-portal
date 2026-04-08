<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

function handle_dashboard(array $parts): void {
  $me = require_login();
  if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error'=>'Method not allowed'], 405);

  $pdo = db();

  $stats = [
    'lost' => (int)$pdo->query("SELECT COUNT(*) c FROM items WHERE status='lost' AND archived_at IS NULL")->fetch()['c'],
    'found' => (int)$pdo->query("SELECT COUNT(*) c FROM items WHERE status='found' AND archived_at IS NULL")->fetch()['c'],
    'claimed' => (int)$pdo->query("SELECT COUNT(*) c FROM items WHERE status='claimed' AND archived_at IS NULL")->fetch()['c'],
    'openRequests' => (int)$pdo->query("SELECT COUNT(*) c FROM requests WHERE status='open'")->fetch()['c'],
    'archived' => (int)$pdo->query("SELECT COUNT(*) c FROM items WHERE archived_at IS NOT NULL")->fetch()['c'],
  ];

  $recentLost = $pdo->query("
    SELECT i.id,i.title,i.photo_path,t.name terminal,i.created_at,i.status
    FROM items i JOIN terminals t ON t.id=i.terminal_id
    WHERE i.status='lost' AND i.archived_at IS NULL
    ORDER BY i.created_at DESC LIMIT 6
  ")->fetchAll();

  $recentFoundClaimed = $pdo->query("
    SELECT i.id,i.title,i.photo_path,t.name terminal,COALESCE(i.updated_at,i.created_at) changed_at,i.status
    FROM items i JOIN terminals t ON t.id=i.terminal_id
    WHERE i.status IN ('found','claimed') AND i.archived_at IS NULL
    ORDER BY COALESCE(i.updated_at,i.created_at) DESC LIMIT 6
  ")->fetchAll();

  $recentRequests = $pdo->query("
    SELECT r.id,r.description,r.lost_location,r.lost_datetime,t.name terminal,r.created_at
    FROM requests r JOIN terminals t ON t.id=r.terminal_id
    WHERE r.status='open'
    ORDER BY r.created_at DESC LIMIT 6
  ")->fetchAll();

  $topLostTerminals = $pdo->query("
    SELECT t.name terminal, COUNT(*) cnt
    FROM items i JOIN terminals t ON t.id=i.terminal_id
    WHERE i.status='lost' AND i.archived_at IS NULL
    GROUP BY i.terminal_id
    ORDER BY cnt DESC, t.name ASC
    LIMIT 7
  ")->fetchAll();

  $cutoff = date('Y-m-d H:i:s', time() - 7*86400);

  // limit to the most recent 4
  $activityAllSql = "
    (SELECT sh.changed_at ts, u.full_name actor, 'item' kind, sh.item_id ref_id, i.title title,
            sh.from_status from_status, sh.to_status to_status, sh.note note
     FROM status_history sh
     JOIN users u ON u.id=sh.changed_by
     JOIN items i ON i.id=sh.item_id
     WHERE sh.changed_at >= ?
    )
    UNION ALL
    (SELECT r.created_at ts, u.full_name actor, 'request' kind, r.id ref_id, r.description title,
            NULL from_status, NULL to_status, CONCAT('Request created: ', r.lost_location) note
     FROM requests r
     JOIN users u ON u.id=r.created_by
     WHERE r.created_at >= ?
    )
    ORDER BY ts DESC
    LIMIT 4
  ";
  $st = $pdo->prepare($activityAllSql);
  $st->execute([$cutoff,$cutoff]);
  $activityAll = $st->fetchAll();

  $activityMineSql = "
    (SELECT sh.changed_at ts, u.full_name actor, 'item' kind, sh.item_id ref_id, i.title title,
            sh.from_status from_status, sh.to_status to_status, sh.note note
     FROM status_history sh
     JOIN users u ON u.id=sh.changed_by
     JOIN items i ON i.id=sh.item_id
     WHERE sh.changed_at >= ? AND sh.changed_by = ?
    )
    UNION ALL
    (SELECT r.created_at ts, u.full_name actor, 'request' kind, r.id ref_id, r.description title,
            NULL from_status, NULL to_status, CONCAT('Request created: ', r.lost_location) note
     FROM requests r
     JOIN users u ON u.id=r.created_by
     WHERE r.created_at >= ? AND r.created_by = ?
    )
    ORDER BY ts DESC
    LIMIT 4
  ";
  $st2 = $pdo->prepare($activityMineSql);
  $st2->execute([$cutoff,(int)$me['id'],$cutoff,(int)$me['id']]);
  $activityMine = $st2->fetchAll();

  json_out([
    'stats'=>$stats,
    'recentLost'=>$recentLost,
    'recentFoundClaimed'=>$recentFoundClaimed,
    'recentRequests'=>$recentRequests,
    'topLostTerminals'=>$topLostTerminals,
    'activityAll'=>$activityAll,
    'activityMine'=>$activityMine
  ]);
}
