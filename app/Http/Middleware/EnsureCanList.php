<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Only the admin and approved sellers may list products.
class EnsureCanList
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->canListProducts()) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'Only approved sellers can list products.');
    }
}
