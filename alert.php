<?php
// Kode 3.5: record a new alert from the ESP32
require 'config.php';
check_key();

$type = $_POST['type'] ?? 'unknown';
if (!in_array($type, ['continuous', 'night', 'floor'], true)) $type = 'unknown';
$flow = (float)($_POST['flow'] ?? 0);
$dev  = $_POST['device_id'] ?? '';

$st = $db->prepare("INSERT INTO alerts (device_id, type, flow_lpm, status)
                    VALUES (?,?,?, 'active')");
$st->bind_param('ssd', $dev, $type, $flow);
$st->execute();
echo json_encode(['ok' => true, 'id' => $db->insert_id]);
