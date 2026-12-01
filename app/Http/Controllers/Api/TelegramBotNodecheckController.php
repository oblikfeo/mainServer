<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * «/адай» в группе техсапа: бот просит проверку узлов. Здесь только метка-файл —
 * крон хаба (scripts/nodecheck/on-request.sh, раз в минуту) видит её и запускает daily.sh,
 * который сам пришлёт PNG-табличку в группу.
 */
class TelegramBotNodecheckController extends Controller
{
    public const REQUEST_FILE = 'app/nodecheck.request';

    public function request(Request $request): JsonResponse
    {
        $path = storage_path(self::REQUEST_FILE);
        if (is_file($path)) {
            return response()->json(['ok' => true, 'already' => true]);
        }

        file_put_contents($path, now()->toIso8601String().' tg:'.(int) $request->input('telegram_user_id')."\n");
        Log::info('nodecheck: проверка узлов по запросу из группы', ['telegram_user_id' => $request->input('telegram_user_id')]);

        return response()->json(['ok' => true, 'already' => false]);
    }
}
