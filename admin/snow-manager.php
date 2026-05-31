<?php
session_start();
header("Content-Type: application/json");

// Only allow admin
if (!isset($_SESSION['logged_in'])) {
  http_response_code(401);
  echo json_encode(["success" => false, "message" => "Unauthorized"]);
  exit;
}

$settingsFile = __DIR__ . "/snow-settings.json";

// Ensure file exists
if (!file_exists($settingsFile)) {
  file_put_contents($settingsFile, json_encode(["enabled" => true], JSON_PRETTY_PRINT));
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $data = json_decode(file_get_contents($settingsFile), true);
  echo json_encode(["success" => true, "enabled" => (bool)($data["enabled"] ?? true)]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $enabled = isset($input["enabled"]) ? (bool)$input["enabled"] : false;

  file_put_contents($settingsFile, json_encode(["enabled" => $enabled], JSON_PRETTY_PRINT));
  echo json_encode(["success" => true, "enabled" => $enabled]);
  exit;
}

http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed"]);
