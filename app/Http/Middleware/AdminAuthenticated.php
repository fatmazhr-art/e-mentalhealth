<?php

namespace App\Http\Middleware;

use App\Helpers\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticated
{
    /**
     * Pastikan pengguna sudah login sebagai admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin_logged_in')) {

            AuditLogger::log(
                'guest',
                'UNAUTHORIZED_ACCESS',
                $request->route()?->getName() ?? $request->path(),
                'FAILED',
                [
                    'method' => $request->method(),
                    'reason' => 'Admin session tidak ditemukan',
                ]
            );

            return redirect()->route('admin.login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        return $next($request);
    }
}
