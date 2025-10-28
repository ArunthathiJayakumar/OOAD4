<?php
// Basic DB connection for XAMPP local
// Update credentials if you set a MySQL root password
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'ooad4';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($mysqli->connect_errno) {
  http_response_code(500);
  echo json_encode(['error' => 'DB connect failed', 'details' => $mysqli->connect_error]);
  exit;
}
$mysqli->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db($DB_NAME);

// Ensure tables exist
$schema = [
  "CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(64) PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

  "CREATE TABLE IF NOT EXISTS surveys (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    json LONGTEXT,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

  "CREATE TABLE IF NOT EXISTS responses (
    id VARCHAR(64) PRIMARY KEY,
    survey_id VARCHAR(64) NOT NULL,
    user_id VARCHAR(64),
    json LONGTEXT,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (survey_id),
    INDEX (user_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

  "CREATE TABLE IF NOT EXISTS elections (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    json LONGTEXT,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

  "CREATE TABLE IF NOT EXISTS election_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id VARCHAR(64) NOT NULL,
    candidate_id VARCHAR(64) NOT NULL,
    user_id VARCHAR(64) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_vote (election_id, user_id),
    INDEX (election_id),
    INDEX (candidate_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

  "CREATE TABLE IF NOT EXISTS survey_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    survey_id VARCHAR(64) NOT NULL,
    user_id VARCHAR(64) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_survey_vote (survey_id, user_id),
    INDEX (survey_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($schema as $sql) { $mysqli->query($sql); }

// One-time migrations: convert BIGINT ms timestamps to TIMESTAMP
function column_is_bigint($mysqli, $db, $table, $col) {
  $stmt = $mysqli->prepare("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?");
  $stmt->bind_param('sss', $db, $table, $col);
  if (!$stmt->execute()) return false;
  $res = $stmt->get_result();
  $row = $res ? $res->fetch_assoc() : null;
  return $row && strtolower($row['DATA_TYPE']) === 'bigint';
}

// surveys: created_at, updated_at
if (column_is_bigint($mysqli, $DB_NAME, 'surveys', 'created_at')) {
  $mysqli->query("ALTER TABLE surveys ADD COLUMN created_at_ts TIMESTAMP NULL, ADD COLUMN updated_at_ts TIMESTAMP NULL");
  $mysqli->query("UPDATE surveys SET created_at_ts = FROM_UNIXTIME(created_at/1000), updated_at_ts = FROM_UNIXTIME(updated_at/1000)");
  $mysqli->query("ALTER TABLE surveys DROP COLUMN created_at, DROP COLUMN updated_at");
  $mysqli->query("ALTER TABLE surveys CHANGE created_at_ts created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, CHANGE updated_at_ts updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

// elections: created_at, updated_at
if (column_is_bigint($mysqli, $DB_NAME, 'elections', 'created_at')) {
  $mysqli->query("ALTER TABLE elections ADD COLUMN created_at_ts TIMESTAMP NULL, ADD COLUMN updated_at_ts TIMESTAMP NULL");
  $mysqli->query("UPDATE elections SET created_at_ts = FROM_UNIXTIME(created_at/1000), updated_at_ts = FROM_UNIXTIME(updated_at/1000)");
  $mysqli->query("ALTER TABLE elections DROP COLUMN created_at, DROP COLUMN updated_at");
  $mysqli->query("ALTER TABLE elections CHANGE created_at_ts created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, CHANGE updated_at_ts updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

// responses: created_at
if (column_is_bigint($mysqli, $DB_NAME, 'responses', 'created_at')) {
  $mysqli->query("ALTER TABLE responses ADD COLUMN created_at_ts TIMESTAMP NULL");
  $mysqli->query("UPDATE responses SET created_at_ts = FROM_UNIXTIME(created_at/1000)");
  $mysqli->query("ALTER TABLE responses DROP COLUMN created_at");
  $mysqli->query("ALTER TABLE responses CHANGE created_at_ts created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
}

header('Content-Type: application/json');
?>
