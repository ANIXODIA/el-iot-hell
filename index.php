<?php require __DIR__ . '/config.php'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Leak monitor</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --ink:#10303f; --muted:#5d7681; --bg:#f1f6f7; --card:#fbfdfd; --line:#e2ecee;
  --side:#0c2b3a; --side-on:#17485e; --side-text:#bfd3da;
  --ok-bg:#e0f0e6; --ok:#1d5a3c; --ok-wave:#c3e0cd;
  --bad-bg:#fbe3e1; --bad:#9b2c2c; --bad-wave:#f6cdca;
  --off-bg:#e8eef0; --off:#4b6671; --off-wave:#d3dde0;
  --water:#bfe3f2; --water-deep:#8ccbe3; --line-c:#3a9bb8; --area:#cfe9f3; --night:#f7e7d0; --flag:#b3261e;
}
*{box-sizing:border-box}
html,body{margin:0;height:100%}
body{font-family:"Space Grotesk",system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);color:var(--ink);font-size:14px}
button{font:inherit;color:inherit;cursor:pointer}
button:focus-visible,input:focus-visible{outline:2px solid var(--line-c);outline-offset:2px}
.app{display:grid;grid-template-columns:200px 1fr;min-height:100%}
.side{background:var(--side);padding:22px 12px;position:sticky;top:0;height:100vh}
.brand{display:flex;align-items:center;gap:9px;color:#fff;font-weight:600;padding:0 8px 22px}
.brand svg{width:15px;height:15px}
.nav{display:flex;align-items:center;gap:10px;width:100%;border:0;background:none;color:var(--side-text);padding:9px 10px;border-radius:8px;margin-bottom:4px;text-align:left}
.nav svg{width:15px;height:15px;flex:none}
.nav.on{background:var(--side-on);color:#fff}
.nav .short{display:none}
main{padding:26px 34px 40px;max-width:1000px;width:100%}
.view{display:none}.view.on{display:block}
.head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px}
h1{font-size:26px;margin:0;font-weight:600}
.sub{margin:4px 0 0;color:var(--muted);font-size:12px}
.pills{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}
.pill{display:inline-flex;align-items:center;gap:6px;background:#dfeee5;color:var(--ok);border-radius:999px;padding:5px 11px;font-size:11px;white-space:nowrap}
.pill.bad{background:var(--bad-bg);color:var(--bad)}
.pill.off{background:var(--off-bg);color:var(--off)}
.pill.grey{background:#e4edef;color:var(--muted)}
.dot{width:6px;height:6px;border-radius:50%;background:currentColor}
.seg-row{display:flex;align-items:center;gap:12px;margin-bottom:16px;font-size:11px;color:var(--muted)}
.seg{display:inline-flex;background:#e4edef;border-radius:999px;padding:3px}
.seg button{border:0;background:none;padding:6px 16px;border-radius:999px;font-size:11px;color:var(--muted)}
.seg button.on{background:#fff;color:var(--ink);font-weight:600;box-shadow:0 1px 2px rgba(16,48,63,.12)}
.card{background:var(--card);border-radius:18px;padding:20px 22px}
.top{display:grid;grid-template-columns:1fr 216px;gap:14px;margin-bottom:14px}
.status{position:relative;overflow:hidden;padding:22px 22px 70px;min-height:140px}
.status.ok{background:var(--ok-bg);color:var(--ok);--wave:var(--ok-wave)}
.status.leak{background:var(--bad-bg);color:var(--bad);--wave:var(--bad-wave)}
.status.off{background:var(--off-bg);color:var(--off);--wave:var(--off-wave)}
.status .lab{font-size:11px;margin-left:44px}
.status .row{display:flex;align-items:center;gap:12px}
.status .row svg{width:32px;height:32px;flex:none}
.status h2{margin:0;font-size:24px;font-weight:600}
.status p{margin:10px 0 14px;font-size:12px;max-width:34em;color:var(--ink);opacity:.8}
.btn{border:1.5px solid currentColor;background:transparent;border-radius:999px;padding:8px 18px;font-size:13px;font-weight:500}
.status.leak .btn{background:var(--side);color:#fff;border-color:var(--side);padding:14px 20px;width:100%;border-radius:14px;font-weight:600}
.btn:disabled{opacity:.5;cursor:wait}
.status .waves{position:absolute;left:0;right:0;bottom:0;height:46px;width:100%}
.flow{position:relative;overflow:hidden;padding:20px 22px}
.flow .lab{font-size:11px;color:var(--muted)}
.flow .big{font-size:36px;font-weight:600;margin:4px 0 2px}
.flow .big small{font-size:15px;font-weight:500;margin-left:3px}
.flow .note{font-size:10px;color:var(--muted);max-width:170px;position:relative;z-index:1}
.level{position:absolute;left:0;right:0;bottom:0;height:0;background:var(--water);transition:height .9s ease}
.level svg{position:absolute;left:0;top:-13px;width:200%;height:14px;animation:slide 6s linear infinite}
.level svg path{fill:var(--water)}
@keyframes slide{to{transform:translateX(-50%)}}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:14px}
.stat{padding:16px 20px}
.stat .lab{font-size:11px;color:var(--muted)}
.stat .val{font-size:24px;font-weight:600;margin:6px 0 4px}
.stat .val.bad{color:var(--bad)}
.stat .note{font-size:10px;color:var(--muted)}
.stat.m-only{display:none}
.chart{margin-bottom:14px}
.chart-h{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px}
.chart-h h3,.alerts h3{margin:0;font-size:14px;font-weight:600}
.legend{display:flex;gap:14px;font-size:10px;color:var(--muted);align-items:center}
.legend i{display:inline-block;vertical-align:middle;margin-right:5px}
.lg-line{width:14px;height:2px;background:var(--line-c)}
.lg-dot{width:7px;height:7px;border-radius:50%;background:var(--flag)}
.lg-box{width:9px;height:9px;border-radius:2px;background:var(--night)}
.chart svg{width:100%;height:auto;display:block;overflow:visible}
.axis{font-size:10px;fill:var(--muted)}
.alerts{padding:18px 22px 10px}
table{width:100%;border-collapse:collapse;font-size:12px}
th{font-weight:500;color:var(--muted);text-align:left;padding:10px 0 8px;font-size:11px}
td{padding:11px 0;border-top:1px solid var(--line)}
th:last-child,td:last-child{text-align:right}
.badge{display:inline-block;border-radius:999px;padding:4px 12px;font-size:11px;background:#e1ebee;color:var(--muted)}
.badge.active{background:#fbd7d3;color:var(--bad)}
.empty{color:var(--muted);padding:14px 0;font-size:12px}
.lastalert{display:none}
.lastalert .r{display:flex;justify-content:space-between;align-items:center}
.lastalert p{margin:8px 0 2px;font-size:12px}
.form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:6px}
.form label{display:grid;gap:5px;font-size:11px;color:var(--muted)}
.form input{font:inherit;font-size:14px;padding:9px 11px;border:1px solid #cfdde1;border-radius:10px;background:#fff;color:var(--ink)}
.save{margin-top:16px;background:var(--side);color:#fff;border:0;border-radius:999px;padding:10px 22px;font-weight:500}
.msg{margin-left:12px;font-size:12px;color:var(--ok)}
code{background:#e4edef;padding:2px 6px;border-radius:6px;font-size:12px;word-break:break-all}
.help{font-size:12px;color:var(--muted);line-height:1.6;margin:0 0 6px}
.kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
@media (max-width:760px){
  .app{display:block;padding-bottom:78px}
  .side{position:fixed;left:0;right:0;bottom:0;top:auto;height:auto;z-index:5;display:flex;padding:8px 6px calc(8px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line);background:var(--card)}
  .brand{display:none}
  .nav{flex-direction:column;gap:4px;font-size:10px;justify-content:center;align-items:center;color:var(--muted);margin:0;padding:6px 2px}
  .nav.on{background:none;color:var(--line-c)}
  .nav .long{display:none}.nav .short{display:inline}
  main{padding:calc(18px + env(safe-area-inset-top,0px)) 14px 20px}
  h1{font-size:22px}
  .sub{display:none}
  .top{grid-template-columns:1fr}
  .flow{display:none}
  .stats{grid-template-columns:1fr 1fr}
  .stat.m-only{display:block}
  .stat.d-only{display:none}
  .status{padding:20px 18px 64px}
  .lastalert{display:block}
  .alerts.d-only{display:none}
  .form,.kpis{grid-template-columns:1fr}
}
@media (prefers-reduced-motion:reduce){.level svg{animation:none}.level{transition:none}}
</style>
</head>
<body>
<div class="app">
  <nav class="side" aria-label="Sections">
    <div class="brand">
      <svg viewBox="0 0 24 24" fill="none" stroke="#7fd0e8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c3.5 4.2 6 7.3 6 10.5a6 6 0 0 1-12 0C6 10.3 8.5 7.2 12 3z"/></svg>
      Leak monitor
    </div>
    <button class="nav on" data-view="live"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg><span class="long">Live status</span><span class="short">Live</span></button>
    <button class="nav" data-view="history"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 20V10M12 20V4M18 20v-6"/></svg>History</button>
    <button class="nav" data-view="alerts"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 16v-5a6 6 0 1 0-12 0v5l-2 2h16zM10 21h4"/></svg>Alerts</button>
    <button class="nav" data-view="settings"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>Settings</button>
    <button class="nav" data-view="impact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>Impact</button>
  </nav>

  <main>
    <!-- LIVE STATUS -->
    <section class="view on" id="v-live">
      <div class="head">
        <div><h1>Live status</h1><p class="sub">Home, main water line</p></div>
        <div class="pills">
          <span class="pill off" id="pill-dev"><i class="dot"></i><span id="pill-dev-t">Connecting</span></span>
          <span class="pill grey" id="pill-sample" hidden>Sample data</span>
        </div>
      </div>

      <div class="seg-row">
        <span>Preview state</span>
        <div class="seg" role="group" aria-label="Preview state">
          <button data-prev="live" class="on">Live</button>
          <button data-prev="normal">Normal</button>
          <button data-prev="leak">Leak detected</button>
        </div>
      </div>

      <div class="top">
        <div class="card status ok" id="status">
          <div class="lab" id="st-lab">System status</div>
          <div class="row">
            <svg id="st-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></svg>
            <h2 id="st-title">Normal</h2>
          </div>
          <p id="st-text"></p>
          <button class="btn" id="st-btn" type="button">Close valve</button>
          <svg class="waves" viewBox="0 0 400 46" preserveAspectRatio="none" aria-hidden="true"><path d="M0 28 C60 8 110 8 170 26 S290 44 400 22 V46 H0Z" fill="var(--wave)"/><path d="M0 38 C70 22 130 24 200 36 S320 46 400 34 V46 H0Z" fill="var(--wave)" opacity=".6"/></svg>
        </div>

        <div class="card flow">
          <div class="lab">Flow rate</div>
          <div class="big"><span id="flow-v">0.0</span><small>L/min</small></div>
          <div class="note" id="flow-note">Water level shows flow. A full card is 15 L/min.</div>
          <div class="level" id="level"><svg viewBox="0 0 200 14" preserveAspectRatio="none" aria-hidden="true"><path d="M0 7 Q12.5 0 25 7 T50 7 T75 7 T100 7 T125 7 T150 7 T175 7 T200 7 V14 H0Z"/></svg></div>
        </div>
      </div>

      <div class="stats">
        <div class="card stat m-only"><div class="lab">Flow now</div><div class="val"><span id="flow-m">0.0</span> <small style="font-size:12px;font-weight:500">L/min</small></div></div>
        <div class="card stat"><div class="lab">Used today</div><div class="val" id="used">0 L</div><div class="note">Since midnight</div></div>
        <div class="card stat"><div class="lab">Valve</div><div class="val" id="valve">Open</div><div class="note">Solenoid, normally open</div></div>
        <div class="card stat"><div class="lab">Water probe</div><div class="val" id="probe">Dry</div><div class="note">Floor sensor</div></div>
      </div>

      <div class="card stat lastalert" id="last-alert" style="margin-bottom:14px"></div>

      <div class="card chart">
        <div class="chart-h">
          <h3>Water use by hour, today</h3>
          <div class="legend"><span><i class="lg-line"></i>Normal use</span><span><i class="lg-dot"></i>Flagged</span><span><i class="lg-box"></i><span id="night-lg">Night window</span></span></div>
        </div>
        <div id="c-hour"></div>
      </div>

      <div class="card chart">
        <div class="chart-h"><h3>Flow, last 2 minutes</h3><div class="legend"><span id="c-live-max"></span></div></div>
        <div id="c-live"></div>
      </div>

      <div class="card alerts d-only">
        <h3>Recent alerts</h3>
        <div id="t-recent"></div>
      </div>
    </section>

    <!-- HISTORY -->
    <section class="view" id="v-history">
      <div class="head"><div><h1>History</h1><p class="sub">Water used per day, last 7 days</p></div></div>
      <div class="card chart"><div id="c-days"></div></div>
    </section>

    <!-- ALERTS -->
    <section class="view" id="v-alerts">
      <div class="head"><div><h1>Alerts</h1><p class="sub">Most recent first</p></div></div>
      <div class="card alerts"><div id="t-all"></div></div>
    </section>

    <!-- SETTINGS -->
    <section class="view" id="v-settings">
      <div class="head"><div><h1>Settings</h1><p class="sub">Leak rules and ESP32 connection</p></div></div>
      <div class="card" style="margin-bottom:14px">
        <h3 style="margin:0 0 10px;font-size:14px">ESP32 connection</h3>
        <p class="help">Set the ESP32 to send a reading every second to:</p>
        <p class="help"><code id="endpoint"></code></p>
        <p class="help">Send the header <code>X-Device-Token</code> with the token from <code>config.php</code>.</p>
      </div>
      <form class="card" id="form" autocomplete="off">
        <h3 style="margin:0 0 4px;font-size:14px">Leak rules</h3>
        <div class="form">
          <label>Night window starts (hour, 0 to 23)<input name="night_start" type="number" min="0" max="23" step="1"></label>
          <label>Night window ends (hour, 1 to 24)<input name="night_end" type="number" min="1" max="24" step="1"></label>
          <label>Night flow limit (L/min)<input name="night_threshold" type="number" min="0.05" max="5" step="0.05"></label>
          <label>Continuous flow alert after (minutes)<input name="continuous_minutes" type="number" min="1" max="720" step="1"></label>
          <label>Continuous flow limit (L/min)<input name="continuous_threshold" type="number" min="0.05" max="5" step="0.05"></label>
          <label>Full flow card (L/min)<input name="full_card" type="number" min="1" max="60" step="1"></label>
        </div>
        <button class="save" type="submit">Save settings</button><span class="msg" id="save-msg" role="status"></span>
      </form>
    </section>

    <!-- IMPACT -->
    <section class="view" id="v-impact">
      <div class="head"><div><h1>Impact</h1><p class="sub">Last 7 days</p></div></div>
      <div class="kpis">
        <div class="card stat"><div class="lab">Water used</div><div class="val" id="k-used">0 L</div></div>
        <div class="card stat"><div class="lab">Leaks caught</div><div class="val" id="k-leaks">0</div></div>
        <div class="card stat"><div class="lab">Valve closed by monitor</div><div class="val" id="k-auto">0</div></div>
      </div>
    </section>
  </main>
</div>

<script>
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
let preview = 'live';      // live | normal | leak
let last = null;           // last live reply from api.php
let pv = {samples: []};    // preview samples
let busy = false;

/* ---------- navigation ---------- */
$$('.nav').forEach(b => b.onclick = () => {
  $$('.nav').forEach(x => x.classList.toggle('on', x === b));
  $$('.view').forEach(v => v.classList.toggle('on', v.id === 'v-' + b.dataset.view));
  if (last) renderOther(last);
});
$$('[data-prev]').forEach(b => b.onclick = () => {
  preview = b.dataset.prev;
  $$('[data-prev]').forEach(x => x.classList.toggle('on', x === b));
  pv.samples = [];
  tick();
});

/* ---------- data ---------- */
async function api(action, opt) {
  const r = await fetch('api.php?action=' + action, opt);
  if (!r.ok) throw new Error('HTTP ' + r.status);
  return r.json();
}
function post(action, data) {
  return api(action, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data)});
}

const SAMPLE_HOURLY = [0,0,0,0,0,0,1.5,9,6,1.5,.4,2.5,4.5,2,.5,.4,.6,3,8,12,7,1,0,0];
const SAMPLE_ALERTS = [
  {when:'Wed, 19:05', rule:'Continuous flow', action:'Valve closed', status:'Resolved'},
  {when:'Mon, 02:41', rule:'Night flow', action:'Valve closed', status:'Resolved'}
];

function fromLive(d) {
  return {src:'live', online:d.online, age:d.age, leak:d.leak.active, rule:d.leak.rule, leakTime:d.leak.time,
    flow:d.online ? d.flow : 0, used:d.used_today, valveOpen:d.valve_open, probeWet:d.probe_wet,
    hourly:d.hourly, flagged:d.flagged, hour:d.hour, alerts:d.alerts, samples:d.samples, now:d.now,
    night:[d.settings.night_start, d.settings.night_end], full:d.settings.full_card};
}
function fromPreview() {
  const leak = preview === 'leak';
  const now = Math.floor(Date.now() / 1000);
  const f = leak ? 0 : Math.max(0, 4.8 + Math.sin(now / 3) * 0.6 + (Math.random() - .5) * .5);
  pv.samples.push([now, +f.toFixed(2)]);
  pv.samples = pv.samples.slice(-120);
  const flagged = Array(24).fill(false);
  if (leak) flagged[1] = true;
  return {src:'preview', online:true, age:2, leak, rule:'Night flow', leakTime:'01:04',
    flow:f, used:leak ? 5 : 296, valveOpen:!leak, probeWet:false,
    hourly:leak ? Array(24).fill(0) : SAMPLE_HOURLY, flagged, hour:23,
    alerts:leak ? [{when:'Today, 01:04', rule:'Night flow', action:'Valve closed', status:'Active'}, ...SAMPLE_ALERTS] : SAMPLE_ALERTS,
    samples:pv.samples, now, night:[1,4], full:15};
}

async function tick() {
  if (preview === 'live') {
    try { last = await api('status'); render(fromLive(last)); renderOther(last); }
    catch (e) { render({src:'live', online:false, age:null, error:true, leak:false, flow:0, used:0, valveOpen:true,
      probeWet:false, hourly:Array(24).fill(0), flagged:[], hour:0, alerts:[], samples:[], now:0, night:[1,4], full:15}); }
  } else {
    render(fromPreview());
  }
}

/* ---------- charts (plain SVG) ---------- */
function smooth(pts, base) {
  if (pts.length < 2) return '';
  let d = `M${pts[0][0]},${pts[0][1]}`;
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i-1] || pts[i], p1 = pts[i], p2 = pts[i+1], p3 = pts[i+2] || p2;
    const c1 = [p1[0] + (p2[0]-p0[0])/6, Math.min(base, p1[1] + (p2[1]-p0[1])/6)];
    const c2 = [p2[0] - (p3[0]-p1[0])/6, Math.min(base, p2[1] - (p3[1]-p1[1])/6)];
    d += ` C${c1[0]},${c1[1]} ${c2[0]},${c2[1]} ${p2[0]},${p2[1]}`;
  }
  return d;
}
function hourChart(v) {
  const W = 680, H = 190, pt = 12, base = H - 6, left = 6, right = W - 6;
  const last = v.src === 'live' ? v.hour : 23;
  const max = Math.max(5, ...v.hourly) * 1.15;
  const x = i => left + i / 23 * (right - left);
  const y = val => base - val / max * (base - pt);
  const pts = v.hourly.slice(0, last + 1).map((val, i) => [x(i), y(val)]);
  const line = smooth(pts, base);
  const area = pts.length > 1 ? `${line} L${pts[pts.length-1][0]},${base} L${pts[0][0]},${base}Z` : '';
  const grid = [0.25, 0.5, 0.75].map(g => `<line x1="${left}" x2="${right}" y1="${base - g*(base-pt)}" y2="${base - g*(base-pt)}" stroke="#d9e5e8" stroke-dasharray="2 4"/>`).join('');
  const night = `<rect x="${x(v.night[0])}" y="${pt}" width="${x(Math.min(v.night[1],23)) - x(v.night[0])}" height="${base-pt}" rx="3" fill="var(--night)"/>`;
  const flags = v.flagged.map((f, i) => f ? `<circle cx="${x(i)}" cy="${y(v.hourly[i])}" r="4.5" fill="var(--flag)"/>` : '').join('');
  const labels = [[0,'00:00'],[6,'06:00'],[12,'12:00'],[18,'18:00'],[23,'23:00']]
    .map(([i,t]) => `<text class="axis" x="${x(i)}" y="${H+16}" text-anchor="${i===0?'start':i===23?'end':'middle'}">${t}</text>`).join('');
  return `<svg viewBox="0 0 ${W} ${H+22}" role="img" aria-label="Water use by hour">${grid}${night}<path d="${area}" fill="var(--area)" opacity=".8"/><path d="${line}" fill="none" stroke="var(--line-c)" stroke-width="2.2" stroke-linejoin="round"/>${flags}<line x1="${left}" x2="${right}" y1="${base}" y2="${base}" stroke="#9fc3cf"/>${labels}</svg>`;
}
function liveChart(v) {
  const W = 680, H = 130, pt = 10, base = H - 4, WIN = 120;
  const s = v.samples;
  const max = Math.max(5, ...s.map(a => a[1])) * 1.2;
  const x = t => 4 + (t - (v.now - WIN)) / WIN * (W - 8);
  const y = f => base - f / max * (base - pt);
  const pts = s.filter(a => a[0] > v.now - WIN).map(a => [x(a[0]), y(a[1])]);
  const line = smooth(pts, base);
  const area = pts.length > 1 ? `${line} L${pts[pts.length-1][0]},${base} L${pts[0][0]},${base}Z` : '';
  const grid = [0.5].map(g => `<line x1="4" x2="${W-4}" y1="${base-g*(base-pt)}" y2="${base-g*(base-pt)}" stroke="#d9e5e8" stroke-dasharray="2 4"/>`).join('');
  $('#c-live-max').textContent = 'Scale: 0 to ' + max.toFixed(0) + ' L/min';
  return `<svg viewBox="0 0 ${W} ${H+20}" role="img" aria-label="Flow, last 2 minutes">${grid}<path d="${area}" fill="var(--area)" opacity=".8"/><path d="${line}" fill="none" stroke="var(--line-c)" stroke-width="2.2" stroke-linejoin="round"/><line x1="4" x2="${W-4}" y1="${base}" y2="${base}" stroke="#9fc3cf"/><text class="axis" x="4" y="${H+16}">2 min ago</text><text class="axis" x="${W-4}" y="${H+16}" text-anchor="end">now</text></svg>`;
}
function dayChart(days) {
  const keys = [];
  for (let i = 6; i >= 0; i--) { const d = new Date(Date.now() - i * 864e5); keys.push(d.toISOString().slice(0,10)); }
  const names = keys.map(k => new Date(k + 'T12:00:00').toLocaleDateString('en', {weekday:'short'}));
  const vals = keys.map(k => days[k] || 0);
  const W = 680, H = 200, base = H - 4, max = Math.max(50, ...vals) * 1.15, bw = 52;
  const bars = vals.map((v, i) => {
    const cx = 40 + i * ((W - 80) / 6), h = v / max * (base - 24);
    return `<rect x="${cx - bw/2}" y="${base - h}" width="${bw}" height="${h}" rx="6" fill="var(--area)" stroke="var(--line-c)" stroke-width="1.5"/>
      <text class="axis" x="${cx}" y="${base - h - 6}" text-anchor="middle">${Math.round(v)} L</text>
      <text class="axis" x="${cx}" y="${H + 14}" text-anchor="middle">${names[i]}</text>`;
  }).join('');
  return `<svg viewBox="0 0 ${W} ${H + 22}" role="img" aria-label="Water used per day">${bars}<line x1="4" x2="${W-4}" y1="${base}" y2="${base}" stroke="#9fc3cf"/></svg>`;
}

/* ---------- rendering ---------- */
const ICON_OK = '<circle cx="16" cy="16" r="13"/><path d="M10 16.5l4 4 8-9"/>';
const ICON_BAD = '<path d="M16 4L2 28h28z"/><path d="M16 13v7M16 24v.5"/>';
const ICON_OFF = '<circle cx="16" cy="16" r="13"/><path d="M10 10l12 12M22 10L10 22"/>';

function alertTable(rows, limit) {
  rows = rows.slice(0, limit);
  if (!rows.length) return '<div class="empty">No alerts yet. When the monitor closes the valve, it will show here.</div>';
  return `<table><thead><tr><th>When</th><th>Rule</th><th>Action</th><th>Status</th></tr></thead><tbody>` +
    rows.map(a => `<tr><td>${a.when}</td><td>${a.rule}</td><td>${a.action}</td><td><span class="badge ${a.status === 'Active' ? 'active' : ''}">${a.status}</span></td></tr>`).join('') + '</tbody></table>';
}

function render(v) {
  const st = $('#status');
  const mode = !v.online ? 'off' : v.leak ? 'leak' : 'ok';
  st.className = 'card status ' + mode;
  $('#st-icon').innerHTML = mode === 'ok' ? ICON_OK : mode === 'leak' ? ICON_BAD : ICON_OFF;
  $('#st-lab').style.display = mode === 'leak' ? 'none' : '';
  const btn = $('#st-btn');
  btn.dataset.act = v.valveOpen && !v.leak ? 'close' : 'open';
  btn.textContent = btn.dataset.act === 'close' ? 'Close valve' : 'Reopen valve';
  if (mode === 'ok') {
    $('#st-title').textContent = 'Normal';
    $('#st-text').textContent = v.valveOpen ? 'No leaks detected. Water use looks normal for this time of day.' : 'The valve was closed by hand. Water is off.';
  } else if (mode === 'leak') {
    $('#st-title').textContent = 'Leak detected';
    $('#st-text').textContent = `${v.rule} detected at ${v.leakTime}. The valve is closed and the buzzer is on.`;
  } else {
    $('#st-title').textContent = 'Device offline';
    $('#st-text').textContent = v.error ? 'Cannot reach the server. Check that this page is served by PHP.' :
      v.age === null ? 'No reading from the ESP32 yet. Check power and Wi-Fi.' : `No reading from the ESP32 for ${v.age} seconds. Check power and Wi-Fi.`;
  }

  const pill = $('#pill-dev');
  pill.className = 'pill ' + (mode === 'off' ? 'off' : mode === 'leak' ? 'bad' : '');
  $('#pill-dev-t').textContent = mode === 'off' ? 'Device offline' : `Device online, updated ${v.age} s ago`;
  $('#pill-sample').hidden = v.src !== 'preview';

  const f = v.flow;
  $('#flow-v').textContent = f.toFixed(1);
  $('#flow-m').textContent = f.toFixed(1);
  $('#flow-note').textContent = `Water level shows flow. A full card is ${v.full} L/min.`;
  $('#level').style.height = Math.min(100, f / v.full * 100) + '%';
  $('#used').textContent = Math.round(v.used) + ' L';
  const valve = $('#valve'); valve.textContent = v.valveOpen ? 'Open' : 'Closed'; valve.className = 'val' + (v.valveOpen ? '' : ' bad');
  const probe = $('#probe'); probe.textContent = v.probeWet ? 'Wet' : 'Dry'; probe.className = 'val' + (v.probeWet ? ' bad' : '');

  const a = v.alerts[0];
  $('#last-alert').innerHTML = a
    ? `<div class="r"><div class="lab" style="font-size:14px;font-weight:600;color:var(--ink)">Last alert</div><span class="badge ${a.status === 'Active' ? 'active' : ''}">${a.status}</span></div>
       <p>${a.when}. ${a.rule}, ${a.action.toLowerCase()}.</p>${v.src === 'preview' ? '<div class="note">Sample data</div>' : ''}`
    : `<div class="lab" style="font-size:14px;font-weight:600;color:var(--ink)">Last alert</div><p class="note">No alerts yet</p>`;

  $('#night-lg').textContent = `Night window, ${String(v.night[0]).padStart(2,'0')}:00 to ${String(v.night[1]).padStart(2,'0')}:00`;
  $('#c-hour').innerHTML = hourChart(v);
  $('#c-live').innerHTML = liveChart(v);
  $('#t-recent').innerHTML = alertTable(v.alerts, 5);
}

function renderOther(d) {
  $('#t-all').innerHTML = alertTable(d.alerts, 50);
  $('#c-days').innerHTML = dayChart(d.days);
  const keys = Object.keys(d.days).sort().slice(-7);
  $('#k-used').textContent = Math.round(keys.reduce((n, k) => n + d.days[k], 0)) + ' L';
  $('#k-leaks').textContent = d.alerts.filter(a => a.rule !== 'Manual').length;
  $('#k-auto').textContent = d.alerts.filter(a => a.rule !== 'Manual' && a.action === 'Valve closed').length;
  $('#endpoint').textContent = new URL('api.php?action=push', location.href).href;
  const form = $('#form');
  if (!form.contains(document.activeElement) && !form.dataset.filled) {
    Object.entries(d.settings).forEach(([k, val]) => { if (form.elements[k]) form.elements[k].value = val; });
    form.dataset.filled = '1';
  }
}

/* ---------- actions ---------- */
$('#st-btn').onclick = async e => {
  const btn = e.currentTarget;
  if (preview !== 'live') { return; } // preview buttons do nothing
  btn.disabled = true;
  try { await post('valve', {valve: btn.dataset.act}); await tick(); } catch (err) {}
  btn.disabled = false;
};
$('#form').onsubmit = async e => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target).entries());
  const msg = $('#save-msg');
  try { await post('settings', data); msg.textContent = 'Saved'; await tick(); } catch (err) { msg.textContent = 'Could not save'; }
  setTimeout(() => msg.textContent = '', 2500);
};

tick();
setInterval(() => { if (!busy) { busy = true; tick().finally(() => busy = false); } }, 1000);
</script>
</body>
</html>
