<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Auth\AuthenticationException;

class Authenticate extends Middleware
{
    protected function redirectTo($request): ?string
    {
        if (! $request->expectsJson()) {
            // Detect path prefix or customize per guard
            if ($request->is('admin/*')) {
                return route('admin.login');
            }

            // return route('login'); // fallback for web users
        }

        return null;
    }

    public function handle($request, \Closure $next, ...$guards)
    {
        try {
            $this->authenticate($request, $guards);

            $user = Auth::user();
            $requestUser = $request->user();

            if ($user) {
                if (method_exists($requestUser, 'trashed') && $requestUser->trashed()) {
                    $requestUser?->currentAccessToken()?->delete();
                    $requestUser?->tokens()?->delete();
                    return response()->json([
                        'success' => false,
                        'data' => null,
                        'message' => __('messages.deleted_account'),
                    ], 403);
                }
                $currentToken = $requestUser->currentAccessToken();

                if ($requestUser->status == 0) {

                    $requestUser?->currentAccessToken()?->delete();
                    $requestUser?->tokens()?->delete();

                    return response()->json([
                        'success' => false,
                        'data' => null,
                        'message' => __('Your account is deactivated, please contact admin.'),
                    ], 403);
                }
                if ($currentToken && $user->tokens()->first()->id !== $currentToken->id) {
                    return response()->json([
                        'success' => false,
                        'data' => null,
                        'message' => 'You have been logged in on another device.',
                    ], 403);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Your account has been deleted or not found. Please contact support for assistance.',
                ], 403);
            }

            return $next($request);
        } catch (AuthenticationException $e) {

            // Admin (web) request → redirect with flash message
            if ($request->is('admin/*') && ! $request->expectsJson()) {
                return redirect()
                    ->route('admin.login')
                    ->with('flash-error', 'Your session has expired. Please login again.');
            }

            // API request → JSON response
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please login again.',
            ], 401);
        }
    }
}
