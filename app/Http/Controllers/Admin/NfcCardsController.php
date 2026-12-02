<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NfcCard;
use App\Models\PaymentOrder;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Telegram\TelegramBotRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Админка «NFC»: карты администраторов, их настройки (срок, устройства, вкл/выкл) и статистика аккаунтов с карт. */
class NfcCardsController extends Controller
{
    public const TZ = 'Asia/Omsk';

    public function index(Request $request): View
    {
        $cards = NfcCard::query()->orderBy('position')->orderBy('id')->get(); // порядок задаёт пользователь (поле position)
        $filter = (int) $request->query('card', 0);

        $users = User::query()->whereNotNull('nfc_card_id')->orderByDesc('id')
            ->get(['id', 'nfc_card_id', 'email', 'telegram_id', 'created_at']);
        $ids = $users->pluck('id')->all();

        $subs = $ids === [] ? collect() : Subscription::query()->whereIn('user_id', $ids)->orderByDesc('id')
            ->get(['id', 'user_id', 'expiry_ms', 'bound_hwid_hashes', 'is_trial'])->unique('user_id')->keyBy('user_id');
        $paid = $ids === [] ? collect() : PaymentOrder::query()->whereIn('user_id', $ids)->where('status', 'paid')
            ->groupBy('user_id')->selectRaw('user_id, SUM(amount_rub) AS total, COUNT(*) AS cnt')->get()->keyBy('user_id');

        $nowMs = (int) (microtime(true) * 1000);
        $rows = $users->map(function (User $u) use ($subs, $paid, $nowMs) {
            $s = $subs->get($u->id);
            $p = $paid->get($u->id);

            return [
                'id' => $u->id,
                'card_id' => (int) $u->nfc_card_id,
                'created_at' => $u->created_at?->timezone(self::TZ),
                'devices' => $s ? count((array) $s->bound_hwid_hashes) : 0,
                'active' => $s && (int) $s->expiry_ms > $nowMs,
                'until' => $s?->expiresAt()?->timezone(self::TZ),
                'paid_total' => $p ? (int) $p->total : 0,
                'paid_count' => $p ? (int) $p->cnt : 0,
                'telegram' => $u->telegram_id !== null,
                'email' => ! TelegramBotRegistrationService::isPlaceholderTelegramEmail((string) $u->email),
            ];
        });

        $stats = $cards->mapWithKeys(function (NfcCard $c) use ($rows) {
            $r = $rows->where('card_id', $c->id);
            $total = $r->count();
            $payers = $r->where('paid_count', '>', 0)->count();

            return [$c->id => [
                'total' => $total,
                'today' => $r->filter(fn ($x) => $x['created_at']?->isSameDay(now(self::TZ)))->count(),
                'connected' => $r->where('devices', '>', 0)->count(),
                'active' => $r->where('active', true)->count(),
                'payers' => $payers,
                'revenue' => $r->sum('paid_total'),
                'conversion' => $total > 0 ? round($payers * 100 / $total, 1) : 0,
            ]];
        });

        return view('admin.nfc', [
            'cards' => $cards,
            'stats' => $stats,
            'rows' => ($filter > 0 ? $rows->where('card_id', $filter) : $rows)->take(200)->values(),
            'filter' => $filter,
            'holders' => $cards->pluck('holder', 'id'),
            'maxDays' => NfcCard::MAX_DAYS,
            'maxDevices' => NfcCard::MAX_DEVICES,
        ]);
    }

    public function update(Request $request, NfcCard $card): RedirectResponse
    {
        $data = $request->validate([
            'trial_days' => ['required', 'integer', 'min:1', 'max:'.NfcCard::MAX_DAYS],
            'trial_devices' => ['required', 'integer', 'min:1', 'max:'.NfcCard::MAX_DEVICES],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $card->forceFill([
            'trial_days' => (int) $data['trial_days'],
            'trial_devices' => (int) $data['trial_devices'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ])->save();

        return redirect()->route('admin.nfc')->with('status', "Карта «{$card->holder}»: {$card->trial_days} дн., {$card->trial_devices} устр., ".($card->is_active ? 'включена' : 'выключена').'. Действует со следующего прикладывания.');
    }
}
