<?php
// Kode 3.4: receive a reading from the ESP32
require 'config.php';
check_key();

$dev   = $_POST['device_id'] ?? '';
$flow  = (float)($_POST['flow'] ?? 0);
$total = (float)($_POST['total'] ?? 0);
$wet   = (int)($_POST['wet'] ?? 0);
$valve = (int)($_POST['valve'] ?? 0);
$aid   = (int)($_POST['alert_id'] ?? 0);

$st = $db->prepare("INSERT INTO readings
    (device_id, flow_lpm, total_l, wet, valve) VALUES (?,?,?,?,?)");
$st->bind_param('sddii', $dev, $flow, $total, $wet, $valve);
$st->execute();

$reopen = false;                 // dashboard marked the alert "resolved"
if ($aid > 0) {
    $st = $db->prepare("SELECT status FROM alerts WHERE id = ?");
    $st->bind_param('i', $aid);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $reopen = ($r && $r['status'] === 'resolved');
}
echo json_encode(['ok' => true, 'reopen' => $reopen]);
