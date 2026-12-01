<?php
// Kode 3.8: dashboard changes an alert's status
require 'config.php';

$id     = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
if (!in_array($status, ['acknowledged', 'resolved'], true)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid status']));
}
$st = $db->prepare("UPDATE alerts SET status = ? WHERE id = ?");
$st->bind_param('si', $status, $id);
$st->execute();
echo json_encode(['ok' => true]);
