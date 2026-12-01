<?php
// Ежедневная проверка узлов (scripts/nodecheck/daily.sh), шаг 3: результаты → PNG-табличка → бот → «Группа техсапа».
// Запуск: из /var/www/vpn-hub под www-data. Аргументы: рабочая папка [, путь.png — только сохранить картинку, не отправлять].
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

$dir = rtrim($argv[1] ?? '', '/');
$savePng = (string) ($argv[2] ?? '');

$rows = ['main' => [], 'hidden' => []];
foreach (file("$dir/results.tsv", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    [$name, $title, $hp, $tcp, $loss, $ip, $mbit, $ytc, $ytt] = array_pad(explode("\t", $line), 9, '');
    $title = trim(preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $title));
    $ok = $ip !== '';
    $slow = $ok && ((is_numeric($mbit) && (int) $mbit < 10) || $ytc !== '200' || (float) $ytt > 3);
    $rows[str_starts_with($name, 'HIDDEN-') ? 'hidden' : 'main'][] = [
        'title' => $title !== '' ? $title : $name,
        'host' => explode(':', $hp)[0],
        'ok' => $ok,
        'slow' => $slow,
        'ip' => $ip,
        'speed' => is_numeric($mbit) ? $mbit.' Мбит/с' : '—',
        'yt' => ! $ok ? '—' : ($ytc === '200' ? str_replace('.', ',', sprintf('%.1f', (float) $ytt)).' с' : 'ошибка '.$ytc),
    ];
}
[$svc, $disk, $mem, $site] = array_pad(explode("\t", trim((string) @file_get_contents("$dir/hub.tsv"))), 4, '?');

// ---------- рисуем ----------
$font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
$bold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
$W = 1200; $pad = 40; $rowH = 58; $headH = 50; $secH = 70;
$H = 150 + $headH + count($rows['main']) * $rowH
    + ($rows['hidden'] ? $secH + $headH + count($rows['hidden']) * $rowH : 0) + 110;

$im = imagecreatetruecolor($W, $H);
$hex = fn (string $h) => imagecolorallocate($im, hexdec(substr($h, 1, 2)), hexdec(substr($h, 3, 2)), hexdec(substr($h, 5, 2)));
$c = [
    'bg' => $hex('#ffffff'), 'ink' => $hex('#111827'), 'muted' => $hex('#6b7280'), 'line' => $hex('#e5e7eb'),
    'head' => $hex('#f3f4f6'), 'green' => $hex('#16a34a'), 'red' => $hex('#dc2626'), 'amber' => $hex('#d97706'),
    'redbg' => $hex('#fef2f2'), 'amberbg' => $hex('#fffbeb'),
];
imagefilledrectangle($im, 0, 0, $W, $H, $c['bg']);
$text = function (int $x, int $y, string $s, float $size = 17, string $col = 'ink', bool $b = false) use ($im, $c, $font, $bold) {
    imagettftext($im, $size, 0, $x, $y, $c[$col], $b ? $bold : $font, $s);
};

$alive = count(array_filter($rows['main'], fn ($r) => $r['ok']));
$total = count($rows['main']);
$text($pad, 66, 'Узлы подписки', 28, 'ink', true);
$text($pad, 108, now('Asia/Omsk')->format('d.m.Y H:i').' (Омск) · проверка из РФ', 16, 'muted');
$sum = "Работают $alive из $total";
$box = imagettfbbox(20, 0, $bold, $sum);
$text($W - $pad - ($box[2] - $box[0]), 66, $sum, 20, $alive === $total ? 'green' : 'red', true);

$cols = [$pad + 44, 470, 830, 1030]; // Узел | IP | Скорость | YouTube
$y = 140;
$table = function (array $list) use (&$y, $im, $c, $W, $pad, $rowH, $headH, $cols, $text) {
    imagefilledrectangle($im, $pad, $y, $W - $pad, $y + $headH, $c['head']);
    foreach (['Узел', 'IP', 'Скорость', 'YouTube'] as $i => $h) {
        $text($cols[$i], $y + 33, $h, 15, 'muted', true);
    }
    $y += $headH;
    foreach ($list as $r) {
        $bgc = ! $r['ok'] ? 'redbg' : ($r['slow'] ? 'amberbg' : 'bg');
        imagefilledrectangle($im, $pad, $y, $W - $pad, $y + $rowH, $c[$bgc]);
        imageline($im, $pad, $y + $rowH, $W - $pad, $y + $rowH, $c['line']);
        $dot = ! $r['ok'] ? 'red' : ($r['slow'] ? 'amber' : 'green');
        imagefilledellipse($im, $pad + 20, $y + $rowH / 2, 16, 16, $c[$dot]);
        $mid = $y + 37;
        $text($cols[0], $mid, $r['title'], 17, 'ink', true);
        if ($r['ok']) {
            $text($cols[1], $mid, $r['ip'], 17);
        } else {
            $text($cols[1], $mid, 'нет ответа', 17, 'red', true);
            $text($cols[1] + 140, $mid, $r['host'], 13, 'muted');
        }
        $text($cols[2], $mid, $r['speed'], 17, $r['ok'] && $r['slow'] && (int) $r['speed'] < 10 ? 'amber' : 'ink');
        $text($cols[3], $mid, $r['yt'], 17);
        $y += $rowH;
    }
};

$table($rows['main']);
if ($rows['hidden']) {
    $y += 24;
    $text($pad, $y + 30, 'Скрытые узлы (не в подписке)', 19, 'ink', true);
    $y += $secH - 24;
    $table($rows['hidden']);
}

$svcOk = trim($svc) === 'active active active';
$freeGb = is_numeric($mem) ? str_replace('.', ',', sprintf('%.1f', $mem / 1024)).' ГБ' : '?';
$y += 50;
$text($pad, $y, 'Хаб:', 16, 'ink', true);
$text($pad + 56, $y, "сайт $site · ".($svcOk ? 'Xray, nginx, PHP работают' : "сервисы: $svc")." · диск $disk · свободно $freeGb", 16,
    ($site === '200' && $svcOk) ? 'muted' : 'red');

ob_start();
imagepng($im);
$png = ob_get_clean();
imagedestroy($im);

if ($savePng !== '') {
    file_put_contents($savePng, $png);
    echo "saved $savePng\n";
    exit(0);
}

$base = rtrim((string) config('telegram.bot_notify_base_url'), '/');
$secret = (string) config('telegram.bot_incoming_secret');
try {
    $r = Http::timeout(60)->withToken($secret)->post("$base/internal/group/photo", [
        'photo_base64' => base64_encode($png),
        'filename' => 'uzly-'.now('Asia/Omsk')->format('Y-m-d').'.png',
    ]);
    echo 'bot: '.$r->status().' '.$r->body()."\n";
    if (! $r->successful()) {
        Log::warning('nodecheck daily: бот не принял отчёт', ['status' => $r->status(), 'body' => $r->body()]);
    }
} catch (Throwable $e) {
    echo 'bot error: '.$e->getMessage()."\n";
    Log::warning('nodecheck daily: не удалось отправить отчёт', ['error' => $e->getMessage()]);
}
