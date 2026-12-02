<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 03.12.2026: порядок карт в админке задаёт пользователь — Артем, Илья, Максим, Партнер, Reset
 * (по алфавиту нельзя: латиница встала бы перед кириллицей). Новая карта Reset — в конец.
 */
return new class extends Migration
{
    private const ORDER = ['Артем', 'Илья', 'Максим', 'Партнер', 'Reset'];

    public function up(): void
    {
        Schema::table('nfc_cards', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0)->after('holder');
        });

        if (! DB::table('nfc_cards')->where('holder', 'Reset')->exists()) {
            $now = now();
            DB::table('nfc_cards')->insert([
                'holder' => 'Reset',
                'token' => Str::random(24),
                'trial_days' => 1,
                'trial_devices' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (self::ORDER as $i => $holder) {
            DB::table('nfc_cards')->where('holder', $holder)->update(['position' => $i + 1]);
        }
    }

    public function down(): void
    {
        DB::table('nfc_cards')->where('holder', 'Reset')->delete();
        Schema::table('nfc_cards', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
