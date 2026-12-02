<?php

namespace App\Services\Nfc;

use App\Models\NfcCard;
use App\Models\User;
use App\Services\Subscription\TrialSubscriptionIssuer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Прикладывание NFC-карты: новый пустой аккаунт (без почты и Telegram) + пробный доступ по настройкам карты.
 * Аккаунт помечен nfc_card_id — по нему статистика в админке «NFC».
 */
final class NfcCardClaim
{
    public const EMAIL_DOMAIN = '@nfc.nadezhda.local';

    public function __construct(private readonly TrialSubscriptionIssuer $issuer) {}

    public static function isPlaceholderEmail(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), self::EMAIL_DOMAIN);
    }

    /**
     * @return array{user: User, subscription_url: string, cabinet_url: string, expires_at: ?\Illuminate\Support\Carbon, days: int, devices: int}
     */
    public function claim(NfcCard $card): array
    {
        return DB::transaction(function () use ($card): array {
            $user = new User([
                'name' => 'NFC · '.$card->holder,
                'email' => 'nfc_'.Str::lower(Str::random(20)).self::EMAIL_DOMAIN,
                'password' => Hash::make(Str::random(48)),
            ]);
            $user->forceFill(['nfc_card_id' => $card->id]);
            $user->save();

            $result = $this->issuer->issueFromNfc($user, $card->trial_days, $card->trial_devices);

            return [
                'user' => $user,
                'subscription_url' => $result->subscriptionUrl,
                'cabinet_url' => route('auth.via_token', ['token' => $result->subscription->token]),
                'expires_at' => $result->subscription->expiresAt(),
                'days' => $card->trial_days,
                'devices' => $card->trial_devices,
            ];
        });
    }
}
