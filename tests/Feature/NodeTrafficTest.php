<?php

namespace Tests\Feature;

use App\Services\Nodes\NodeTrafficStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Счётчики трафика серверов (04.12.2026): приём с серверов и расчёт «сейчас качают» / «за сутки». */
class NodeTrafficTest extends TestCase
{
    use RefreshDatabase;

    private function sample(string $ip, int $tx, Carbon $at): void
    {
        DB::table('node_traffic_samples')->insert(['ip' => $ip, 'rx' => 0, 'tx' => $tx, 'sampled_at' => $at]);
    }

    public function test_store_requires_token_and_saves_sample(): void
    {
        config(['xui.node_traffic_token' => 'secret-token']);
        $body = ['ip' => '217.217.227.213', 'rx' => 100, 'tx' => 200];

        $this->postJson('/api/internal/node-traffic', $body)->assertStatus(401);
        $this->postJson('/api/internal/node-traffic', $body, ['Authorization' => 'Bearer wrong'])->assertStatus(401);
        $this->postJson('/api/internal/node-traffic', $body, ['Authorization' => 'Bearer secret-token'])->assertOk();
        $this->postJson('/api/internal/node-traffic', ['ip' => 'nope', 'rx' => 1, 'tx' => 1], ['Authorization' => 'Bearer secret-token'])->assertStatus(422);

        $this->assertSame(1, DB::table('node_traffic_samples')->where('ip', '217.217.227.213')->where('tx', 200)->count());
    }

    public function test_empty_token_rejects_everything(): void
    {
        config(['xui.node_traffic_token' => '']);
        $this->postJson('/api/internal/node-traffic', ['ip' => '1.2.3.4', 'rx' => 1, 'tx' => 1], ['Authorization' => 'Bearer '])->assertStatus(401);
    }

    public function test_now_speed_uses_last_minute_before_check_start(): void
    {
        $t0 = Carbon::parse('2026-12-04 03:00:00');
        $this->sample('1.1.1.1', 1_000_000_000, $t0->copy()->subSeconds(120));
        $this->sample('1.1.1.1', 1_075_000_000, $t0->copy()->subSeconds(60)); // 75 МБ за минуту = 10 Мбит/с
        $this->sample('1.1.1.1', 9_000_000_000, $t0->copy()->addSeconds(60)); // после старта (наш тест) — не берём

        $this->assertEqualsWithDelta(10.0, NodeTrafficStats::nowMbit('1.1.1.1', $t0), 0.001);
        $this->assertNull(NodeTrafficStats::nowMbit('9.9.9.9', $t0));
    }

    public function test_stale_samples_give_no_now_value(): void
    {
        $t0 = Carbon::parse('2026-12-04 03:00:00');
        $this->sample('1.1.1.1', 0, $t0->copy()->subMinutes(20));
        $this->sample('1.1.1.1', 100, $t0->copy()->subMinutes(19));

        $this->assertNull(NodeTrafficStats::nowMbit('1.1.1.1', $t0));
    }

    public function test_day_sum_survives_counter_reset(): void
    {
        $t0 = Carbon::parse('2026-12-04 03:00:00');
        $this->sample('1.1.1.1', 999_000_000_000, $t0->copy()->subHours(30)); // старше суток — не считается
        $this->sample('1.1.1.1', 10_000_000_000, $t0->copy()->subHours(20));
        $this->sample('1.1.1.1', 30_000_000_000, $t0->copy()->subHours(10)); // +20 ГБ
        $this->sample('1.1.1.1', 5_000_000_000, $t0->copy()->subHours(5));   // перезагрузка: +5 ГБ
        $this->sample('1.1.1.1', 8_000_000_000, $t0->copy()->subHour());     // +3 ГБ

        $this->assertEqualsWithDelta(28.0, NodeTrafficStats::dayGb('1.1.1.1', $t0), 0.001);
    }
}
