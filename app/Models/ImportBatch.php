<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'file_name', 'report_date', 'status', 'rows_total', 'rows_inserted', 'rows_updated',
        'rows_status_changed', 'rows_missing', 'summary', 'error', 'stored_path', 'uploaded_by', 'finished_at',
    ];

    protected $casts = ['report_date' => 'date', 'summary' => 'array', 'finished_at' => 'datetime'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['queued', 'processing'], true);
    }
}
