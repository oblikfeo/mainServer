<?php

namespace App\Http\Controllers;

use App\Models\NfcCard;
use App\Services\Nfc\NfcCardClaim;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * /nfc/{token} — ссылка с NFC-карты администратора. GET только показывает лоадер
 * (превью ссылок в мессенджерах не должны создавать аккаунты), аккаунт создаёт POST /nfc/{token}/claim.
 */
final class NfcCardController extends Controller
{
    public function show(string $token): View
    {
        $card = $this->card($token);

        return view('nfc.show', ['card' => $card]);
    }

    public function claim(string $token, NfcCardClaim $claim): JsonResponse
    {
        $card = $this->card($token);
        if (! $card->is_active) {
            return response()->json(['ok' => false, 'error' => 'card_disabled'], 410);
        }

        try {
            $r = $claim->claim($card);
        } catch (Throwable $e) {
            Log::error('nfc: не удалось выдать доступ', ['card' => $card->id, 'error' => $e->getMessage()]);

            return response()->json(['ok' => false, 'error' => 'failed'], 500);
        }

        Log::info('nfc: выдан доступ', ['card' => $card->id, 'holder' => $card->holder, 'user_id' => $r['user']->id]);

        return response()->json([
            'ok' => true,
            'subscription_url' => $r['subscription_url'],
            'happ_url' => 'happ://add/'.$r['subscription_url'],
            'cabinet_url' => $r['cabinet_url'],
            'days' => $r['days'],
            'devices' => $r['devices'],
            // время окончания показывает браузер в часовом поясе телефона
            'expires_at_ms' => $r['expires_at']?->getTimestampMs(),
        ]);
    }

    private function card(string $token): NfcCard
    {
        if (strlen($token) > 64) {
            throw new NotFoundHttpException;
        }
        $card = NfcCard::query()->where('token', $token)->first();
        if ($card === null) {
            throw new NotFoundHttpException;
        }

        return $card;
    }
}
