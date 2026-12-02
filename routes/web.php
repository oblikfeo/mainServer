<?php

use App\Http\Controllers\Admin\BotChatController;
use App\Http\Controllers\Admin\CampaignsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ClientsController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\PaymentProvidersController;
use App\Http\Controllers\Admin\SubscriptionSettingsController;
use App\Http\Controllers\Admin\TestKeysController;
use App\Http\Controllers\Admin\SubscriptionNodesController;
use App\Http\Controllers\Admin\WhatWorksController;
use App\Http\Controllers\CabinetCreatePaymentLinkController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\CabinetPromoWelcomeController;
use App\Http\Controllers\CabinetNiceController;
use App\Http\Controllers\CabinetReferralController;
use App\Http\Controllers\CabinetPaymentController;
use App\Http\Controllers\CabinetSettingsController;
use App\Http\Controllers\CabinetTestKeysController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\EmailCodeVerificationController;
use App\Http\Controllers\PaymentSuccessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseHistoryController;
use App\Http\Controllers\QuickCheckoutController;
use App\Http\Controllers\SubscriptionFeedController;
use App\Http\Controllers\TelegramLinkController;
use App\Http\Controllers\TestSubscriptionController;
use App\Http\Controllers\TestSubscriptionFeedController;
use App\Http\Controllers\PlategaWebhookController;
use App\Http\Controllers\WataWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('views2::home');
})->name('home');

/** Бывшая тестовая вёрстка: редирект на главную */
Route::redirect('/test', '/', 301)->name('home.test');

Route::get('/tutorial', function () {
    return view('views2::tutorial');
})->name('tutorial');

Route::get('/AppleStore', function () {
    return view('views2::applestore');
})->name('applestore');

Route::get('/agreement', function () {
    return view('agreement');
})->name('agreement');

Route::get('/privacy', function () {
    return view('privacy');
})->name('privacy');

Route::get('/terms', function () {
    return view('terms');
})->name('terms');

Route::get('/privacy-policy', function () {
    return view('privacy');
});

Route::view('/oshibka', 'oshibka')->name('payment.failure');

Route::get('/spasibo', PaymentSuccessController::class)->name('payment.success');

/*
 * Английская версия публичных страниц: статичные HTML из resources/en-static.
 * Формы отправляются в обычные обработчики входа и регистрации; после входа — русский кабинет.
 * Маршрут только подставляет токен формы и короткое английское сообщение после ошибки.
 */
Route::get('/en/{page?}', function (\Illuminate\Http\Request $request, ?string $page = null) {
    $name = $page ?? 'index';
    $html = file_get_contents(resource_path('en-static/'.$name.'.html'));

    $alert = '';
    $errors = $request->session()->get('errors');
    if ($errors !== null && $errors->any()) {
        $text = match (true) {
            $errors->has('offer_accepted') => 'Please accept the Public Offer to continue.',
            $name === 'login' => 'Wrong email or password. Please try again.',
            $name === 'register' && $errors->has('email') => 'This email is already registered or is not valid.',
            $errors->has('password') => 'The password must be at least 8 characters long.',
            default => 'Please check the form and try again.',
        };
        $alert = '<p style="margin:0 0 1rem;padding:.75rem 1rem;border:3px solid #111;background:#ffe3d6;font-weight:700;">'.e($text).'</p>';
    } elseif ($request->session()->has('status')) {
        $alert = '<p style="margin:0 0 1rem;padding:.75rem 1rem;border:3px solid #111;background:#e9f7ee;font-weight:700;">'
            .e($name === 'forgot-password' ? 'We have emailed you a link to reset your password.' : 'Done.').'</p>';
    }

    return response(str_replace(['__CSRF__', '__ALERT__'], [csrf_token(), $alert], $html))
        ->header('Content-Type', 'text/html; charset=utf-8');
})->where('page', 'login|register|forgot-password|agreement|privacy|terms')->name('en.page');

Route::get('/buy', [QuickCheckoutController::class, 'show'])->name('quick_buy.show');
Route::post('/buy/pay', [QuickCheckoutController::class, 'pay'])
    ->middleware('throttle:15,1')
    ->name('quick_buy.pay');
Route::get('/buy/status/{orderId}', [QuickCheckoutController::class, 'status'])
    ->middleware('throttle:60,1')
    ->where('orderId', 'ord_[A-Za-z0-9_-]+')
    ->name('quick_buy.status');
Route::get('/buy/done/{claimToken}', [QuickCheckoutController::class, 'done'])
    ->where('claimToken', '[A-Za-z0-9]{32,64}')
    ->name('quick_buy.done');

