<?php

namespace Tests\Feature;

use App\Services\Subscription\AutoSubscriptionFeedRenderer;
use Tests\TestCase;

/** «🇷🇺 Интернет РФ» (03.12.2026): весь трафик в российский узел, без списка «напрямую»; остальные кнопки — как были. */
class SubscriptionRuExitTest extends TestCase
{
    private const NODE = 'vless://11111111-1111-1111-1111-111111111111@1.2.3.4:443?encryption=none&flow=xtls-rprx-vision&security=reality&sni=www.apple.com&fp=chrome&pbk=AAAA&sid=ab&type=tcp';

    private const RU = 'vless://22222222-2222-2222-2222-222222222222@195.133.198.100:8443?encryption=none&flow=xtls-rprx-vision&security=reality&sni=www.yandex.ru&fp=chrome&pbk=BBBB&sid=cd&type=tcp#%F0%9F%87%B7%F0%9F%87%BA%20%D0%98%D0%BD%D1%82%D0%B5%D1%80%D0%BD%D0%B5%D1%82%20%D0%A0%D0%A4';

    public function test_ru_exit_has_no_direct_rule_and_gpt_keeps_it(): void
    {
        config([
            'xui.sub_auto.wifi' => [self::NODE.'#wifi'],
            'xui.sub_auto.lte' => [],
            'xui.sub_auto.extra' => [self::NODE.'#Gpt', self::RU],
            'xui.sub_auto.full_tunnel_hosts' => ['195.133.198.100'],
        ]);

        [$gpt, $ru] = app(AutoSubscriptionFeedRenderer::class)->buildExtraConfigs();

        $this->assertSame('Gpt', $gpt['remarks']);
        $this->assertContains('direct', array_column($gpt['routing']['rules'], 'outboundTag'));

        $this->assertSame('🇷🇺 Интернет РФ', $ru['remarks']);
        $tags = array_column($ru['routing']['rules'], 'outboundTag');
        $this->assertNotContains('direct', $tags);
        $this->assertSame(['block', 'proxy'], $tags);
        $this->assertSame('195.133.198.100', $ru['outbounds'][0]['settings']['vnext'][0]['address']);
    }
}
