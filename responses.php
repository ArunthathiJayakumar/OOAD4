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
  $survey_id = $input['surveyId'] ?? null; if (!$survey_id) bad('surveyId required');
  $user_id = $input['userId'] ?? null;
  $json = $mysqli->real_escape_string(json_encode($input['json'] ?? null));
  $createdMs = intval($input['createdAt'] ?? time()*1000);
  $sql = "INSERT INTO responses (id, survey_id, user_id, json, created_at)
          VALUES (?,?,?,?, FROM_UNIXTIME(?/1000))
          ON DUPLICATE KEY UPDATE
            survey_id=VALUES(survey_id),
            user_id=VALUES(user_id),
            json=VALUES(json)"; // keep original created_at
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param('ssssi', $id, $survey_id, $user_id, $json, $createdMs);
  if (!$stmt->execute()) bad('save failed: '.$stmt->error,500);
  ok(['id'=>$id]);
}

bad('unknown action');
