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

// Подпись сервера: «Оператор (страна)» — по выходному IP (у анти-глушилок это exit-сервер за CDN).
// Оператор — по номеру AS (понятные имена ниже, иначе название из геобазы), страна — по геобазе ipinfo,
// то есть так, как сервер видят сайты.
$operators = [
    203380 => 'AlphaVPS', 215439 => 'Play2Go', 63473 => 'HostHatch', 57043 => 'Hostkey',
    200350 => 'Яндекс Облако', 214822 => 'RuVDS', 24940 => 'Hetzner', 16276 => 'OVH', 14061 => 'DigitalOcean',
    20473 => 'Vultr', 51167 => 'Contabo', 9009 => 'M247', 62240 => 'Clouvider', 60068 => 'Datacamp',
];
$countries = [
    'BG' => 'Болгария', 'FI' => 'Финляндия', 'SE' => 'Швеция', 'NL' => 'Нидерланды', 'US' => 'США',
    'DE' => 'Германия', 'RU' => 'Россия', 'MD' => 'Молдова', 'KZ' => 'Казахстан', 'IT' => 'Италия',
    'FR' => 'Франция', 'GB' => 'Великобритания', 'PL' => 'Польша', 'LV' => 'Латвия', 'LT' => 'Литва',
    'EE' => 'Эстония', 'TR' => 'Турция', 'AE' => 'ОАЭ', 'CH' => 'Швейцария', 'AT' => 'Австрия',
    'CZ' => 'Чехия', 'RO' => 'Румыния', 'RS' => 'Сербия', 'AM' => 'Армения', 'GE' => 'Грузия',
    'ES' => 'Испания', 'HK' => 'Гонконг', 'SG' => 'Сингапур', 'JP' => 'Япония', 'CA' => 'Канада',
    'NO' => 'Норвегия', 'DK' => 'Дания', 'IE' => 'Ирландия', 'BE' => 'Бельгия', 'PT' => 'Португалия',
];
$label = function (string $ip, string $host) use ($operators, $countries): string {
    static $cache = [];
    $addr = $ip !== '' ? $ip : (filter_var($host, FILTER_VALIDATE_IP) ? $host : (string) gethostbyname($host));
    if (! filter_var($addr, FILTER_VALIDATE_IP)) {
        return $host;
    }
    if (! isset($cache[$addr])) {
        try {
            $cache[$addr] = (array) Http::timeout(8)->get("https://ipinfo.io/$addr/json")->json();
        } catch (Throwable) {
            $cache[$addr] = [];
        }
    }
    $info = $cache[$addr];
    $org = (string) ($info['org'] ?? '');
    $asn = preg_match('/^AS(\d+)\s*(.*)$/', $org, $m) ? (int) $m[1] : 0;
    $op = $operators[$asn] ?? trim(preg_replace('/[,.]?\s*(Ltd|LLC|Limited|Inc|GmbH|B\.V|S\.?R\.?L|LTD|LIMITED|INC)\.?$/i', '', $m[2] ?? $org));
    $cc = strtoupper((string) ($info['country'] ?? ''));
    $country = $countries[$cc] ?? $cc;

    return $op !== '' ? ($country !== '' ? "$op ($country)" : $op) : $addr;
};

$rows = ['main' => [], 'hidden' => []];
// Трафик сервера (счётчик сетевой карты, сервер сам присылает раз в минуту) — на момент НАЧАЛА проверки,
// чтобы наш же тест скорости не попал в «сейчас качают». Сервер ищем по адресу из ссылки, у анти-глушилок — по выходному IP.
$startTs = (int) trim((string) @file_get_contents("$dir/start.txt"));
$at = $startTs > 0 ? Carbon\Carbon::createFromTimestamp($startTs) : now();
$num = fn (float $v, int $dec) => str_replace('.', ',', sprintf("%.{$dec}f", $v));
$traffic = function (string $host, string $exitIp) use ($at, $num): array {
    $srv = filter_var($host, FILTER_VALIDATE_IP) ? $host : $exitIp;
    if ($srv === '') {
        return ['—', '—'];
    }
    $now = App\Services\Nodes\NodeTrafficStats::nowMbit($srv, $at);
    $day = App\Services\Nodes\NodeTrafficStats::dayGb($srv, $at);

    return [
        $now === null ? '—' : ($now >= 10 ? $num($now, 0) : $num($now, 1)).' Мбит/с',
        $day === null ? '—' : ($day >= 100 ? $num($day, 0) : $num($day, 1)).' ГБ',
        // клиенты реально качают через сервер (счётчик с самого сервера): сейчас ≥ 1 Мбит/с или за сутки ≥ 1 ГБ
        ($now !== null && $now >= 1) || ($day !== null && $day >= 1),
    ];
};

