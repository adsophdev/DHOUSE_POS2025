
<?php
$pdo = new PDO(
  "mysql:host=127.0.0.1;dbname=pos_multi_tenant;charset=utf8mb4",
  "root",
  "secret",
  [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC ]
);
session_start();
header('Content-Type: application/json');

function require_auth() {
  if (empty($_SESSION['user_id']) || empty($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "unauthorized"]);
    exit;
  }
}
