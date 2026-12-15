<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Fees\Models\ProviderTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderTransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('settings.view') || $request->user()?->can('settings.manage'), 403);

        return response()->json(['data' => ProviderTransaction::query()->latest('provider_paid_at')->limit(500)->get(), 'meta' => []]);
    }
}
