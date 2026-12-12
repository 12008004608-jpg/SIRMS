<?php
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'ok' => true,
    'service' => 'SIRMS',
    'version' => 'Week 11',
    'time' => date('c'),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
