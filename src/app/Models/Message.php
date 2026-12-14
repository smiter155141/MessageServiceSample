<?php

namespace App\Models;

use App\Enums\MessagePriority;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SystemEnvironment;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasUuidV7;

    /**
     * 可透過批次填入的欄位。
     *
     * uuid、status、retention_days、delete_at 等欄位，
     * 由應用程式建立訊息時統一處理，不直接開放批次填入。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'system_id',
        'delivery_group_id',
        'requested_delivery_group_uuid',
        'environment',
        'message_type',
        'priority',
        'content',
        'scheduled_at',
    ];

    /**
     * 欄位型別轉換。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'environment' => SystemEnvironment::class,
            'message_type' => MessageType::class,
            'priority' => MessagePriority::class,
            'status' => MessageStatus::class,
            'scheduled_at' => 'datetime',
            'retention_days' => 'integer',
            'delete_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * 取得訊息所屬的來源系統。
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }

    /**
     * 取得訊息所屬的傳送群組。
     */
    public function deliveryGroup(): BelongsTo
    {
        return $this->belongsTo(DeliveryGroup::class);
    }

    /**
     * 取得訊息底下的派送任務。
     */
    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class);
    }
}
