<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Pos\PosCatalogSync;
use App\Services\Pos\PosClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The POS pings this when items, stock or rentals change; the catalogue is
 * re-synced after the response is sent so the POS is never kept waiting.
 */
class PosWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = (string) config('services.pos.key');

        if (! PosClient::configured() || ! hash_equals($key, (string) $request->header('X-Shop-Key'))) {
            return response()->json(['message' => 'Invalid key.'], 401);
        }

        dispatch(function (): void {
            try {
                app(PosCatalogSync::class)->run();
            } catch (Throwable $e) {
                Log::warning('POS webhook sync failed', ['error' => $e->getMessage()]);
            }
        })->afterResponse();

        return response()->json(['status' => 'queued'], 202);
    }
}
