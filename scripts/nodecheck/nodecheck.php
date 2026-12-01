<?php
// Ежедневная проверка узлов (scripts/nodecheck/daily.sh), шаг 1: собрать тестовый конфиг Xray.
// Каждый узел подписки «Авто» (wifi, lte, extra) + скрытые (_HIDDEN в .env) получает свой socks-порт 21900+N.
// Запуск: из /var/www/vpn-hub под www-data, аргумент — рабочая папка. Только чтение: подписку и .env не меняет.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = rtrim($argv[1] ?? '/tmp', '/');

$c = config('xui.sub_auto');
$uris = [];
foreach (['wifi', 'lte', 'extra'] as $k) {
    foreach ((array) ($c[$k] ?? []) as $i => $u) {
        $uris[] = [$k.($i + 1), $u];
    }
}
foreach (file('.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^SUB_AUTO_(WIFI|LTE|EXTRA)_(\d+)_HIDDEN=(.*)$/', $line, $m)) {
        $uris[] = ['HIDDEN-'.strtolower($m[1]).$m[2], trim($m[3], "'\" ")];
    }
}

$in = []; $out = []; $rules = []; $names = '';
foreach ($uris as $n => [$name, $u]) {
    $title = trim(rawurldecode(explode('#', $u, 2)[1] ?? ''));
    $ob = App\Services\Subscription\AutoSubscriptionFeedRenderer::convertUri($u, "o$n");
    if (! $ob) {
        // узел есть в подписке, но ссылку не разобрать — попадёт в отчёт как нерабочий
        $names .= "0\t$name\t-\t$title\n";
        continue;
    }
    $port = 21900 + $n;
    $v = $ob['settings']['vnext'][0] ?? ($ob['settings']['servers'][0] ?? ['address' => '?', 'port' => 0]);
    $in[] = ['listen' => '127.0.0.1', 'port' => $port, 'protocol' => 'socks', 'settings' => ['udp' => false], 'tag' => "i$n"];
    $out[] = $ob;
    $rules[] = ['type' => 'field', 'inboundTag' => ["i$n"], 'outboundTag' => "o$n"];
    // порт \t имя в env \t адрес:порт узла \t название кнопки
    $names .= "$port\t$name\t".$v['address'].':'.$v['port']."\t$title\n";
}
file_put_contents("$dir/xray.json", json_encode(['log' => ['loglevel' => 'warning'], 'inbounds' => $in, 'outbounds' => $out, 'routing' => ['rules' => $rules]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
file_put_contents("$dir/names.tsv", $names);
