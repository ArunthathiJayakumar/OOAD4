<?php
require __DIR__ . '/db.php';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? ($input['action'] ?? '');
function ok($d=[]) { echo json_encode(['ok'=>true]+$d); exit; }
function bad($m,$c=400){ http_response_code($c); echo json_encode(['ok'=>false,'error'=>$m]); exit; }
if ($method !== 'POST') { bad('POST required',405); }

if ($action === 'save') {
  $id = $input['id'] ?? null; if (!$id) bad('id required');
  $title = $input['title'] ?? '';
  $description = $input['description'] ?? '';
  $json = $mysqli->real_escape_string(json_encode($input['json'] ?? null));
  $createdMs = intval($input['createdAt'] ?? (time()*1000));
  $updatedMs = intval($input['updatedAt'] ?? (time()*1000));
  $sql = "INSERT INTO elections (id, title, description, json, created_at, updated_at)
          VALUES (?,?,?, ?, FROM_UNIXTIME(?/1000), FROM_UNIXTIME(?/1000))
          ON DUPLICATE KEY UPDATE
            title=VALUES(title),
            description=VALUES(description),
            json=VALUES(json),
            updated_at=VALUES(updated_at)";
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param('ssssii', $id, $title, $description, $json, $createdMs, $updatedMs);
  if (!$stmt->execute()) bad('save failed: '.$stmt->error,500);
  ok(['id'=>$id]);
}

if ($action === 'delete') {
  $id = $input['id'] ?? null; if (!$id) bad('id required');
  $stmt = $mysqli->prepare("DELETE FROM elections WHERE id=?");
  $stmt->bind_param('s', $id);
  if (!$stmt->execute()) bad('delete failed: '.$stmt->error,500);
  // also remove votes
  $stmt2 = $mysqli->prepare("DELETE FROM election_votes WHERE election_id=?");
  $stmt2->bind_param('s',$id);
  $stmt2->execute();
  ok(['id'=>$id]);
}

bad('unknown action');
