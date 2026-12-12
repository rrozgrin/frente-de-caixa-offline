<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SqliteConfigurationTest extends TestCase
{
    public function test_file_database_uses_integrity_and_durability_settings(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pos-sqlite-');
        $this->assertNotFalse($path);

        config(['database.connections.sqlite.database' => $path]);
        DB::purge('sqlite');

        try {
            $connection = DB::connection('sqlite');
            $this->assertSame(1, $connection->selectOne('PRAGMA foreign_keys')->foreign_keys);
            $this->assertSame(5000, $connection->selectOne('PRAGMA busy_timeout')->timeout);
            $this->assertSame('wal', $connection->selectOne('PRAGMA journal_mode')->journal_mode);
            $this->assertSame(2, $connection->selectOne('PRAGMA synchronous')->synchronous);
        } finally {
            DB::purge('sqlite');
            foreach ([$path, $path.'-wal', $path.'-shm'] as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }
}
