// Leak monitor dashboard: reads api.php every 5 s, changes alert status via action.php
var $ = function (i) { return document.getElementById(i); };
var RULES = { continuous: 'Continuous flow', night: 'Night flow', floor: 'Water on floor', unknown: 'Unknown' };
var TITLES = { live: 'Live status', history: 'History', alerts: 'Alerts', settings: 'Settings', impact: 'Impact' };
var D = null, preview = 'live', lastId = 0, failed = false, lastOk = 0;

function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
function pill(s) { return '<span class="pill ' + esc(s) + '">' + esc(s.charAt(0).toUpperCase() + s.slice(1)) + '</span>'; }
function beep() {
  try {
    var c = new (window.AudioContext || window.webkitAudioContext)(), o = c.createOscillator(), g = c.createGain();
    o.frequency.value = 880; g.gain.value = .08; o.connect(g); g.connect(c.destination); o.start(); o.stop(c.currentTime + .25);
  } catch (e) {}
}

async function refresh() {
  try {
    var r = await fetch('api.php', { cache: 'no-store' });
    if (!r.ok) throw new Error(r.status);
    D = await r.json(); failed = false; lastOk = Date.now();
    var newest = D.alerts.length ? D.alerts[0].id : 0;
    if (lastId !== 0 && newest > lastId) beep();   // sound when a new alert arrives
    lastId = newest;
  } catch (e) { failed = true; }
  render();
}

async function setStatus(id, status) {
  await fetch('action.php', {
    method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'id=' + id + '&status=' + status
  });
  refresh();
}

function openAlert() {
  return D ? D.alerts.find(function (a) { return a.status !== 'resolved'; }) : null;
}

function path(vals) {
  var W = 900, H = 170, mx = Math.max.apply(null, vals) * 1.1 || 1, p = '', pts = [];
  vals.forEach(function (v, i) { pts.push([i / 23 * W, H - 4 - v / mx * (H - 24)]); });
  pts.forEach(function (q, i) {
    if (!i) { p = 'M' + q[0] + ' ' + q[1]; return; }
    var a = pts[i - 1], m = (a[0] + q[0]) / 2;
    p += ' C' + m + ' ' + a[1] + ' ' + m + ' ' + q[1] + ' ' + q[0] + ' ' + q[1];
  });
  return { d: p, pts: pts, W: W, H: H };
}

function chart(vals, flagHour) {
  var c = path(vals), nx = 5 / 23 * c.W;   // night window 00:00 to 04:59
  var h = '<svg viewBox="0 0 ' + c.W + ' ' + c.H + '" preserveAspectRatio="none" role="img" aria-label="Water use by hour">';
  h += '<rect x="0" y="0" width="' + nx + '" height="' + (c.H - 2) + '" rx="4" fill="var(--night)"/>';
  [.25, .5, .75].forEach(function (f) { h += '<line x1="0" x2="' + c.W + '" y1="' + (c.H * f) + '" y2="' + (c.H * f) + '" stroke="var(--line)" stroke-dasharray="2 5" vector-effect="non-scaling-stroke"/>'; });
  h += '<path d="' + c.d + ' L' + c.W + ' ' + (c.H - 2) + ' L0 ' + (c.H - 2) + 'Z" fill="var(--fill)" opacity=".85"/>';
  h += '<path d="' + c.d + '" fill="none" stroke="var(--line-c)" stroke-width="2" vector-effect="non-scaling-stroke"/>';
  h += '<line x1="0" x2="' + c.W + '" y1="' + (c.H - 2) + '" y2="' + (c.H - 2) + '" stroke="var(--line)" vector-effect="non-scaling-stroke"/></svg>';
  if (flagHour !== null) { var q = c.pts[flagHour]; h += '<span class="dot" style="left:' + (q[0] / c.W * 100) + '%;top:' + (q[1] / c.H * 100) + '%"></span>'; }
  $('chart').innerHTML = h;
}

