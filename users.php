<?php
require __DIR__ . '/db.php';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? ($input['action'] ?? '');
function ok($d=[]) { echo json_encode(['ok'=>true]+$d); exit; }
function bad($m,$c=400){ http_response_code($c); echo json_encode(['ok'=>false,'error'=>$m]); exit; }
if ($method !== 'POST') { bad('POST required',405); }

if ($action === 'register') {
  $id = $input['id'] ?? null; if (!$id) bad('id required');
  $username = $input['username'] ?? ''; if (!$username) bad('username required');
  $password_hash = $input['passwordHash'] ?? ''; if (!$password_hash) bad('passwordHash required');
  $stmt = $mysqli->prepare("INSERT INTO users (id, username, password_hash) VALUES (?,?,?)");
  $stmt->bind_param('sss', $id, $username, $password_hash);
  if (!$stmt->execute()) bad('register failed: '.$stmt->error,500);
  ok(['id'=>$id]);
}

bad('unknown action');
