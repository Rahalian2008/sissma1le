<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Pastikan pengguna memiliki kewenangan input/edit pada modul Bimbingan Konseling.
     */
    protected function authorizeBkWrite(string $message = 'Akses Ditolak: Anda hanya memiliki izin melihat modul Bimbingan Konseling (mode baca-saja).'): User
    {
        $user = Auth::user();
        if (! $user || ! $user->canManageBk()) {
            abort(403, $message);
        }

        return $user;
    }

    /**
     * Pastikan pengguna berhak menghapus/mereset data sensitif Bimbingan Konseling.
     */
    protected function authorizeBkDelete(string $message = 'Hanya Super Admin, Admin, Koordinator BK, atau Guru BK yang berhak menghapus data ini.'): User
    {
        $user = Auth::user();
        if (! $user || ! $user->canDeleteBkRecords()) {
            abort(403, $message);
        }

        return $user;
    }

    /**
     * Pastikan pengguna adalah pengelola BK atau peserta didik (bukan pemantau baca-saja) saat mengirim respons/pesan.
     */
    protected function authorizeBkParticipantInteraction(string $message = 'Akses Ditolak: Peran pemantau hanya dapat melihat data tanpa mengisi atau mengubah percakapan/asesmen.'): User
    {
        $user = Auth::user();
        if (! $user || (! $user->canManageBk() && ! $user->isStudent())) {
            abort(403, $message);
        }

        return $user;
    }
}