foreach (file("$dir/results.tsv", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    [$name, $title, $hp, $tcp, $loss, $ip, $mbit, $ytc, $ytt] = array_pad(explode("\t", $line), 9, '');
    [$trNow, $trDay, $busy] = $traffic(explode(':', $hp)[0], $ip);
    // Хаб (дата-центр РФ) до сервера не достал, но клиенты через него качают → сервер работает,
    // просто закрыт для проверки из дата-центров РФ (так с 217.217.x с 12.2026). Красным не красим.
    $viaClients = $ip === '' && $busy;
    $ok = $ip !== '' || $viaClients;
    $slow = $ip !== '' && ((is_numeric($mbit) && (int) $mbit < 10) || $ytc !== '200' || (float) $ytt > 3);
    $rows[str_starts_with($name, 'HIDDEN-') ? 'hidden' : 'main'][] = [
        'title' => $label($ip, explode(':', $hp)[0]),
        'cdn' => str_starts_with($name, 'lte'),
        'host' => explode(':', $hp)[0],
        'ok' => $ok,
        'clients' => $viaClients,
        'slow' => $slow,
        'ip' => $ip,
        'speed' => is_numeric($mbit) ? $mbit.' Мбит/с' : '—',
        'yt' => $ip === '' ? '—' : ($ytc === '200' ? str_replace('.', ',', sprintf('%.1f', (float) $ytt)).' с' : 'ошибка '.$ytc),
        'now' => $trNow,
        'day' => $trDay,
    ];
}
[$svc, $disk, $mem, $site] = array_pad(explode("\t", trim((string) @file_get_contents("$dir/hub.tsv"))), 4, '?');

// ---------- рисуем ----------
$font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
$bold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
$W = 1520; $pad = 40; $rowH = 58; $headH = 50; $secH = 70;
$H = 150 + $headH + count($rows['main']) * $rowH
    + ($rows['hidden'] ? $secH + $headH + count($rows['hidden']) * $rowH : 0) + 80;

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
$text($pad, 66, 'Серверы в подписке', 28, 'ink', true);
$text($pad, 108, now('Asia/Omsk')->format('d.m.Y H:i').' (Омск) · проверка из РФ', 16, 'muted');
$sum = "Работают $alive из $total";
$box = imagettfbbox(20, 0, $bold, $sum);
$text($W - $pad - ($box[2] - $box[0]), 66, $sum, 20, $alive === $total ? 'green' : 'red', true);

$cols = [$pad + 44, 520, 840, 1000, 1165, 1355]; // Узел | IP | Скорость | YouTube | Сейчас качают | За сутки
$y = 140;
$table = function (array $list) use (&$y, $im, $c, $W, $pad, $rowH, $headH, $cols, $text) {
    imagefilledrectangle($im, $pad, $y, $W - $pad, $y + $headH, $c['head']);
    foreach (['Сервер', 'IP', 'Скорость', 'YouTube', 'Сейчас качают', 'За сутки'] as $i => $h) {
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
        if ($r['cdn']) {
            $bb = imagettfbbox(17, 0, '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', $r['title']);
            $text($cols[0] + ($bb[2] - $bb[0]) + 10, $mid, 'через CDN', 13, 'muted');
        }
        if ($r['clients']) {
            $text($cols[1], $mid, $r['host'], 17);
            $text($cols[2], $mid, 'из ДЦ РФ закрыт, клиенты качают', 13, 'muted');
        } elseif ($r['ok']) {
            $text($cols[1], $mid, $r['ip'], 17);
        } else {
            $text($cols[1], $mid, 'нет ответа', 17, 'red', true);
            $text($cols[1] + 140, $mid, $r['host'], 13, 'muted');
        }
        if (! $r['clients']) {
            $text($cols[2], $mid, $r['speed'], 17, $r['ok'] && $r['slow'] && (int) $r['speed'] < 10 ? 'amber' : 'ink');
            $text($cols[3], $mid, $r['yt'], 17);
        }
        $text($cols[4], $mid, $r['now'], 17);
        $text($cols[5], $mid, $r['day'], 17);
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
$text($pad + 64, $y, "сайт $site · ".($svcOk ? 'Xray, nginx, PHP работают' : "сервисы: $svc")." · диск $disk · свободно $freeGb", 16,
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
