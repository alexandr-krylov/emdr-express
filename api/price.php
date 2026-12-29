<?php
require __DIR__ . '/db.php';
require __DIR__ . '/../lib/pricing.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');
try {
    echo json_encode(intensivePrice($db, (string) ($_GET['code'] ?? '')));
} catch (DomainException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
}
