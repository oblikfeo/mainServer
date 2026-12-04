<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Nodes\NodeTrafficStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Серверы подписки раз в минуту присылают счётчики сетевой карты
 * (скрипт /usr/local/bin/nadezhda-traffic.sh на каждом сервере, cron).
 * Сами шлют на хаб, потому что хаб до части узлов не достаёт (блок из дата-центров РФ).
 */
class NodeTrafficController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $token = (string) config('xui.node_traffic_token');
        if ($token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['ok' => false], 401);
        }

        $data = $request->validate([
            'ip' => ['required', 'ip'],
            'rx' => ['required', 'integer', 'min:0'],
            'tx' => ['required', 'integer', 'min:0'],
        ]);

        DB::table('node_traffic_samples')->insert([
            'ip' => $data['ip'],
            'rx' => (int) $data['rx'],
            'tx' => (int) $data['tx'],
            'sampled_at' => now(),
        ]);

        if (random_int(1, 200) === 1) {
            DB::table('node_traffic_samples')->where('sampled_at', '<', now()->subDays(NodeTrafficStats::KEEP_DAYS))->delete();
        }

        return response()->json(['ok' => true]);
    }
}
