<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorReview extends Model {
    protected $fillable = ['queue_id', 'rating', 'komentar', 'status_tampil'];

    public function queue() {
        return $this->belongsTo(Queue::class);
    }
}
