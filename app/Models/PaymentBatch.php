<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentBatch extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['summary' => 'array', 'finished_at' => 'datetime'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['queued', 'processing'], true);
    }
}
