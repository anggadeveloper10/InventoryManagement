<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SignedIn
{
    public function handle(Request $request, Closure $next)
    {
        return session()->has('token') ? $next($request) : redirect()->route('login');
    }
}
