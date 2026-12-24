<?php
namespace App\Policies;

use App\Models\SickNote;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SickNotePolicy {
    /** SKS hanya dapat diunduh pemiliknya, dan hanya setelah diterbitkan resepsionis. */
    public function download(User $user, SickNote $sickNote): Response {
        $sickNote->loadMissing('medicalRecord.queue');

        return $user->role === 'mahasiswa'
            && $sickNote->medicalRecord->queue->user_id === $user->id
            && $sickNote->status === 'DITERBITKAN'
            ? Response::allow()
            : Response::deny(__('SKS belum diterbitkan atau bukan milik Anda.'));
    }
}
