<?php
// Privacy-friendly page view counter for viralgta6.com.
// - No cookies, no IP addresses stored.
// - A visitor is counted once per day via a hash of (daily random salt + IP + browser). The salt changes
//   every day and old salts are deleted, so visitors cannot be followed from one day to the next.
// - Only browsers that run JavaScript send this, and known bots are ignored.
// Data: ~/domains/viralgta6.com/stats/day-YYYY-MM-DD.json (outside the website folder).
header('Content-Type: text/plain'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300);
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|python|curl|wget|monitor|scan|facebookexternalhit|whatsapp|telegram|discord/i', $ua)) { http_response_code(204); exit; }
$in = json_decode(file_get_contents('php://input', false, null, 0, 2000), true);
if (!is_array($in)) { http_response_code(400); exit; }

// page: only our own pages, grouped
$p = (string)($in['p'] ?? '/');
if (preg_match('#^/v/#', $p)) $page = '/v/ (video pages)';
elseif (preg_match('#^/map/.+#', $p)) $page = '/map/ (pin pages)';
elseif (preg_match('#^/(|secrets|tips|tips/guide|map)/?$#', $p, $m)) $page = '/' . $m[1];
else { http_response_code(204); exit; }

// source: host of the referrer, without our own site
$ref = (string)($in['r'] ?? '');
$host = $ref ? strtolower(preg_replace('/^www\./', '', parse_url($ref, PHP_URL_HOST) ?? '')) : '';
if ($host === 'viralgta6.com') $host = '';
$source = $host === '' ? '(direct)' : (preg_match('/(^|\.)google\./', $host) ? 'Google' : (preg_match('/(^|\.)bing\./', $host) ? 'Bing' : (preg_match('/duckduckgo|brave|yahoo|ecosia|qwant/', $host) ? ucfirst(explode('.', $host)[preg_match('/^search\./', $host) ? 1 : 0]) : $host)));

$w = (int)($in['w'] ?? 0);
$device = $w && $w < 768 ? 'phone' : ($w && $w < 1100 ? 'tablet' : 'desktop');

$dir = __DIR__ . '/../stats';
if (!is_dir($dir)) @mkdir($dir, 0700, true);
$day = date('Y-m-d');
$saltFile = "$dir/salt-$day";
if (!is_file($saltFile)) { file_put_contents($saltFile, bin2hex(random_bytes(16))); foreach (glob("$dir/salt-*") as $s) if ($s !== $saltFile) @unlink($s); }
$ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0]);
$visitor = substr(hash('sha256', file_get_contents($saltFile) . '|' . $ip . '|' . $ua), 0, 16);

$fp = fopen("$dir/day-$day.json", 'c+');
if (!$fp) exit;
flock($fp, LOCK_EX);
$d = json_decode(stream_get_contents($fp) ?: '{}', true) ?: [];
$d['views'] = ($d['views'] ?? 0) + 1;
$new = !isset($d['v'][$visitor]);
if ($new && count($d['v'] ?? []) < 200000) $d['v'][$visitor] = 1;
$d['pages'][$page] = ($d['pages'][$page] ?? 0) + 1;
if ($new) { $d['src'][$source] = ($d['src'][$source] ?? 0) + 1; $d['dev'][$device] = ($d['dev'][$device] ?? 0) + 1; }
ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($d)); flock($fp, LOCK_UN); fclose($fp);
http_response_code(204);
