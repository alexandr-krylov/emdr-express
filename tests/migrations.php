<?php

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function migrate(): void
{
    require __DIR__ . '/bin/migrate.php';
}

function rejectsPromo(PDOStatement $insert, string $code, float $multiplier): void
{
    try {
        $insert->execute([$code, $multiplier]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Unexpectedly accepted promo: $code / $multiplier");
}

$db = new PDO('sqlite:db/database.sqlite');
migrate();
$versions = $db->query('SELECT version FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN);
check(in_array('003_promo_multipliers.sql', $versions, true), 'Promo migration missing');

$insert = $db->prepare('INSERT INTO promo_codes (code, multiplier) VALUES (?, ?)');
$insert->execute(['DEMO', 0.85]);
rejectsPromo($insert, 'demo', 0.85);
rejectsPromo($insert, 'ZERO', 0);
rejectsPromo($insert, 'OVER', 1.01);
require __DIR__ . '/lib/pricing.php';
check(intensivePrice($db, ' demo ') === ['amount' => 48450, 'promoCode' => 'DEMO'], 'Wrong promo price');
check(intensivePrice($db, '')['amount'] === 57000, 'Wrong standard price');
try {
    intensivePrice($db, 'MISSING');
    throw new RuntimeException('Unknown code accepted');
} catch (DomainException $expected) {
}
migrate();
check($db->query('SELECT version FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN) === $versions, 'Migration history changed on rerun');
check($db->query("SELECT multiplier FROM promo_codes WHERE code = 'DEMO'")->fetchColumn() === 0.85, 'Promo lost on rerun');
echo "OK: fresh database, promo constraints, repeat migration\n";

// Use a separate SQLite file with the schema deployed before migrations existed.
$insert = null;
$db = null;
rename('db/database.sqlite', 'db/fresh.sqlite');
$db = new PDO('sqlite:db/database.sqlite');
$db->exec("CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id TEXT UNIQUE,
    email TEXT,
    amount INTEGER,
    status TEXT DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");
$db->exec("INSERT INTO orders (invoice_id, amount, status) VALUES ('old', 20000, 'paid')");
migrate();
$order = $db->query("SELECT amount, original_amount, discount_amount, promo_code, status FROM orders WHERE invoice_id = 'old'")->fetch(PDO::FETCH_NUM);
check($order === [20000, 20000, 0, null, 'paid'], 'Legacy order changed or missing');
echo "OK: existing order and payment status preserved\n";
