<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

//memastikan halaman khusus pemilik 
// (Laporan Keuangan, Produk & Harga, Kelola Pengguna) hanya bisa dibuka pemilik
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Halaman ini hanya bisa dibuka oleh pemilik.');
        }

        return $next($request);
    }
}
