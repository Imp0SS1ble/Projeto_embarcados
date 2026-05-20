<?php
// ============================================================
// api/device.php — API ESP32 + LDR GPIO 34 + LED GPIO 5
// Aceita ldr_analog e ldr_adc para evitar incompatibilidade.
// ============================================================

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getConnection();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function asInt($value, int $default = 0): int {
    if ($value === null || $value === '') return $default;
    return (int)$value;
}

function firstValue(array $data, array $keys, $default = null) {
    foreach ($keys as $key) {
        if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
            return $data[$key];
        }
    }
    return $default;
}

if ($method === 'GET') {
    $deviceId = $_GET['device_id'] ?? 'esp32-01';

    $stmt = $pdo->prepare('SELECT * FROM iot_devices WHERE device_id = ? LIMIT 1');
    $stmt->execute([$deviceId]);
    $device = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$device) {
        jsonResponse([
            'status' => 'not_found',
            'online' => false,
            'device_id' => $deviceId,
            'ldr_digital' => 0,
            'ldr_analog' => 0,
            'led' => 0,
            'last_seen' => null
        ]);
    }

    $lastSeen = $device['last_seen'] ?? null;
    $online = false;

    if ($lastSeen) {
        $online = (time() - strtotime($lastSeen)) <= 15;
    }

    jsonResponse([
        'status' => 'ok',
        'online' => $online,
        'device_id' => $device['device_id'],
        'button' => asInt($device['button'] ?? 0),
        'ldr_digital' => asInt($device['ldr_digital'] ?? 0),
        'ldr_analog' => asInt($device['ldr_analog'] ?? 0),
        'ldr_adc' => asInt($device['ldr_analog'] ?? 0),
        'gpio34' => asInt($device['ldr_analog'] ?? 0),
        'led' => asInt($device['led'] ?? 0),
        'last_seen' => $lastSeen
    ]);
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        jsonResponse(['status' => 'error', 'error' => 'JSON inválido'], 400);
    }

    $deviceId = trim((string)($data['device_id'] ?? 'esp32-01'));
    if ($deviceId === '') {
        jsonResponse(['status' => 'error', 'error' => 'device_id ausente'], 400);
    }

    $ldrAnalog = asInt(firstValue($data, ['ldr_analog', 'ldr_adc', 'gpio34', 'adc34', 'analog', 'adc'], 0));
    $ldrDigital = asInt(firstValue($data, ['ldr_digital', 'dark', 'button'], 0));
    $button = asInt(firstValue($data, ['button', 'ldr_digital', 'dark'], $ldrDigital));
    $led = asInt(firstValue($data, ['led'], 0));

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO iot_devices (device_id, button, ldr_digital, ldr_analog, led, last_seen)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                button = VALUES(button),
                ldr_digital = VALUES(ldr_digital),
                ldr_analog = VALUES(ldr_analog),
                led = VALUES(led),
                last_seen = NOW(),
                updated_at = NOW()'
        );
        $stmt->execute([$deviceId, $button, $ldrDigital, $ldrAnalog, $led]);

        $stmt = $pdo->prepare(
            'INSERT INTO iot_readings (device_id, button, ldr_digital, ldr_analog, led)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$deviceId, $button, $ldrDigital, $ldrAnalog, $led]);

        $stmt = $pdo->prepare(
            'SELECT id, command, value
             FROM iot_commands
             WHERE device_id = ? AND executed = 0
             ORDER BY created_at ASC
             LIMIT 10'
        );
        $stmt->execute([$deviceId]);
        $commands = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($commands) {
            $ids = array_column($commands, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE iot_commands SET executed = 1, executed_at = NOW() WHERE id IN ($placeholders)");
            $stmt->execute($ids);
        }

        $pdo->commit();

        jsonResponse([
            'status' => 'ok',
            'device_id' => $deviceId,
            'ldr_analog' => $ldrAnalog,
            'ldr_adc' => $ldrAnalog,
            'gpio34' => $ldrAnalog,
            'ldr_digital' => $ldrDigital,
            'led' => $led,
            'commands' => array_map(function ($cmd) {
                return [
                    'command' => $cmd['command'],
                    'value' => asInt($cmd['value'] ?? 0)
                ];
            }, $commands)
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['status' => 'error', 'error' => $e->getMessage()], 500);
    }
}

jsonResponse(['status' => 'error', 'error' => 'Método não permitido'], 405);
