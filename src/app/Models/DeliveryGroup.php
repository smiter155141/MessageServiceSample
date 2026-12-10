<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryGroup extends Model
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
        'code',
        'name',
        'description',
        'default_retention_days',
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
            'default_retention_days' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * 取得群組底下的端點關聯資料。
     */
    public function groupEndpoints(): HasMany
    {
        return $this->hasMany(DeliveryGroupEndpoint::class);
    }

    /**
     * 取得此群組建立的訊息。
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}