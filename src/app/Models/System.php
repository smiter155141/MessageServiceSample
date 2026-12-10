<?php

namespace App\Models;

use App\Enums\SystemEnvironment;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class System extends Model
{
    use HasUuidV7;

    protected $fillable = [
        'code',
        'name',
        'description',
        'environment',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'environment' => SystemEnvironment::class,
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * 取得來源系統的所有憑證。
     */
    public function credentials(): HasMany
    {
        return $this->hasMany(SystemCredential::class);
    }

    /**
     * 取得來源系統建立的所有訊息。
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
