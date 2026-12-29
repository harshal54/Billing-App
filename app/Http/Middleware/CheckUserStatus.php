<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {

        // Check by email in login route
          if ($request->has('email')) {
            $user = User::where('email', $request->email)->first();

            if ($user && ($user->status == 0 || $user->status === false)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Your account is deactivated, please contact admin.'
                ], 403);
            }
        }

        // Check if user is authenticated
        if (Auth::check()) {
            $user = Auth::user();
            
            // Check if user status is inactive (0) or blocked
            if ($user->status == 0 || $user->status === false) {
                // Revoke all tokens for this user
                $user->tokens()->delete();
                
                return response()->json([
                    'status' => false,
                    'message' => 'Your account is deactivated, please contact admin.'
                ], 403);
            }
        }
        
        return $next($request);
    }
}