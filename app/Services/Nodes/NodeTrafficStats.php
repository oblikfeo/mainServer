<?php

namespace App\Services\Nodes;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Трафик сервера по отсчётам из node_traffic_samples (счётчик tx сетевой карты, раз в минуту).
 * tx — всё, что сервер отправил: клиентам скачанное + в интернет загруженное клиентами.
 * Это точные байты, а не оценка числа людей.
 */
class NodeTrafficStats
{
    /** Отсчёт старше этого — сервер перестал присылать счётчик, «сейчас» не показываем. */
    public const STALE_SECONDS = 300;

    public const KEEP_DAYS = 3;

    /** Средняя скорость отдачи за последнюю минуту перед моментом $at, Мбит/с; null — нет свежих данных. */
    public static function nowMbit(string $ip, CarbonInterface $at): ?float
    {
        $two = DB::table('node_traffic_samples')
            ->where('ip', $ip)->where('sampled_at', '<=', $at)
            ->orderByDesc('sampled_at')->limit(2)->get(['tx', 'sampled_at']);
        if ($two->count() < 2) {
            return null;
        }
        [$b, $a] = [$two[0], $two[1]];
        $tb = strtotime((string) $b->sampled_at);
        $ta = strtotime((string) $a->sampled_at);
        if ($at->getTimestamp() - $tb > self::STALE_SECONDS || $tb <= $ta || $tb - $ta > self::STALE_SECONDS) {
            return null;
        }
        $bytes = (int) $b->tx >= (int) $a->tx ? (int) $b->tx - (int) $a->tx : (int) $b->tx; // счётчик сбросился (перезагрузка)

        return $bytes * 8 / ($tb - $ta) / 1_000_000;
    }

    /** Отдано за 24 часа до $at, ГБ (по 10⁹ байт); null — за сутки меньше двух отсчётов. */
    public static function dayGb(string $ip, CarbonInterface $at): ?float
    {
        $rows = DB::table('node_traffic_samples')
            ->where('ip', $ip)->whereBetween('sampled_at', [$at->copy()->subDay(), $at])
            ->orderBy('sampled_at')->pluck('tx');
        if ($rows->count() < 2) {
            return null;
        }
        $sum = 0;
        $prev = null;
        foreach ($rows as $tx) {
            $tx = (int) $tx;
            if ($prev !== null) {
                $sum += $tx >= $prev ? $tx - $prev : $tx;
            }
            $prev = $tx;
        }

        return $sum / 1_000_000_000;
    }
}
