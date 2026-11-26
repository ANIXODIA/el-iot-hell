<?php
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function defaults(): array {
    return [
        'settings' => [
            'night_start' => 1, 'night_end' => 4, 'night_threshold' => 0.3,
            'continuous_minutes' => 30, 'continuous_threshold' => 0.2, 'full_card' => 15,
        ],
        'last_seen' => 0, 'flow' => 0.0, 'probe_wet' => false,
        'valve_open' => true, 'valve_desired' => true,
        'day' => date('Y-m-d'), 'hourly' => array_fill(0, 24, 0.0),
        'flagged' => array_fill(0, 24, false), 'used_today' => 0.0,
        'days' => [], 'samples' => [],
        'leak' => ['active' => false, 'rule' => '', 'ts' => 0],
        'alerts' => [], 'cont_since' => 0, 'night_since' => 0,
    ];
}

function roll_day(array &$s): void {
    $today = date('Y-m-d');
    if ($s['day'] === $today) return;
    $s['days'][$s['day']] = round($s['used_today'], 1);
    ksort($s['days']);
    $s['days'] = array_slice($s['days'], -30, null, true);
    $s['day'] = $today;
    $s['hourly'] = array_fill(0, 24, 0.0);
    $s['flagged'] = array_fill(0, 24, false);
    $s['used_today'] = 0.0;
}

// Read, modify and save the state file under an exclusive lock.
function with_state(callable $fn, bool $write = true) {
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0775, true);
    $fh = fopen(DATA_DIR . '/state.json', 'c+');
    if (!$fh) { http_response_code(500); echo json_encode(['error' => 'data folder is not writable']); exit; }
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $s = array_replace_recursive(defaults(), $raw ? (json_decode($raw, true) ?: []) : []);
    roll_day($s);
    $out = $fn($s);
    if ($write) {
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($s));
        fflush($fh);
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $out;
}

function add_alert(array &$s, int $ts, string $rule, string $action, string $status): void {
    array_unshift($s['alerts'], ['ts' => $ts, 'rule' => $rule, 'action' => $action, 'status' => $status]);
    $s['alerts'] = array_slice($s['alerts'], 0, 50);
}

function trigger_leak(array &$s, string $rule, int $now): void {
    $s['leak'] = ['active' => true, 'rule' => $rule, 'ts' => $now];
    $s['valve_desired'] = false;
    $s['flagged'][(int)date('G', $now)] = true;
    add_alert($s, $now, $rule, 'Valve closed', 'Active');
}

function when(int $ts): string {
    return date('Y-m-d', $ts) === date('Y-m-d') ? 'Today, ' . date('H:i', $ts) : date('D, H:i', $ts);
}

function body(): array {
    return json_decode(file_get_contents('php://input'), true) ?: [];
}

$action = $_GET['action'] ?? '';

// ESP32 -> server: one reading per second. The reply tells the ESP32 what the valve and buzzer should do.
if ($action === 'push' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SERVER['HTTP_X_DEVICE_TOKEN'] ?? '';
    if (!hash_equals(DEVICE_TOKEN, $token)) {
        http_response_code(401);
        echo json_encode(['error' => 'bad token']);
        exit;
    }
    $in = body();
    $reply = with_state(function (array &$s) use ($in) {
        $now = time();
        $flow = max(0.0, min(60.0, (float)($in['flow'] ?? 0)));
        $dt = $s['last_seen'] ? max(0, min(10, $now - $s['last_seen'])) : 1;
        $hour = (int)date('G', $now);
        $liters = $flow * $dt / 60;

        $s['last_seen'] = $now;
        $s['flow'] = $flow;
        $s['probe_wet'] = !empty($in['probe_wet']);
        $s['valve_open'] = !empty($in['valve_open']);
        $s['hourly'][$hour] += $liters;
        $s['used_today'] += $liters;
        $s['samples'][] = [$now, round($flow, 2)];
        $s['samples'] = array_slice($s['samples'], -120);

        $c = $s['settings'];
        $s['night_since'] = ($hour >= $c['night_start'] && $hour < $c['night_end'] && $flow >= $c['night_threshold'])
            ? ($s['night_since'] ?: $now) : 0;
        $s['cont_since'] = ($flow >= $c['continuous_threshold']) ? ($s['cont_since'] ?: $now) : 0;

        if (!$s['leak']['active']) {
            if ($s['probe_wet']) {
                trigger_leak($s, 'Floor water', $now);
            } elseif ($s['night_since'] && $now - $s['night_since'] >= 60) {
                trigger_leak($s, 'Night flow', $now);
            } elseif ($s['cont_since'] && $now - $s['cont_since'] >= $c['continuous_minutes'] * 60) {
                trigger_leak($s, 'Continuous flow', $now);
            }
        }
        return ['valve_open' => $s['valve_desired'], 'leak' => $s['leak']['active'], 'ts' => $now];
    });
    echo json_encode($reply);
    exit;
}

