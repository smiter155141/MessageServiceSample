<?php

namespace App\Models;

use App\Enums\DeliveryTaskStatus;
use App\Enums\MessagePriority;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryTask extends Model
{
    use HasUuidV7;

    /**
     * 可透過批次填入的欄位。
     *
     * uuid、status、attempt_count、next_retry_at 等欄位，
     * 由派送流程負責管理，不直接開放批次填入。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'message_id',
        'delivery_endpoint_id',
        'sequence',
        'total_parts',
        'content',
        'priority',
        'max_attempts',
    ];

    /**
     * 欄位型別轉換。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'total_parts' => 'integer',
            'priority' => MessagePriority::class,
            'status' => DeliveryTaskStatus::class,
            'attempt_count' => 'integer',
            'max_attempts' => 'integer',
            'next_retry_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'last_http_status' => 'integer',
        ];
    }

    /**
     * 取得所屬的原始訊息。
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * 取得負責派送的端點。
     */
    public function deliveryEndpoint(): BelongsTo
    {
        return $this->belongsTo(DeliveryEndpoint::class);
    }

    /**
     * 取得此派送任務的所有嘗試紀錄。
     */
    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(DeliveryAttempt::class);
    }
}
