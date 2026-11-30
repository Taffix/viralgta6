<?php
// Private visitor dashboard: https://viralgta6.com/stats.php?k=<key>
// The key lives in ~/domains/viralgta6.com/stats/key.txt (outside the website folder).
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
$dir = __DIR__ . '/../stats';
$key = is_file("$dir/key.txt") ? trim(file_get_contents("$dir/key.txt")) : '';
if ($key === '' || !hash_equals($key, (string)($_GET['k'] ?? ''))) { http_response_code(404); echo 'Not found'; exit; }
$days = max(7, min(90, (int)($_GET['d'] ?? 30)));
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$rows = []; $tot = ['views' => 0, 'vis' => 0]; $pages = []; $src = []; $dev = [];
for ($i = $days - 1; $i >= 0; $i--) {
  $day = date('Y-m-d', strtotime("-$i day"));
  $d = is_file("$dir/day-$day.json") ? (json_decode(file_get_contents("$dir/day-$day.json"), true) ?: []) : [];
  $v = $d['vc'] ?? count($d['v'] ?? []); $views = $d['views'] ?? 0;
  $rows[] = ['day' => $day, 'vis' => $v, 'views' => $views, 'est' => $d['est'] ?? ''];
  $tot['views'] += $views; $tot['vis'] += $v;
  foreach ($d['pages'] ?? [] as $n => $c) $pages[$n] = ($pages[$n] ?? 0) + $c;
  foreach ($d['src'] ?? [] as $n => $c) $src[$n] = ($src[$n] ?? 0) + $c;
  foreach ($d['dev'] ?? [] as $n => $c) $dev[$n] = ($dev[$n] ?? 0) + $c;
}
arsort($pages); arsort($src); arsort($dev);
$today = end($rows); $max = max(1, ...array_column($rows, 'vis'));
$bar = function ($list, $limit = 10) { $m = max(1, ...array_values($list ?: [0])); $o = ''; foreach (array_slice($list, 0, $limit, true) as $n => $c) $o .= '<li><span>' . h($n) . '</span><b>' . $c . '</b><i style="width:' . round($c / $m * 100) . '%"></i></li>'; return $o ?: '<li class="none">No data yet</li>'; };
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>ViralGTA6 stats</title>
<style>
:root{--ink:#110626;--ink2:#1a0b36;--line:#3b1d6b;--pink:#ff3fa4;--teal:#2ff3e0;--yellow:#ffd65a;--muted:#c9b8e8;--dim:#8f7bb5}
*{box-sizing:border-box;margin:0;padding:0}body{background:var(--ink);color:#fff;font:15px/1.5 system-ui,sans-serif;padding:24px clamp(14px,4vw,40px) 50px}
h1{font-size:26px}h1 small{font-size:14px;color:var(--dim);font-weight:400;margin-left:8px}
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:18px 0}
.tile{background:var(--ink2);border:1px solid var(--line);border-radius:12px;padding:14px 16px}.tile b{display:block;font-size:30px;line-height:1.1}.tile span{color:var(--muted);font-size:13px}
.chart{background:var(--ink2);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:12px}
.bars{display:flex;align-items:flex-end;gap:3px;height:160px;margin-top:10px}.bars div{flex:1;background:linear-gradient(var(--pink),#7a1a8c);border-radius:3px 3px 0 0;min-height:2px;position:relative}
.bars div:hover::after{content:attr(data-t);position:absolute;bottom:100%;left:50%;transform:translateX(-50%);white-space:nowrap;background:#000;padding:2px 6px;border-radius:4px;font-size:12px}
.bars div.logs{background:linear-gradient(#2ff3e0,#1a6f86)}.bars div.awstats{background:repeating-linear-gradient(45deg,#8f7bb5 0 4px,#5b4a85 4px 8px)}
.legend{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;color:var(--dim);font-size:12.5px;margin-top:10px}.k{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:4px;vertical-align:-1px}.k.live{background:var(--pink)}.k.logs{background:var(--teal)}.k.awstats{background:#8f7bb5}
tr.est td{color:var(--muted)}tr.est small{color:var(--dim)}
.axis{display:flex;justify-content:space-between;color:var(--dim);font-size:12px;margin-top:4px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px}
.box{background:var(--ink2);border:1px solid var(--line);border-radius:12px;padding:16px}.box h2{font-size:15px;text-transform:uppercase;letter-spacing:.8px;color:var(--teal);margin-bottom:8px}
ul{list-style:none;display:grid;gap:6px}li{position:relative;display:flex;justify-content:space-between;gap:10px;padding:5px 8px;border-radius:6px;overflow:hidden}li i{position:absolute;left:0;top:0;bottom:0;background:rgba(255,63,164,.18);z-index:0}li span,li b{position:relative;z-index:1}li.none{color:var(--dim)}
table{width:100%;border-collapse:collapse;font-size:14px}td,th{padding:5px 8px;border-bottom:1px solid var(--line);text-align:right}td:first-child,th:first-child{text-align:left}th{color:var(--dim);font-weight:500}
.range a{color:var(--muted);margin-right:10px}.note{color:var(--dim);font-size:13px;margin-top:16px}
</style></head><body>
<h1>ViralGTA6 visitors <small>last <?= $days ?> days</small></h1>
<p class="range"><a href="?k=<?= h($key) ?>&d=7">7 days</a><a href="?k=<?= h($key) ?>&d=30">30 days</a><a href="?k=<?= h($key) ?>&d=90">90 days</a></p>
<div class="tiles">
  <div class="tile"><b><?= $today['vis'] ?></b><span>visitors today</span></div>
  <div class="tile"><b><?= $today['views'] ?></b><span>page views today</span></div>
  <div class="tile"><b><?= $tot['vis'] ?></b><span>visitors (sum of daily, <?= $days ?>d)</span></div>
  <div class="tile"><b><?= $tot['views'] ?></b><span>page views (<?= $days ?>d)</span></div>
</div>
<div class="chart"><b>Visitors per day</b>
  <div class="bars"><?php foreach ($rows as $r) echo '<div class="' . h($r['est']) . '" style="height:' . max(1, round($r['vis'] / $max * 100)) . '%" data-t="' . h($r['day']) . ': ' . $r['vis'] . ' visitors, ' . $r['views'] . ' views' . ($r['est'] ? ' (estimate)' : '') . '"></div>'; ?></div>
  <p class="legend"><span class="k live"></span>measured by the counter <span class="k logs"></span>estimate from server logs <span class="k awstats"></span>rough estimate (AWStats totals)</p>
  <div class="axis"><span><?= h($rows[0]['day']) ?></span><span><?= h($today['day']) ?></span></div>
</div>
<div class="grid">
  <div class="box"><h2>Pages</h2><ul><?= $bar($pages) ?></ul></div>
  <div class="box"><h2>Where they came from</h2><ul><?= $bar($src) ?></ul></div>
  <div class="box"><h2>Device</h2><ul><?= $bar($dev) ?></ul></div>
  <div class="box"><h2>Per day</h2><table><tr><th>Day</th><th>Visitors</th><th>Views</th></tr><?php foreach (array_reverse($rows) as $r) if ($r['views']) echo '<tr' . ($r['est'] ? ' class="est"' : '') . '><td>' . h($r['day']) . ($r['est'] ? ' <small>est.</small>' : '') . '</td><td>' . $r['vis'] . '</td><td>' . $r['views'] . '</td></tr>'; ?></table></div>
</div>
<p class="note">Days before 30 Nov 2026 are estimates: 23-29 Nov from the server logs (your own connection, bots and hack attempts removed), 13-22 Nov from AWStats day totals corrected with the ratio measured on 23-29 Nov (these early days still include some of our own building and testing). Pages, sources and devices only exist from 23 Nov.<br>No cookies and no IP addresses are stored. A visitor is counted once per day (daily changing code), so "visitors over <?= $days ?> days" is the sum of daily visitors. Bots that don't run JavaScript are not counted. Your own devices: open viralgta6.com/?nostats once on each device to exclude it.</p>
</body></html>
