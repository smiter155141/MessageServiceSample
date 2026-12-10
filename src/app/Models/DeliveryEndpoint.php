<?php

namespace App\Models;

use App\Enums\DeliveryProvider;
use App\Enums\SystemEnvironment;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryEndpoint extends Model
{
    use HasUuidV7;

    /**
     * 可透過批次填入的欄位。
     *
     * uuid 由 HasUuidV7 自動產生。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'provider',
        'environment',
        'code',
        'name',
        'description',
        'credentials_encrypted',
        'queue_name',
        'rate_limit_count',
        'rate_limit_seconds',
        'concurrency_limit',
        'max_content_length',
        'enabled',
    ];

    /**
     * 欄位型別轉換。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => DeliveryProvider::class,
            'environment' => SystemEnvironment::class,
            'rate_limit_count' => 'integer',
            'rate_limit_seconds' => 'integer',
            'concurrency_limit' => 'integer',
            'max_content_length' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * 取得端點所屬的群組關聯資料。
     */
    public function groupEndpoints(): HasMany
    {
        return $this->hasMany(DeliveryGroupEndpoint::class);
    }

    /**
     * 取得此端點的派送任務。
     */
    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class);
    }
}
