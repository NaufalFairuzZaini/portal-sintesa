<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul internal dinas (telebulk, aset, e-surat, arsip, jadwal) hanya untuk
 * staf (superadmin/admin bidang). Akun IKM hanya memakai pengaduan.
 * Sebelumnya menu memang disembunyikan dari IKM, tetapi URL-nya tetap bisa
 * dibuka langsung oleh akun IKM yang login.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !in_array($user->role, ['superadmin', 'admin'], true)) {
            abort(403, 'Akses Ditolak! Modul ini khusus staf dinas.');
        }

        return $next($request);
    }
}
