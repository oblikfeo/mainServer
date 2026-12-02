@extends('layouts.admin')

@section('title', 'NFC-карты')

@section('content')
    <a
        href="{{ route('admin.dashboard') }}"
        class="inline-flex items-center justify-center self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm sm:text-base font-semibold text-slate-700 shadow-sm hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 mb-6 sm:mb-8 min-h-[44px]"
    >
        ← В меню
    </a>

    <div class="max-w-6xl w-full mx-auto space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-950 text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-900 text-sm font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <p class="text-sm text-slate-600">
            Карта открывает свою ссылку → создаётся пустой аккаунт с пробным доступом. Срок и устройства у каждой карты свои,
            новые настройки действуют со следующего прикладывания. Время — по Омску.
        </p>

        <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
            @foreach ($cards as $card)
                @php($s = $stats[$card->id])
                <section class="rounded-2xl border-2 {{ $card->is_active ? 'border-slate-200' : 'border-rose-200 bg-rose-50/40' }} bg-white p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ $card->holder }}</h2>
                        <span class="rounded-lg px-2 py-1 text-xs font-bold {{ $card->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $card->is_active ? 'включена' : 'выключена' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-xs text-slate-500">Аккаунтов</dt><dd class="text-2xl font-bold text-slate-900">{{ $s['total'] }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-xs text-slate-500">Сегодня</dt><dd class="text-2xl font-bold text-slate-900">{{ $s['today'] }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-xs text-slate-500">Подключили</dt><dd class="text-2xl font-bold text-slate-900">{{ $s['connected'] }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-xs text-slate-500">Доступ активен</dt><dd class="text-2xl font-bold text-slate-900">{{ $s['active'] }}</dd></div>
                        <div class="rounded-xl bg-emerald-50 p-2"><dt class="text-xs text-emerald-700">Оплатили</dt><dd class="text-2xl font-bold text-emerald-900">{{ $s['payers'] }}</dd></div>
                        <div class="rounded-xl bg-emerald-50 p-2"><dt class="text-xs text-emerald-700">Конверсия</dt><dd class="text-2xl font-bold text-emerald-900">{{ rtrim(rtrim(number_format($s['conversion'], 1, ',', ''), '0'), ',') }}%</dd></div>
                    </dl>
                    <p class="text-sm text-slate-700">Выручка: <b>{{ number_format($s['revenue'], 0, ',', ' ') }} ₽</b></p>

                    <form method="post" action="{{ route('admin.nfc.update', $card) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <label class="block">
                                <span class="text-xs font-semibold text-slate-600">Дней доступа</span>
                                <input type="number" name="trial_days" min="1" max="{{ $maxDays }}" value="{{ $card->trial_days }}" class="mt-1 w-full rounded-xl border-slate-300 text-lg font-bold">
                            </label>
                            <label class="block">
                                <span class="text-xs font-semibold text-slate-600">Устройств</span>
                                <input type="number" name="trial_devices" min="1" max="{{ $maxDevices }}" value="{{ $card->trial_devices }}" class="mt-1 w-full rounded-xl border-slate-300 text-lg font-bold">
                            </label>
                        </div>
                        <label class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($card->is_active) class="rounded border-slate-300 text-slate-900">
                            Карта выдаёт доступ
                        </label>
                        <button type="submit" class="w-full rounded-xl bg-slate-900 text-white px-5 py-3 text-sm font-bold shadow-sm hover:bg-slate-800 min-h-[44px]">Сохранить</button>
                    </form>

                    <details class="text-sm">
                        <summary class="cursor-pointer font-semibold text-slate-700">Ссылка для записи на карту</summary>
                        <input type="text" readonly value="{{ $card->url() }}" onclick="this.select()" class="mt-2 w-full rounded-lg border-slate-300 bg-slate-50 font-mono text-xs">
                    </details>
                </section>
            @endforeach
        </div>

        <section class="rounded-2xl border-2 border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <h2 class="text-lg font-bold text-slate-900 mr-2">Аккаунты с карт</h2>
                <a href="{{ route('admin.nfc') }}" class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $filter === 0 ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 text-slate-700' }}">Все</a>
                @foreach ($cards as $card)
                    <a href="{{ route('admin.nfc', ['card' => $card->id]) }}" class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $filter === $card->id ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 text-slate-700' }}">{{ $card->holder }}</a>
                @endforeach
            </div>

            @if ($rows->isEmpty())
                <p class="text-sm text-slate-500">Пока никто не приложил карту.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b">
                                <th class="py-2 pr-4">Когда</th>
                                <th class="py-2 pr-4">Карта</th>
                                <th class="py-2 pr-4">Аккаунт</th>
                                <th class="py-2 pr-4">Подключил VPN</th>
                                <th class="py-2 pr-4">Доступ до</th>
                                <th class="py-2 pr-4">Оплатил</th>
                                <th class="py-2 pr-4">Telegram / почта</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                                <tr class="border-b last:border-0">
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $r['created_at']?->format('d.m H:i') }}</td>
                                    <td class="py-2 pr-4">{{ $holders[$r['card_id']] ?? '—' }}</td>
                                    <td class="py-2 pr-4"><a href="{{ route('admin.clients.show', $r['id']) }}" class="font-semibold text-slate-900 underline">#{{ $r['id'] }}</a></td>
                                    <td class="py-2 pr-4">{{ $r['devices'] > 0 ? '✅ '.$r['devices'].' устр.' : '—' }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap {{ $r['active'] ? 'text-slate-900' : 'text-slate-400' }}">{{ $r['until']?->format('d.m H:i') ?? '—' }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $r['paid_count'] > 0 ? '💰 '.number_format($r['paid_total'], 0, ',', ' ').' ₽' : '—' }}</td>
                                    <td class="py-2 pr-4">{{ $r['telegram'] ? 'TG' : '' }}{{ $r['telegram'] && $r['email'] ? ' · ' : '' }}{{ $r['email'] ? 'почта' : '' }}{{ ! $r['telegram'] && ! $r['email'] ? '—' : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
