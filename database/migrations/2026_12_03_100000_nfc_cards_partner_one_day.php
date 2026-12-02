<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 03.12.2026: карта Артема стала картой партнёра (та же ссылка — карта уже у человека),
 * карту Ильи убрали, всем картам — 1 день и 1 устройство (в админке по-прежнему меняется).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('nfc_cards')->where('holder', 'Артем')->update(['holder' => 'Партнер', 'updated_at' => now()]);
        DB::table('nfc_cards')->where('holder', 'Илья')->delete();
        DB::table('nfc_cards')->update(['trial_days' => 1, 'trial_devices' => 1, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('nfc_cards')->where('holder', 'Партнер')->update(['holder' => 'Артем']);
    }
};
