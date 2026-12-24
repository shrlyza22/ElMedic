<?php
namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PrescriptionPolicy {
    /** Hanya dokter yang menulis resep yang dapat merevisinya. */
    public function update(User $user, Prescription $prescription): Response {
        return $this->isPrescribingDoctor($user, $prescription)
            ? Response::allow()
            : Response::deny(__('Anda tidak berwenang mengubah resep ini.'));
    }

    /** Hanya dokter yang menulis resep yang dapat menghapus drafnya. */
    public function delete(User $user, Prescription $prescription): Response {
        return $this->isPrescribingDoctor($user, $prescription)
            ? Response::allow()
            : Response::deny(__('Anda tidak berwenang menghapus resep ini.'));
    }

    private function isPrescribingDoctor(User $user, Prescription $prescription): bool {
        $prescription->loadMissing('medicalRecord.queue.schedule');
        return $user->role === 'dokter'
            && $prescription->medicalRecord->queue->schedule->doctor_id === $user->id;
    }
}