// Browser -> server: open or close the valve.
if ($action === 'valve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $want = (body()['valve'] ?? '') === 'open';
    with_state(function (array &$s) use ($want) {
        $now = time();
        $s['valve_desired'] = $want;
        if ($want) {
            $s['leak']['active'] = false;
            $s['night_since'] = 0;
            $s['cont_since'] = 0;
            foreach ($s['alerts'] as &$a) { if ($a['status'] === 'Active') $a['status'] = 'Resolved'; }
            unset($a);
        } else {
            add_alert($s, $now, 'Manual', 'Valve closed', 'Resolved');
        }
    });
    echo json_encode(['ok' => true]);
    exit;
}

// Browser -> server: save detection settings.
if ($action === 'settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = body();
    $num = fn($k, $lo, $hi, $d) => max($lo, min($hi, isset($in[$k]) ? (float)$in[$k] : $d));
    with_state(function (array &$s) use ($num) {
        $c = $s['settings'];
        $s['settings'] = [
            'night_start' => (int)$num('night_start', 0, 23, $c['night_start']),
            'night_end' => (int)$num('night_end', 1, 24, $c['night_end']),
            'night_threshold' => $num('night_threshold', 0.05, 5, $c['night_threshold']),
            'continuous_minutes' => (int)$num('continuous_minutes', 1, 720, $c['continuous_minutes']),
            'continuous_threshold' => $num('continuous_threshold', 0.05, 5, $c['continuous_threshold']),
            'full_card' => $num('full_card', 1, 60, $c['full_card']),
        ];
    });
    echo json_encode(['ok' => true]);
    exit;
}

// Browser -> server: current status (polled every second).
if ($action === 'status') {
    $out = with_state(function (array &$s) {
        $now = time();
        $age = $s['last_seen'] ? $now - $s['last_seen'] : null;
        $online = $age !== null && $age <= OFFLINE_AFTER;
        $days = $s['days'];
        $days[$s['day']] = round($s['used_today'], 1);
        $alerts = array_map(fn($a) => [
            'when' => when($a['ts']), 'rule' => $a['rule'], 'action' => $a['action'], 'status' => $a['status'],
        ], array_slice($s['alerts'], 0, 20));
        return [
            'now' => $now,
            'hour' => (int)date('G', $now),
            'online' => $online,
            'age' => $age,
            'flow' => round($s['flow'], 2),
            'probe_wet' => $s['probe_wet'],
            'valve_open' => $online ? $s['valve_open'] : $s['valve_desired'],
            'used_today' => round($s['used_today'], 1),
            'hourly' => array_map(fn($v) => round($v, 2), $s['hourly']),
            'flagged' => $s['flagged'],
            'leak' => ['active' => $s['leak']['active'], 'rule' => $s['leak']['rule'],
                       'time' => $s['leak']['ts'] ? date('H:i', $s['leak']['ts']) : ''],
            'alerts' => $alerts,
            'samples' => $s['samples'],
            'days' => $days,
            'settings' => $s['settings'],
        ];
    }, false);
    echo json_encode($out);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'unknown action']);
