<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** NFC-карта администратора: ссылка /nfc/{token} выдаёт пустой аккаунт с пробным доступом. */
class NfcCard extends Model
{
    public const MAX_DAYS = 30;

    public const MAX_DEVICES = 10;

    protected $fillable = ['holder', 'token', 'trial_days', 'trial_devices', 'is_active'];

    protected function casts(): array
    {
        return [
            'trial_days' => 'integer',
            'trial_devices' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<User, self> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Ссылка, которую записываем на карту. */
    public function url(): string
    {
        return rtrim((string) config('app.url'), '/').'/nfc/'.$this->token;
    }
}
