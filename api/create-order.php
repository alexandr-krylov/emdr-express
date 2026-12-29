<?php
require __DIR__ . '/db.php';
require __DIR__ . '/../lib/pricing.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);
$expected = $data['amount'] ?? null;
$kind = $data['kind'] ?? 'intensive';
if (!is_numeric($expected) || $expected <= 0 || !in_array($kind, ['intensive', 'donation'], true)) {
    http_response_code(422);
    echo json_encode(['error' => 'Некорректные данные заказа']);
    exit;
}

if ($kind === 'donation') {
    $price = ['amount' => (float) $expected, 'promoCode' => null];
    $original = $price['amount'];
} else {
    $original = INTENSIVE_AMOUNT;
    try {
        $price = intensivePrice($db, $data['promoCode'] ?? '');
    } catch (DomainException $e) {
        http_response_code(422);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
    if ($price['amount'] != $expected) {
        http_response_code(409);
        echo json_encode(['error' => 'Цена изменилась. Проверьте новую сумму.']);
        exit;
    }
}

$invoiceId = 'order_' . bin2hex(random_bytes(16));
$stmt = $db->prepare('INSERT INTO orders (invoice_id, email, amount, original_amount, promo_code, discount_amount)
                      VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([$invoiceId, $data['email'], $price['amount'], $original, $price['promoCode'], $original - $price['amount']]);
echo json_encode(['invoiceId' => $invoiceId, 'amount' => $price['amount']]);
