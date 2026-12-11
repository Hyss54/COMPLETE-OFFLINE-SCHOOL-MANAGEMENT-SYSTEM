<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestoreLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['backup_log_id', 'source_path', 'pre_restore_backup_path', 'status', 'notes', 'restored_by', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function backup(): BelongsTo { return $this->belongsTo(BackupLog::class, 'backup_log_id'); }
    public function restorer(): BelongsTo { return $this->belongsTo(User::class, 'restored_by'); }
}
