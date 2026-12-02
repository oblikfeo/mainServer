@extends('layouts.admin')

@section('title', '')

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6">
        <a
            href="{{ route('admin.subscription.routing') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Обход VPN (Happ)
            </span>
        </a>

        <a
            href="{{ route('admin.subscription.announce') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Анонс в Happ
            </span>
        </a>
        <a
            href="{{ route('admin.servers') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Статус серверов
            </span>
        </a>

        <a
            href="{{ route('admin.subscription_nodes') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Узлы подписки
            </span>
        </a>

        <a
            href="{{ route('admin.what_works') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Что работает?
            </span>
        </a>

        <a
            href="{{ route('admin.subscription.create') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Создание подписки
            </span>
        </a>

        <a
            href="{{ route('admin.payment_providers') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Платёжки
            </span>
        </a>

        <a
            href="{{ route('admin.nfc') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                NFC-карты
            </span>
        </a>

        <a
            href="{{ route('admin.clients') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Клиенты и платежи
            </span>
        </a>

        <a
            href="{{ route('admin.test_keys') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Тестовые ключи
            </span>
        </a>

        <a
            href="{{ route('admin.campaigns') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Реклама
            </span>
        </a>

        <a
            href="{{ route('admin.bot_chats') }}"
            class="group flex items-center justify-center rounded-2xl border-2 border-slate-200 bg-white p-6 sm:p-10 shadow-sm hover:border-slate-900 hover:shadow-lg transition-all min-h-[120px] sm:min-h-[140px] active:scale-[0.99]"
        >
            <span class="text-lg sm:text-2xl xl:text-3xl font-bold text-slate-900 text-center leading-snug px-2 group-hover:text-slate-700">
                Диалоги ИИ
            </span>
        </a>
    </div>
@endsection
