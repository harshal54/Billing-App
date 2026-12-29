<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Subscription;
use App\Models\UserSubscription;

class IsSubscribed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $hasActiveSubscription = UserSubscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->where('expires_at', '>=', now())
            ->exists();

        if (!$hasActiveSubscription) {
            return response()->json([
                'status' => false,
                'message' => 'Active subscription required'
            ], 404);
        }

        return $next($request);
    }
}
