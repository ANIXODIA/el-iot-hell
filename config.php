<?php
// Kode 3.3: configuration, database, time zone, API key check
define('API_KEY', 'KUNCI_RAHASIA');   // must match API_KEY in main.py on the ESP32
date_default_timezone_set('Asia/Jakarta');
$db = new mysqli('localhost', 'root', '', 'water_db');
$db->query("SET time_zone = '+07:00'");
header('Content-Type: application/json');

function check_key() {
    if (($_POST['key'] ?? '') !== API_KEY) {
        http_response_code(403);
        die(json_encode(['error' => 'Invalid key']));
    }
}
