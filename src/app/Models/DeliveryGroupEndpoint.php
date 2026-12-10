<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryGroupEndpoint extends Model
{
    /**
     * 可透過批次填入的欄位。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'delivery_group_id',
        'delivery_endpoint_id',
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
            'enabled' => 'boolean',
        ];
    }

    /**
     * 取得所屬的傳送群組。
     */
    public function deliveryGroup(): BelongsTo
    {
        return $this->belongsTo(DeliveryGroup::class);
    }

    /**
     * 取得所屬的傳送端點。
     */
    public function deliveryEndpoint(): BelongsTo
    {
        return $this->belongsTo(DeliveryEndpoint::class);
    }
}