<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 03.12.2026: итог — четыре карты: Артем, Илья, Максим, Партнер (всем 1 день и 1 устройство).
 * Илье возвращаем его прежнюю ссылку (карта уже записана), Артему — новая ссылка под новую карту
 * (его старая ссылка теперь у «Партнер»).
 */
return new class extends Migration
{
    private const ILYA_TOKEN = 'XLAhAe0NSKB9UuFhE0gqI41f';

    public function up(): void
    {
        $now = now();
        foreach (['Артем' => Str::random(24), 'Илья' => self::ILYA_TOKEN] as $holder => $token) {
            if (DB::table('nfc_cards')->where('holder', $holder)->exists() || DB::table('nfc_cards')->where('token', $token)->exists()) {
                continue;
            }
            DB::table('nfc_cards')->insert([
                'holder' => $holder,
                'token' => $token,
                'trial_days' => 1,
                'trial_devices' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('nfc_cards')->whereIn('holder', ['Артем', 'Илья'])->delete();
    }
};
