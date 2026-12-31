<?php
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$homeSize    = trim((string)($data['size'] ?? ''));
$serviceType = trim((string)($data['service'] ?? ''));
$area        = trim((string)($data['area'] ?? 'غير محدد'));

if ($homeSize === '' || $serviceType === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

if ($area === '') {
    $area = 'غير محدد';
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO leads (home_size, service_type, area, status, ip_address)
        VALUES (:size, :service, :area, 'new', :ip)
    ");
    $stmt->execute([
        ':size'    => mb_substr($homeSize, 0, 120),
        ':service' => mb_substr($serviceType, 0, 150),
        ':area'    => mb_substr($area, 0, 150),
        ':ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}