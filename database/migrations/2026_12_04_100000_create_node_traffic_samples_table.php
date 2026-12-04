<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Счётчики трафика серверов подписки (04.12.2026): каждый сервер раз в минуту присылает,
 * сколько байт прошло через его сетевую карту (/proc/net/dev). Из соседних отсчётов
 * ежедневная табличка узлов считает «качают сейчас» и «за сутки». Храним 3 дня.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('node_traffic_samples', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45);
            $table->unsignedBigInteger('rx');
            $table->unsignedBigInteger('tx');
            $table->timestamp('sampled_at');
            $table->index(['ip', 'sampled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('node_traffic_samples');
    }
};
