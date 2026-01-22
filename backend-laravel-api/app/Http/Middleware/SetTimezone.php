<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetTimezone
{
    public function handle(Request $request, Closure $next)
    {
        // Set timezone untuk seluruh aplikasi
        date_default_timezone_set('Asia/Jakarta');

        // Set timezone Carbon
        \Carbon\Carbon::setLocale('id');
        \Carbon\Carbon::setToStringFormat('d M Y H:i:s');

        return $next($request);
    }
}
