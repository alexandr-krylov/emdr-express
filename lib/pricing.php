<?php

const INTENSIVE_AMOUNT = 57000;

function intensivePrice(PDO $db, string $code): array
{
    $code = trim($code);
    if ($code === '') {
        return ['amount' => INTENSIVE_AMOUNT, 'promoCode' => null];
    }
    $query = $db->prepare('SELECT code, multiplier FROM promo_codes WHERE code = ?');
    $query->execute([$code]);
    $promo = $query->fetch(PDO::FETCH_ASSOC);
    if (!$promo) {
        throw new DomainException('Промокод не найден');
    }
    return ['amount' => (int) round(INTENSIVE_AMOUNT * $promo['multiplier']), 'promoCode' => $promo['code']];
}
