<?php

namespace App\Services\Telegram;

use App\Models\TelegramStartUtmLog;
use App\Models\User;
use App\Services\Referral\ReferralRewardService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class TelegramBotRegistrationService
{
    public const WELCOME_REGISTERED = 'Добро пожаловать в сервис «Надежда»! Аккаунт создан — пользуйтесь меню ниже: личный кабинет, пробный доступ, бонусы и поддержка.';

    public static function placeholderEmailForTelegramId(int $telegramUserId): string
    {
        return 'tg_'.$telegramUserId.'@telegram.nadezhda.local';
    }

    /** Служебная почта аккаунта без настоящего email: Telegram-аккаунт или аккаунт с NFC-карты. */
    public static function isPlaceholderTelegramEmail(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), '@telegram.nadezhda.local')
            || \App\Services\Nfc\NfcCardClaim::isPlaceholderEmail($email);
    }

    /**
     * @return array{user: User, created: bool}
     */
    public function registerOrGet(
        int $telegramUserId,
        ?string $telegramUsername,
        ?string $telegramFirstName,
        ?string $referralParam,
    ): array {
        /** @var User|null $existing */
        $existing = User::query()->where('telegram_id', $telegramUserId)->first();
        if ($existing !== null) {
            return ['user' => $existing, 'created' => false];
        }

        if (TelegramAccountLinkService::telegramIdTakenByAnotherUser($telegramUserId, 0)) {
            throw new \RuntimeException('telegram_id_taken');
        }

        $name = $this->resolveDisplayName($telegramFirstName, $telegramUsername, $telegramUserId);
        $referredById = $this->resolveReferrerId($referralParam);
        $campaign = $referredById === null
            ? $this->resolveCampaign($telegramUserId, $referralParam)
            : null;

        $user = new User([
            'name' => $name,
            'email' => self::placeholderEmailForTelegramId($telegramUserId),
            'password' => Hash::make(Str::random(48)),
        ]);
        $user->forceFill([
            'telegram_id' => $telegramUserId,
            'telegram_username' => $telegramUsername !== null && $telegramUsername !== '' ? $telegramUsername : null,
            'telegram_linked_at' => now(),
            'telegram_bot_blocked_at' => null,
        ]);
        if ($campaign !== null) {
            $user->forceFill([
                'utm_campaign' => $campaign,
                'utm_campaign_at' => now(),
            ]);
        }
        if ($referredById !== null) {
            $user->referred_by = $referredById;
        }
        $user->save();

        if ($referralParam !== null && trim($referralParam) !== '') {
            TelegramStartUtmLog::query()->create([
                'telegram_user_id' => $telegramUserId,
                'utm_param' => trim($referralParam),
            ]);
        }

        app(ReferralRewardService::class)->onReferredUserRegistered($user);

        return ['user' => $user->fresh() ?? $user, 'created' => true];
    }

    private function resolveDisplayName(?string $firstName, ?string $username, int $telegramUserId): string
    {
        $first = trim((string) $firstName);
        if ($first !== '') {
            return Str::limit($first, 255, '');
        }

        $uname = trim((string) $username);
        if ($uname !== '') {
            return Str::limit($uname, 255, '');
        }

        return 'tg_'.$telegramUserId;
    }

    /**
     * Допустимая метка кампании: алфавит deep link Telegram и длина в пределах колонки.
     *
     * Длиннее 47 символов метку сюда не донесёт бот — с 48 символов payload уходит
     * в ветку привязки аккаунта (LINK_TOKEN_LEN в server.mjs).
     */
    public static function isCampaignLabel(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1;
    }

    /**
     * Метка рекламной кампании (first-touch), если параметр /start не оказался
     * реферальным кодом.
     *
     * Бот держит метку в памяти между /start и нажатием «Новый пользователь»,
     * поэтому при его рестарте параметр до регистрации не доезжает — в этом
     * случае достаём последнюю метку из лога /start.
     */
    private function resolveCampaign(int $telegramUserId, ?string $referralParam): ?string
    {
        $direct = $this->normalizeCampaign($referralParam);
        if ($direct !== null) {
            return $direct;
        }

        $windowHours = max(1, (int) config('campaign.attribution_window_hours', 72));

        $logged = TelegramStartUtmLog::query()
            ->where('telegram_user_id', $telegramUserId)
            ->where('created_at', '>=', now()->subHours($windowHours))
            ->orderByDesc('id')
            ->pluck('utm_param');

        foreach ($logged as $param) {
            $candidate = $this->normalizeCampaign((string) $param);
            if ($candidate !== null) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Метка кампании — payload /start в допустимом Telegram алфавите, который не
     * занят как чей-то реферальный код.
     */
    private function normalizeCampaign(?string $raw): ?string
    {
        $value = trim((string) $raw);
        if (! self::isCampaignLabel($value)) {
            return null;
        }

        if (User::query()->where('referral_code', $value)->exists()) {
            return null;
        }

        return $value;
    }

    private function resolveReferrerId(?string $referralParam): ?int
    {
        $code = trim((string) $referralParam);
        if ($code === '' || strlen($code) > 64) {
            return null;
        }

        /** @var User|null $referrer */
        $referrer = User::query()->where('referral_code', $code)->first();
        if ($referrer === null) {
            return null;
        }

        return (int) $referrer->id;
    }
}
