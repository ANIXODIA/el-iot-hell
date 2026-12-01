<?php
// Kode 3.7 (extended): all data the dashboard needs, in one request
require 'config.php';

$reading = $db->query("SELECT flow_lpm, total_l, wet, valve,
        TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
    FROM readings ORDER BY id DESC LIMIT 1")->fetch_assoc();
if (!$reading) $reading = ['flow_lpm' => 0, 'total_l' => 0, 'wet' => 0, 'valve' => 1, 'age' => null];

$alerts = $db->query("SELECT id, type, flow_lpm, status,
        DATE_FORMAT(created_at, '%a, %H:%i') AS wh, HOUR(created_at) AS h
    FROM alerts ORDER BY id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

// litres per hour today: each reading covers 5 seconds
$hourly = array_fill(0, 24, 0);
$q = $db->query("SELECT HOUR(created_at) AS h, SUM(flow_lpm) * 5 / 60 AS l
    FROM readings WHERE DATE(created_at) = CURDATE() GROUP BY h");
while ($r = $q->fetch_assoc()) $hourly[(int)$r['h']] = round((float)$r['l'], 1);

$daily = $db->query("SELECT DATE_FORMAT(created_at, '%a') AS d, ROUND(SUM(flow_lpm) * 5 / 60) AS l
    FROM readings WHERE created_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(created_at), d ORDER BY DATE(created_at)")->fetch_all(MYSQLI_ASSOC);

$log = $db->query("SELECT DATE_FORMAT(created_at, '%H:%i:%s') AS t, flow_lpm, total_l, wet, valve
    FROM readings ORDER BY id DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

$month = (int)$db->query("SELECT COUNT(*) AS c FROM alerts
    WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetch_assoc()['c'];

echo json_encode([
    'reading' => $reading, 'alerts' => $alerts, 'hourly' => $hourly,
    'daily' => $daily, 'log' => $log, 'month' => $month,
    'today' => round(array_sum($hourly)),
]);
