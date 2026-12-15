<?php

namespace App\Models;

use App\Enums\CredentialTokenType;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemCredential extends Model
{
    use HasUuidV7;

    /**
     * 可透過批次填入的欄位。
     *
     * token_encrypted 應由應用程式加密後再寫入。
     * uuid 不開放批次填入，由 HasUuidV7 自動產生。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'system_id',
        'name',
        'token_type',
        'token_encrypted',
        'notes',
        'expires_at',
        'last_used_at',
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
            'token_type' => CredentialTokenType::class,
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'enabled' => 'boolean',
        ];
    }

    /**
     * 取得憑證所屬的來源系統。
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }
}
