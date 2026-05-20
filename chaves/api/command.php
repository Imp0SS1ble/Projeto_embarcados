<?php
// ============================================================
// api/command.php — fila de comandos para ESP32
// ============================================================

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getConnection();

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(['status' => 'error', 'error' => 'Método não permitido'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    jsonResponse(['status' => 'error', 'error' => 'JSON inválido'], 400);
}

$deviceId = trim((string)($data['device_id'] ?? 'esp32-01'));
$command = trim((string)($data['command'] ?? ''));
$value = (int)($data['value'] ?? 0);

if ($deviceId === '' || $command === '') {
    jsonResponse(['status' => 'error', 'error' => 'device_id ou command ausente'], 400);
}

$stmt = $pdo->prepare('SELECT device_id FROM iot_devices WHERE device_id = ? LIMIT 1');
$stmt->execute([$deviceId]);

if (!$stmt->fetch()) {
    $stmt = $pdo->prepare('INSERT INTO iot_devices (device_id, last_seen) VALUES (?, NULL)');
    $stmt->execute([$deviceId]);
}

$stmt = $pdo->prepare('INSERT INTO iot_commands (device_id, command, value, executed) VALUES (?, ?, ?, 0)');
$stmt->execute([$deviceId, $command, $value]);

jsonResponse([
    'status' => 'queued',
    'device_id' => $deviceId,
    'command' => $command,
    'value' => $value
]);
