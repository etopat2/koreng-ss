<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Settings\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(app(Features::class)->enabled($feature), 404);

        return $next($request);
    }
}
