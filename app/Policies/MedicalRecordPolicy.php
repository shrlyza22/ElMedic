<?php
namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MedicalRecordPolicy {
    /** Rekam medis hanya dapat dilihat oleh mahasiswa pemiliknya dan dokter yang memeriksa. */
    public function view(User $user, MedicalRecord $record): Response {
        return $this->isOwner($user, $record) || $this->isTreatingDoctor($user, $record)
            ? Response::allow()
            : Response::deny(__('Anda tidak berwenang melihat rekam medis ini.'));
    }

    /** Hanya dokter yang memeriksa yang dapat mengubah diagnosis dan tindakan. */
    public function update(User $user, MedicalRecord $record): Response {
        return $this->isTreatingDoctor($user, $record)
            ? Response::allow()
            : Response::deny(__('Anda tidak berwenang mengubah rekam medis ini.'));
    }

    /** PDF resep hanya untuk pemilik rekam medis, dan hanya jika ada resep yang sudah dikonfirmasi. */
    public function downloadPrescription(User $user, MedicalRecord $record): Response {
        if (!$this->isOwner($user, $record)) {
            return Response::deny(__('Rekam medis ini bukan milik Anda.'));
        }

        return $record->prescriptions()->where('status_tampil', true)->exists()
            ? Response::allow()
            : Response::deny(__('Belum ada resep yang dikonfirmasi untuk kunjungan ini.'));
    }

    private function isOwner(User $user, MedicalRecord $record): bool {
        $record->loadMissing('queue');
        return $user->role === 'mahasiswa' && $record->queue->user_id === $user->id;
    }

    private function isTreatingDoctor(User $user, MedicalRecord $record): bool {
        $record->loadMissing('queue.schedule');
        return $user->role === 'dokter' && $record->queue->schedule->doctor_id === $user->id;
    }
}
