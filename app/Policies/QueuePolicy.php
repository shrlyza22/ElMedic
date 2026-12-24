<?php
namespace App\Policies;

use App\Models\Queue;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class QueuePolicy {
    /** Mahasiswa hanya dapat membatalkan antrean miliknya sendiri. */
    public function cancel(User $user, Queue $queue): Response {
        return $user->role === 'mahasiswa' && $queue->user_id === $user->id
            ? Response::allow()
            : Response::deny(__('Antrean ini bukan milik Anda.'));
    }

    /** Ulasan hanya untuk kunjungan milik sendiri yang sudah selesai. */
    public function review(User $user, Queue $queue): Response {
        return $user->role === 'mahasiswa' && $queue->user_id === $user->id && $queue->status === 'SELESAI'
            ? Response::allow()
            : Response::deny(__('Ulasan hanya dapat diberikan untuk kunjungan Anda yang sudah selesai.'));
    }

    /** Dokter hanya dapat memeriksa antrean pada sesi praktiknya sendiri. */
    public function examine(User $user, Queue $queue): Response {
        $queue->loadMissing('schedule');

        return $user->role === 'dokter' && $queue->schedule->doctor_id === $user->id
            ? Response::allow()
            : Response::deny(__('Anda tidak berwenang mengakses antrean dokter lain.'));
    }
}
