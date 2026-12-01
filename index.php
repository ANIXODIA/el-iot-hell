<?php date_default_timezone_set('Asia/Jakarta'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Leak monitor</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">

</head>
<body>
<div class="app">
<aside>
<div class="brand"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s6 6.4 6 10.5A6 6 0 0 1 6 13.5C6 9.400 12 3 12 3z"/></svg>Leak monitor</div>
<nav id="nav">
<a href="#live" data-v="live"><svg viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>Live status</a>
<a href="#history" data-v="history"><svg viewBox="0 0 24 24"><path d="M6 20V10M12 20V4M18 20v-7"/></svg>History</a>
<a href="#alerts" data-v="alerts"><svg viewBox="0 0 24 24"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-4 10.500c.700.800 1 1.500 1 2.500h6c0-1 .300-1.700 1-2.500A6 6 0 0 0 12 3z"/></svg>Alerts</a>
<a href="#settings" data-v="settings"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>Settings</a>
<a href="#impact" data-v="impact"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>Impact</a>
</nav>
</aside>
<main>
<header>
<div><h1 id="title">Live status</h1><div class="sub">Home, main water line</div></div>
<div class="chips"><span class="chip live" id="online"><i></i><span id="upd">Device online, updated 2 s ago</span></span><span class="chip" id="modechip">Live data</span></div>
</header>

<section class="view" id="v-live">
<div class="seg">Preview state<div role="group" aria-label="Preview state"><button data-m="live" class="on">Live</button><button data-m="normal">Normal</button><button data-m="leak">Leak detected</button></div></div>
<div class="grid g2">
<div class="card status" id="stcard">
<div class="row"><svg id="sticon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m7.500 12.500 3 3 6-7"/></svg><div><div class="lab">System status</div><h2 id="sttxt">Normal</h2></div></div>
<p id="stmsg"></p><button class="btn" id="stbtn" hidden>Mark resolved and reopen</button>
<svg class="hills" viewBox="0 0 400 34" preserveAspectRatio="none"><path d="M0 24Q60 6 120 22T240 20T400 14V34H0Z" fill="currentColor" opacity=".25"/><path d="M0 30Q80 14 160 28T320 26T400 24V34H0Z" fill="currentColor" opacity=".25"/></svg>
</div>
<div class="card flowc"><div class="txt"><div class="mini">Flow rate</div><div class="big"><span id="flow">4.8</span> <small>L/min</small></div><div class="mini" style="max-width:24ch;margin-top:4px">Water level shows flow. A full card is 15 L/min.</div></div><div class="water" id="water"></div></div>
</div>
<div class="grid g3 keep" style="margin-top:14px">
<div class="card stat"><div class="mini">Used today</div><div class="v" id="total">296 L</div><div class="mini">Since midnight</div></div>
<div class="card stat"><div class="mini">Valve</div><div class="v" id="valve">Open</div><div class="mini">Solenoid, normally closed</div></div>
<div class="card stat"><div class="mini">Water probe</div><div class="v" id="probe">Dry</div><div class="mini">Floor sensor</div></div>
</div>
<div class="card chartcard" style="margin-top:14px">
<div class="chead"><h3>Water use by hour, today</h3><div class="legend"><span><i style="width:14px;height:2px;background:var(--line-c)"></i>Normal use</span><span><i style="width:8px;height:8px;border-radius:50%;background:#c0352c"></i>Flagged</span><span><i style="width:10px;height:10px;border-radius:2px;background:var(--night)"></i>Night window, 00:00 to 04:59</span></div></div>
<div class="chart" id="chart"></div>
<div class="axis"><span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span></div>
</div>
<div class="card tcard"><h3>Recent alerts</h3><table><thead><tr><th>When</th><th>Rule</th><th>Action</th><th>Status</th></tr></thead><tbody id="recent"></tbody></table></div>
</section>

<section class="view" id="v-history">
<div class="card" style="margin-top:16px"><h3 style="margin:0">Water use, last 7 days</h3><div class="mini">Litres per day</div>
<div class="bars" id="bars"></div><div style="height:20px"></div></div>
<div class="card tcard"><h3>Latest readings</h3><div class="mini">One reading every 5 seconds from the ESP32</div><table><thead><tr><th>Time</th><th>Flow</th><th>Total today</th><th>Probe</th><th>Valve</th></tr></thead><tbody id="log"></tbody></table></div>
</section>

<section class="view" id="v-alerts">
<div class="card tcard" style="margin-top:16px"><h3>All alerts</h3><div class="mini">Mark an alert Acknowledged or Resolved. Resolving reopens the valve.</div><table><thead><tr><th>When</th><th>Rule</th><th>Action</th><th>Status</th><th></th></tr></thead><tbody id="allalerts"></tbody></table></div>
<div class="card tcard"><h3>Leak rules</h3><table><thead><tr><th>Rule</th><th>Triggers when</th><th>Action</th></tr></thead><tbody>
<tr><td><b>Continuous flow</b></td><td>Flow of 1 L/min or more, without a break, for 30 minutes</td><td>Close valve, alert</td></tr>
<tr><td><b>Night flow</b></td><td>Flow of 1 L/min or more for 60 seconds between 00:00 and 04:59</td><td>Close valve, alert</td></tr>
<tr><td><b>Water on floor</b></td><td>Water probe reads wet three times in a row</td><td>Close valve, alert</td></tr></tbody></table></div>
</section>

<section class="view" id="v-settings">
<div class="card" style="margin-top:16px"><h3 style="margin:0">Detection thresholds</h3><div class="mini">Stored as constants in main.py on the device</div>
<dl><dt>Minimum flow the sensor can read</dt><dd>1 L/min</dd><dt>Continuous flow limit</dt><dd>1800 s</dd><dt>Night flow limit</dt><dd>60 s</dd><dt>Night hours (WIB)</dt><dd>00:00 to 04:59</dd><dt>Wet probe readings in a row</dt><dd>3</dd><dt>Reading sent to server every</dt><dd>5 s</dd></dl></div>
<div class="card" style="margin-top:14px"><h3 style="margin:0">Device</h3><div class="mini">ESP32 running MicroPython</div>
<dl><dt>Device ID</dt><dd>esp32-01</dd><dt>Flow sensor YF-S201</dt><dd>GPIO 27</dd><dt>Water probe</dt><dd>GPIO 34</dd><dt>Relay (valve)</dt><dd>GPIO 26</dd><dt>Buzzer</dt><dd>GPIO 25</dd><dt>Green LED, valve open</dt><dd>GPIO 32</dd><dt>Red LED, leak</dt><dd>GPIO 33</dd><dt>Time zone</dt><dd>Asia/Jakarta</dd></dl></div>
</section>

<section class="view" id="v-impact">
<div class="grid g3" style="margin-top:16px">
<div class="card stat"><div class="mini">Leaks caught</div><div class="v" id="caught">2</div><div class="mini">This month</div></div>
<div class="card stat"><div class="mini">Used today</div><div class="v" id="imptoday">0 L</div><div class="mini">Since midnight</div></div>
<div class="card stat"><div class="mini">Open alerts</div><div class="v" id="impopen">0</div><div class="mini">Not yet resolved</div></div>
</div>
<div class="card tcard"><h3>Known risks and how they are handled</h3><table style="min-width:520px"><thead><tr><th>Risk</th><th>Level</th><th>Mitigation</th></tr></thead><tbody>
<tr><td>False alarm closes the valve</td><td><span class="pill Medium">Medium</span></td><td>Time limits, three wet readings, reopen from this dashboard</td></tr>
<tr><td>Leak under 1 L/min is not read by the flow sensor</td><td><span class="pill High">High</span></td><td>Water probe catches pooling water; stated as a limit</td></tr>
<tr><td>Wi-Fi or server is down</td><td><span class="pill Low">Low</span></td><td>Valve, buzzer and LED work locally; alert is resent</td></tr>
<tr><td>Power cut closes the valve</td><td><span class="pill Medium">Medium</span></td><td>Manual bypass pipe, power bank backup</td></tr>
<tr><td>Probe is rusty or dirty</td><td><span class="pill Low">Low</span></td><td>Regular cleaning, three readings in a row</td></tr>
<tr><td>Valve or relay fails to close</td><td><span class="pill Medium">Medium</span></td><td>Buzzer and alert stay on; close the main tap by hand</td></tr>
<tr><td>Fake data sent by someone else</td><td><span class="pill Low">Low</span></td><td>API key check, 403 response</td></tr>
<tr><td>Short circuit near water</td><td><span class="pill Medium">Medium</span></td><td>Low voltage, sealed box away from the pipe</td></tr>
</tbody></table></div>
</section>
</main>
</div>
<script src="dashboard.js"></script>
</body>
</html>
