<?php

namespace App\Models;

use App\Enums\DeliveryAttemptStatus;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAttempt extends Model
{
    use HasUuidV7;

    protected $fillable = [
        'delivery_task_id',
        'attempt_no',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_no' => 'integer',
            'status' => DeliveryAttemptStatus::class,
            'http_status' => 'integer',
            'response' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function deliveryTask(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class);
    }
}
