<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * NFC-карты администраторов (рекламная акция): карта открывает /nfc/{token},
 * сайт создаёт пустой аккаунт с пробным доступом. Срок и устройства — у каждой карты свои, правятся в админке.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfc_cards', function (Blueprint $table) {
            $table->id();
            $table->string('holder', 64);
            $table->string('token', 64)->unique();
            $table->unsignedSmallInteger('trial_days')->default(2);
            $table->unsignedSmallInteger('trial_devices')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('nfc_card_id')->nullable()->after('referred_by')->constrained('nfc_cards')->nullOnDelete();
        });

        $now = now();
        foreach (['Максим', 'Артем', 'Илья'] as $holder) {
            DB::table('nfc_cards')->insert([
                'holder' => $holder,
                'token' => Str::random(24),
                'trial_days' => 2,
                'trial_devices' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nfc_card_id');
        });
        Schema::dropIfExists('nfc_cards');
    }
};
