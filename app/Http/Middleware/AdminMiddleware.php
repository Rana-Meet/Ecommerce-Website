<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('admin')->check()) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login as administrator.');
        }

        if (!Auth::guard('admin')->user()->is_active) {
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login')
                ->with('error', 'Your admin account is disabled.');
        }

        $response = $next($request);
        if (method_exists($response, 'header')) {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
