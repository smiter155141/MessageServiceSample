<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 確認測試資料庫可以成功執行 Migration。
     */
    public function test_database_migrations_can_run(): void
    {
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_070427_create_systems_table',
        ]);

        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_084457_create_delivery_tasks_table',
        ]);
    }
}