function render() {
  if (!D) {
    $('upd').textContent = failed ? 'Cannot reach server' : 'Loading';
    $('online').className = 'chip live' + (failed ? ' off' : '');
    return;
  }
  var rd = D.reading, oa = openAlert();
  var flow = +rd.flow_lpm, valve = +rd.valve === 1, wet = +rd.wet === 1, total = D.today;
  var leak = !!oa, cause = oa ? oa.type : null, hourly = D.hourly.slice(), flag = oa ? +oa.h : null;
  if (preview === 'normal') { leak = false; flow = 4.8; valve = true; wet = false; flag = null; }
  if (preview === 'leak') { leak = true; cause = 'continuous'; flow = 0; valve = false; wet = false; flag = 19; }

  $('stcard').className = 'card status' + (leak ? ' leak' : '');
  $('sttxt').textContent = leak ? 'Leak detected' : 'Normal';
  $('sticon').innerHTML = leak ? '<path d="M12 3 2 21h20z"/><path d="M12 10v5M12 18v.01"/>' : '<circle cx="12" cy="12" r="10"/><path d="m7.500 12.500 3 3 6-7"/>';
  var msg = { continuous: 'Water ran without a break for 30 minutes. The valve is closed.', night: 'Water flowed during the night window. The valve is closed.', floor: 'The floor probe is wet. The valve is closed.', unknown: 'A leak was reported. The valve is closed.' };
  $('stmsg').textContent = leak ? msg[cause] : 'No leaks detected. Water use looks normal for this time of day.';
  $('stbtn').hidden = !leak;
  $('flow').textContent = flow.toFixed(1);
  $('water').style.setProperty('--lvl', Math.max(flow > 0 ? 10 : 0, Math.min(100, flow / 15 * 100)) + '%');
  $('total').textContent = total + ' L';
  $('valve').textContent = valve ? 'Open' : 'Closed';
  $('probe').textContent = wet ? 'Wet' : 'Dry'; $('probe').style.color = wet ? 'var(--badink)' : '';
  chart(hourly, flag);

  var rows = D.alerts.map(function (a) {
    return { a: a, base: '<td><b>' + esc(a.wh) + '</b></td><td>' + esc(RULES[a.type]) + '</td><td>Valve closed</td><td>' + pill(a.status) + '</td>' };
  });
  $('recent').innerHTML = rows.slice(0, 3).map(function (r) { return '<tr>' + r.base + '</tr>'; }).join('') || '<tr><td colspan="4">No alerts yet. The valve has never had to close.</td></tr>';
  $('allalerts').innerHTML = rows.map(function (r) {
    var a = r.a, x = '';
    if (a.status === 'active') x += '<button class="sm" data-a="' + a.id + '" data-s="acknowledged">Acknowledge</button>';
    if (a.status !== 'resolved') x += '<button class="sm" data-a="' + a.id + '" data-s="resolved">Resolve</button>';
    return '<tr>' + r.base + '<td>' + x + '</td></tr>';
  }).join('') || '<tr><td colspan="5">No alerts yet.</td></tr>';

  $('log').innerHTML = D.log.map(function (r) {
    return '<tr><td>' + esc(r.t) + '</td><td>' + (+r.flow_lpm).toFixed(2) + ' L/min</td><td>' + (+r.total_l).toFixed(1) + ' L</td><td>' + (+r.wet ? 'Wet' : 'Dry') + '</td><td>' + (+r.valve ? 'Open' : 'Closed') + '</td></tr>';
  }).join('');
  var mx = Math.max.apply(null, D.daily.map(function (d) { return +d.l; }).concat([1]));
  $('bars').innerHTML = D.daily.map(function (d) { return '<div style="height:' + Math.max(2, d.l / mx * 100) + '%" title="' + d.l + ' L"><span>' + esc(d.d) + '</span></div>'; }).join('');
  $('caught').textContent = D.month;
  $('impopen').textContent = D.alerts.filter(function (a) { return a.status !== 'resolved'; }).length;
  $('imptoday').textContent = D.today + ' L';

  var age = rd.age === null ? null : +rd.age, ok = !failed && age !== null && age < 15;
  $('online').className = 'chip live' + (ok ? '' : ' off');
  $('upd').textContent = ok ? 'Device online, updated ' + age + ' s ago' : (failed ? 'Cannot reach server' : 'Device offline');
  $('modechip').textContent = preview === 'live' ? 'Live data' : 'Preview';
}

function route() {
  var v = (location.hash || '#live').slice(1); if (!TITLES[v]) v = 'live';
  document.querySelectorAll('.view').forEach(function (e) { e.classList.toggle('on', e.id === 'v-' + v); });
  document.querySelectorAll('nav a').forEach(function (a) { a.classList.toggle('on', a.dataset.v === v); a.setAttribute('aria-current', a.dataset.v === v ? 'page' : 'false'); });
  $('title').textContent = TITLES[v];
}

document.querySelectorAll('.seg button').forEach(function (b) {
  b.onclick = function () {
    preview = b.dataset.m;
    document.querySelectorAll('.seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
    render();
  };
});
$('stbtn').onclick = function () {
  if (preview !== 'live') { preview = 'live'; document.querySelector('.seg button[data-m="live"]').click(); return; }
  var a = openAlert(); if (a) setStatus(a.id, 'resolved');   // ESP32 reopens the valve on its next report
};
$('allalerts').onclick = function (e) { var t = e.target; if (t.dataset && t.dataset.a) setStatus(+t.dataset.a, t.dataset.s); };
window.addEventListener('hashchange', route);
route(); refresh(); setInterval(refresh, 5000);
