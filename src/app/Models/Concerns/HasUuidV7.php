<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * 使用 Laravel 內建機制，自動產生 UUID V7。
 *
 * 目前資料表使用自增整數 id 作為主鍵，
 * 並使用 uuid 欄位作為公開識別碼。
 *
 * HasUuids 預設會將 UUID 套用於主鍵，
 * 因此透過 uniqueIds() 指定只對 uuid 欄位產生 UUID，
 * 保留 id 原本的 AUTO_INCREMENT 行為。
 *
 * 未來若要更改 UUID 欄位名稱，
 * 只需要修改 uniqueIds() 回傳的欄位名稱，
 * 並同步修改對應資料表的欄位名稱。
 */
trait HasUuidV7
{
    use HasUuids;

    /**
     * 指定需要自動產生 UUID V7 的欄位。
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        // 假設未來想將 uuid 改成 public_id，只要改成 return ['public_id']; 即可。
        return ['uuid'];
    }
}