<?php
// Public total for the visitor counter in the header: sum of all daily counts from the stats folder.
// Only totals leave this file, nothing per visitor. Cached for 2 minutes.
header('Content-Type: application/json'); header('Cache-Control: public, max-age=60');
$dir = __DIR__ . '/../stats';
$cache = "$dir/total-cache.json";
if (is_file($cache) && time() - filemtime($cache) < 120) { readfile($cache); exit; }
$vis = 0; $views = 0;
foreach (glob("$dir/day-*.json") ?: [] as $f) {
  $d = json_decode(file_get_contents($f), true) ?: [];
  $vis += $d['vc'] ?? count($d['v'] ?? []);
  $views += $d['views'] ?? 0;
}
$out = json_encode(['visitors' => $vis, 'views' => $views]);
@file_put_contents($cache, $out);
echo $out;
