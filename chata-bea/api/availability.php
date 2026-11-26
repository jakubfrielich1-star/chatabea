<?php
// Vráti obsadené termíny a ceny pre kalendár na webe.
require __DIR__ . '/../inc/bootstrap.php';

$busy = array_map(fn($r) => ['from' => $r['from'], 'to' => $r['to']], busy_ranges());
json_out([
    'busy'         => $busy,
    'minNights'    => cfg('min_nights'),
    'priceNight'   => cfg('price_night'),
    'priceWeekend' => cfg('price_weekend'),
    'today'        => date('Y-m-d'),
]);
