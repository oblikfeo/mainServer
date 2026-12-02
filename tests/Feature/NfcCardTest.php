<?php

namespace Tests\Feature;

use App\Models\NfcCard;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\Account\AccountSubscription;
use App\Services\Telegram\TelegramBotRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** NFC-карты администраторов (02.12.2026): карта → пустой аккаунт с пробным доступом, статистика в админке. */
class NfcCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['xui.bundle_order' => [], 'admin.username' => 'boss', 'admin.password' => 'boss-pass']);
    }

    private function card(string $holder = 'Максим'): NfcCard
    {
        return NfcCard::query()->where('holder', $holder)->firstOrFail();
    }

    public function test_five_cards_1_day_1_device_in_user_order(): void
    {
        $this->assertSame(['Артем', 'Илья', 'Максим', 'Партнер', 'Reset'], NfcCard::query()->orderBy('position')->pluck('holder')->all());
        $this->assertSame('XLAhAe0NSKB9UuFhE0gqI41f', $this->card('Илья')->token);
        foreach (NfcCard::all() as $c) {
            $this->assertSame(1, $c->trial_days);
            $this->assertSame(1, $c->trial_devices);
            $this->assertTrue($c->is_active);
            $this->assertStringContainsString('/nfc/'.$c->token, $c->url());
        }
    }

    public function test_page_shows_loader_and_does_not_create_account(): void
    {
        $card = $this->card();
        $this->get('/nfc/'.$card->token)->assertOk()->assertSee('Магия вершится')->assertSee('Добавить в Happ');
        $this->assertSame(0, User::query()->count());
        $this->get('/nfc/wrongtoken123')->assertNotFound();
    }

    public function test_claim_creates_empty_account_with_trial_from_card_settings(): void
    {
        $card = $this->card();

        $r = $this->postJson('/nfc/'.$card->token.'/claim')->assertOk()
            ->assertJsonPath('ok', true)->assertJsonPath('days', 1)->assertJsonPath('devices', 1);

        $user = User::query()->sole();
        $this->assertSame($card->id, (int) $user->nfc_card_id);
        $this->assertNull($user->telegram_id);
        $this->assertTrue(TelegramBotRegistrationService::isPlaceholderTelegramEmail($user->email));
        $this->assertSame('', $user->profileEmailValue());

        $sub = AccountSubscription::forUser($user);
        $this->assertNotNull($sub);
        $this->assertTrue((bool) $sub->is_trial);
        $this->assertSame(1, $sub->deviceLimit());
        $hours = now()->diffInHours($sub->expiresAt());
        $this->assertTrue($hours > 23 && $hours <= 24, "срок $hours ч");

        $this->assertSame($sub->shareableSubUrl(), $r->json('subscription_url'));
        $this->assertSame('happ://add/'.$sub->shareableSubUrl(), $r->json('happ_url'));
        $this->assertStringContainsString('/auth/via-token/'.$sub->token, $r->json('cabinet_url'));
        $this->assertSame($sub->expiresAt()->getTimestampMs(), $r->json('expires_at_ms'));
    }

    public function test_each_tap_is_new_account_and_settings_apply(): void
    {
        $card = $this->card('Илья');
        $card->forceFill(['trial_days' => 5, 'trial_devices' => 3])->save();

        $this->postJson('/nfc/'.$card->token.'/claim')->assertOk()->assertJsonPath('days', 5)->assertJsonPath('devices', 3);
        $this->postJson('/nfc/'.$card->token.'/claim')->assertOk();

        $this->assertSame(2, User::query()->where('nfc_card_id', $card->id)->count());
        $sub = AccountSubscription::forUser(User::query()->first());
        $this->assertSame(3, $sub->deviceLimit());
        $this->assertTrue(now()->diffInHours($sub->expiresAt()) > 119);
    }

    public function test_disabled_card_gives_nothing(): void
    {
        $card = $this->card('Артем');
        $card->forceFill(['is_active' => false])->save();

        $this->get('/nfc/'.$card->token)->assertOk()->assertSee('Карта не активна');
        $this->postJson('/nfc/'.$card->token.'/claim')->assertStatus(410);
        $this->assertSame(0, User::query()->count());
    }

    public function test_admin_page_stats_and_update(): void
    {
        $card = $this->card();
        $this->postJson('/nfc/'.$card->token.'/claim')->assertOk();
        $this->postJson('/nfc/'.$card->token.'/claim')->assertOk();
        $payer = User::query()->orderBy('id')->first();
        PaymentOrder::query()->create([
            'order_id' => 'nfc-test-1', 'user_id' => $payer->id, 'email' => $payer->email, 'purpose' => 'account',
            'provider' => 'wata', 'status' => 'paid', 'amount_rub' => 990, 'currency' => 'RUB', 'tariff_plan' => 'account', 'tariff_period' => '1m',
            'days' => 30, 'devices' => 0, 'device_months' => 0, 'quota_gb' => 0,
            'paid_at' => now(),
        ]);

        $this->get(route('admin.nfc'))->assertRedirect();

        $page = $this->withSession(['admin_auth' => true])->get(route('admin.nfc'))->assertOk();
        $page->assertSee('Максим')->assertSeeInOrder(['Артем', 'Илья', 'Максим', 'Партнер', 'Reset'])->assertSee('990 ₽')->assertSee('50%')->assertSee($card->url());

        $this->withSession(['admin_auth' => true])->post(route('admin.nfc.update', $card), [
            'trial_days' => 7, 'trial_devices' => 4, 'is_active' => '0',
        ])->assertRedirect(route('admin.nfc'));
        $card->refresh();
        $this->assertSame([7, 4, false], [$card->trial_days, $card->trial_devices, $card->is_active]);

        $this->withSession(['admin_auth' => true])->post(route('admin.nfc.update', $card), [
            'trial_days' => 0, 'trial_devices' => 99,
        ])->assertSessionHasErrors(['trial_days', 'trial_devices']);
    }
}
