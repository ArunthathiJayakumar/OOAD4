<?php
require __DIR__ . '/db.php';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? ($input['action'] ?? '');
function ok($d=[]) { echo json_encode(['ok'=>true]+$d); exit; }
function bad($m,$c=400){ http_response_code($c); echo json_encode(['ok'=>false,'error'=>$m]); exit; }
if ($method !== 'POST') { bad('POST required',405); }

if ($action === 'election_vote') {
  $election_id = $input['electionId'] ?? null; if (!$election_id) bad('electionId required');
  $candidate_id = $input['candidateId'] ?? null; if (!$candidate_id) bad('candidateId required');
  $user_id = $input['userId'] ?? null; if (!$user_id) bad('userId required');
  $stmt = $mysqli->prepare("INSERT INTO election_votes (election_id, candidate_id, user_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE candidate_id=VALUES(candidate_id)");
  $stmt->bind_param('sss', $election_id, $candidate_id, $user_id);
  if (!$stmt->execute()) bad('vote failed: '.$stmt->error,500);
  ok();
}

if ($action === 'survey_vote') {
  $survey_id = $input['surveyId'] ?? null; if (!$survey_id) bad('surveyId required');
  $user_id = $input['userId'] ?? null; if (!$user_id) bad('userId required');
  $stmt = $mysqli->prepare("INSERT INTO survey_votes (survey_id, user_id) VALUES (?,?) ON DUPLICATE KEY UPDATE user_id=user_id");
  $stmt->bind_param('ss', $survey_id, $user_id);
  if (!$stmt->execute()) bad('vote failed: '.$stmt->error,500);
  ok();
}

bad('unknown action');
