<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsWithKiberAjax
{
    protected function wantsKiberAjax(Request $request): bool
    {
        return $request->header('X-Kiber-Ajax') === '1';
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function kiberSuccess(Request $request, string $message, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($this->wantsKiberAjax($request)) {
            return response()->json(['ok' => true, 'message' => $message] + $extra);
        }

        return back()->with('status', $message);
    }

    protected function kiberError(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($this->wantsKiberAjax($request)) {
            return response()->json(['ok' => false, 'message' => $message], $status);
        }

        return back()->withErrors(['error' => $message]);
    }
}