Route::post('/payments/wata/webhook', WataWebhookController::class)->name('payments.wata.webhook');
Route::post('/payments/platega/webhook', PlategaWebhookController::class)->name('payments.platega.webhook');

// NFC-карты администраторов: лоадер → POST создаёт пустой аккаунт с пробным доступом.
Route::get('/nfc/{token}', [\App\Http\Controllers\NfcCardController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{8,64}')
    ->name('nfc.show');
Route::post('/nfc/{token}/claim', [\App\Http\Controllers\NfcCardController::class, 'claim'])
    ->where('token', '[A-Za-z0-9]{8,64}')
    ->middleware('throttle:30,1')
    ->name('nfc.claim');

Route::get('/sub/{token}', [SubscriptionFeedController::class, 'show'])
    ->name('subscription.feed');

Route::get('/test-sub/{token}', [TestSubscriptionFeedController::class, 'show'])
    ->where('token', '[A-Za-z0-9_-]{8,80}')
    ->name('test-subscription.feed');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [CabinetController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/promo-welcome', [CabinetPromoWelcomeController::class, 'dismiss'])
        ->middleware('throttle:30,1')
        ->name('cabinet.promo_welcome');
    Route::get('/dashboard/profile', [ProfileController::class, 'edit'])->name('cabinet.profile');
    Route::get('/dashboard/referral', [CabinetReferralController::class, 'show'])->name('cabinet.referral');
    // «Бонусы» и «Продление» упразднены: всё на странице «Оплата».
    Route::redirect('/dashboard/bonuses', '/dashboard/payment')->name('cabinet.bonuses');
    Route::get('/nice', [CabinetNiceController::class, 'show'])->name('cabinet.nice');
    Route::patch('/dashboard/profile', [ProfileController::class, 'update'])->name('cabinet.profile.update');
    Route::delete('/dashboard/profile', [ProfileController::class, 'destroy'])->name('cabinet.profile.destroy');
    Route::get('/dashboard/purchases', [PurchaseHistoryController::class, 'index'])->name('cabinet.purchases');
    Route::get('/dashboard/payment', CabinetPaymentController::class)->name('cabinet.payment');
    Route::redirect('/dashboard/renewal', '/dashboard/payment')->name('cabinet.renewal');
    Route::post('/dashboard/payment/link', CabinetCreatePaymentLinkController::class)
        ->middleware('throttle:20,1')
        ->name('cabinet.payment.link');
    Route::get('/dashboard/settings', [CabinetSettingsController::class, 'index'])->name('cabinet.settings');
    Route::post('/dashboard/settings/subscriptions/{subscription}/devices/detach', [CabinetSettingsController::class, 'detachDevice'])
        ->middleware('throttle:30,1')
        ->name('cabinet.settings.device.detach');
    Route::post('/dashboard/settings/subscriptions/{subscription}/devices/clear', [CabinetSettingsController::class, 'clearAllDevices'])
        ->middleware('throttle:10,1')
        ->name('cabinet.settings.devices.clear');
    Route::post('/dashboard/settings/test-keys/{testKey}/devices/detach', [CabinetSettingsController::class, 'detachTestKeyDevice'])
        ->middleware('throttle:30,1')
        ->name('cabinet.settings.test_key.device.detach');
    Route::post('/dashboard/settings/test-keys/{testKey}/devices/clear', [CabinetSettingsController::class, 'clearAllTestKeyDevices'])
        ->middleware('throttle:10,1')
        ->name('cabinet.settings.test_key.devices.clear');

    Route::post('/dashboard/test-subscription', [TestSubscriptionController::class, 'store'])
        ->middleware('throttle:5,60')
        ->name('cabinet.test_subscription');

    Route::post('/dashboard/test-keys', [CabinetTestKeysController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('cabinet.test_keys.store');

    Route::post('/dashboard/email/verify-code/send', [EmailCodeVerificationController::class, 'send'])
        ->name('cabinet.email_code.send');
    Route::post('/dashboard/email/verify-code/check', [EmailCodeVerificationController::class, 'verify'])
        ->name('cabinet.email_code.verify');

    Route::post('/dashboard/profile/telegram/start', [TelegramLinkController::class, 'start'])
        ->middleware('throttle:10,1')
        ->name('cabinet.telegram.start');
    Route::post('/dashboard/profile/telegram/unlink', [TelegramLinkController::class, 'unlink'])
        ->middleware('throttle:10,1')
        ->name('cabinet.telegram.unlink');

    Route::redirect('/profile', '/dashboard/profile')->name('profile.edit');
});

// Чат поддержки — виджет на главной (страница /chat закрыта, старые ссылки ведут на виджет).
Route::redirect('/chat', '/#support-chat');
Route::post('/support/chat/message', [SupportChatController::class, 'message'])
    ->middleware('throttle:30,1')
    ->name('support.chat.message');
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/support/chat/{chatId}/messages', [SupportChatController::class, 'messages'])->name('support.chat.messages');
    Route::post('/support/chat/{chatId}/handoff', [SupportChatController::class, 'handoff'])->name('support.chat.handoff');
    Route::post('/support/chat/{chatId}/contact', [SupportChatController::class, 'contact'])->name('support.chat.contact');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin.guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('login.store');
    });

    // «Маркетинг» и выход доступны и основному админу, и маркетинговому входу.
    Route::middleware('admin.marketing')->group(function () {
        Route::get('marketing', [\App\Http\Controllers\Admin\MarketingController::class, 'index'])->name('marketing');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('referral', [ReferralController::class, 'index'])->name('referral');
        Route::get('/campaigns', [CampaignsController::class, 'index'])->name('campaigns');
        Route::get('/campaigns/export', [CampaignsController::class, 'export'])
            ->middleware('throttle:20,1')
            ->name('campaigns.export');
        Route::get('/servers', [DashboardController::class, 'servers'])->name('servers');
        Route::get('/subscription-nodes', [SubscriptionNodesController::class, 'index'])->name('subscription_nodes');
        Route::get('/what-works', [WhatWorksController::class, 'index'])->name('what_works');
        Route::post('/what-works/run', [WhatWorksController::class, 'run'])
            ->middleware('throttle:6,1')
            ->name('what_works.run');
        // «Отчёт» и «Платежи» объединены в «Клиенты и платежи» (16.11.2026).
        Route::get('/clients', [ClientsController::class, 'index'])->name('clients');
        Route::get('/clients/{user}', [ClientsController::class, 'show'])->name('clients.show');
        Route::redirect('/report', '/admin/clients?tab=clients')->name('report');
        Route::get('/bot-chats', [BotChatController::class, 'index'])->name('bot_chats');
        Route::get('/bot-chats/{telegramUserId}', [BotChatController::class, 'show'])
            ->whereNumber('telegramUserId')
            ->name('bot_chats.show');
        Route::redirect('/payments', '/admin/clients')->name('payments');
        Route::get('/test-keys', [TestKeysController::class, 'index'])->name('test_keys');
        Route::post('/test-keys', [TestKeysController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('test_keys.store');
        Route::post('/test-keys/cleanup', [TestKeysController::class, 'cleanup'])
            ->middleware('throttle:10,1')
            ->name('test_keys.cleanup');
        Route::post('/test-keys/{subscription}/revoke', [TestKeysController::class, 'revoke'])
            ->middleware('throttle:60,1')
            ->name('test_keys.revoke');
        Route::get('/subscription/create', [SubscriptionController::class, 'create'])->name('subscription.create');
        Route::get('/subscription/routing', [SubscriptionSettingsController::class, 'editRouting'])->name('subscription.routing');
        Route::post('/subscription/routing', [SubscriptionSettingsController::class, 'updateRouting'])->name('subscription.routing.update');
        Route::get('/subscription/announce', [SubscriptionSettingsController::class, 'editAnnounce'])->name('subscription.announce');
        Route::get('/nfc', [\App\Http\Controllers\Admin\NfcCardsController::class, 'index'])->name('nfc');
        Route::post('/nfc/{card}', [\App\Http\Controllers\Admin\NfcCardsController::class, 'update'])->name('nfc.update');
        Route::get('/payment-providers', [PaymentProvidersController::class, 'edit'])->name('payment_providers');
        Route::post('/payment-providers', [PaymentProvidersController::class, 'update'])->name('payment_providers.update');
        Route::post('/subscription/announce', [SubscriptionSettingsController::class, 'updateAnnounce'])->name('subscription.announce.update');
        Route::post('/subscription', [SubscriptionController::class, 'store'])
            ->middleware('throttle:8,1')
            ->name('subscription.store');
        Route::post('/subscription/cool', [SubscriptionController::class, 'storeCool'])
            ->middleware('throttle:8,1')
            ->name('subscription.store_cool');
        Route::get('/subscription/cool', function () {
            return redirect()->route('admin.subscription.create');
        })->name('subscription.cool');
        Route::post('/subscription/{subscription}/owner', [SubscriptionController::class, 'attachOwner'])
            ->middleware('throttle:60,1')
            ->name('subscription.owner');
        Route::post('/subscription/{subscription}/destroy', [SubscriptionController::class, 'destroy'])
            ->middleware('throttle:30,1')
            ->name('subscription.destroy');
        Route::get('/subscription/result/{subscription}', [SubscriptionController::class, 'show'])
            ->name('subscription.show');
    });
});

require __DIR__.'/auth.php';
