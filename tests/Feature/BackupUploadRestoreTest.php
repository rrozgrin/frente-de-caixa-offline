<?php

namespace Tests\Feature;

use App\Services\DatabaseBackupService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupUploadRestoreTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/pos-upload-test-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        $this->app->useStoragePath($this->directory);
        $path = $this->directory.'/application.sqlite';
        touch($path);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $path, 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_upload_restores_data_and_keeps_a_copy_of_the_previous_database(): void
    {
        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();
        DB::table('products')->insert(['name' => 'Antigo', 'price_cents' => 100, 'active' => true, 'display_order' => 0, 'stock_quantity' => 0]);
        $name = app(DatabaseBackupService::class)->create($this->directory.'/application.sqlite', $this->directory.'/input');
        DB::table('products')->insert(['name' => 'Atual', 'price_cents' => 100, 'active' => true, 'display_order' => 0, 'stock_quantity' => 0]);
        $upload = UploadedFile::fake()->createWithContent('backup.sqlite', file_get_contents($this->directory.'/input/'.$name));
        $this->post(route('backups.restore'), ['backup' => $upload, 'confirm' => '1'])->assertRedirect(route('backups.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['name' => 'Antigo']);
        $this->assertDatabaseMissing('products', ['name' => 'Atual']);
        $files = glob($this->directory.'/app/private/backups/backup-*.sqlite');
        $this->assertCount(1, $files);
        $previous = new \SQLite3($files[0], SQLITE3_OPEN_READONLY);
        $this->assertSame(1, $previous->querySingle("SELECT COUNT(*) FROM products WHERE name = 'Atual'"));
        $previous->close();
    }

    public function test_invalid_upload_and_missing_confirmation_do_not_replace_the_database(): void
    {
        DB::table('products')->insert(['name' => 'Atual', 'price_cents' => 100, 'active' => true, 'display_order' => 0, 'stock_quantity' => 0]);
        $this->post(route('backups.restore'), ['backup' => UploadedFile::fake()->createWithContent('invalid.sqlite', 'invalid'), 'confirm' => '1'])->assertSessionHasErrors('restore');
        $this->post(route('backups.restore'), ['backup' => UploadedFile::fake()->createWithContent('invalid.sqlite', 'invalid')])->assertSessionHasErrors('confirm');
        $this->assertDatabaseHas('products', ['name' => 'Atual']);
        $this->assertSame([], glob($this->directory.'/app/private/backups/backup-*.sqlite'));
    }

    public function test_other_requests_are_unavailable_while_restore_lock_is_held(): void
    {
        mkdir($this->directory.'/framework', 0700, true);
        $lock = fopen($this->directory.'/framework/database-access.lock', 'c');
        $this->assertTrue(flock($lock, LOCK_EX | LOCK_NB));
        try {
            $this->get('/')->assertStatus(503);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        $this->get('/')->assertOk();
    }

    public function test_backup_with_unknown_migrations_is_rejected(): void
    {
        $name = app(DatabaseBackupService::class)->create($this->directory.'/application.sqlite', $this->directory.'/input');
        $source = new \SQLite3($this->directory.'/input/'.$name);
        $source->exec("INSERT INTO migrations (migration, batch) VALUES ('unknown_future_migration', 99)");
        $source->close();
        $upload = UploadedFile::fake()->createWithContent('backup.sqlite', file_get_contents($this->directory.'/input/'.$name));

        $this->post(route('backups.restore'), ['backup' => $upload, 'confirm' => '1'])->assertSessionHasErrors('restore');
        $this->assertDatabaseMissing('migrations', ['migration' => 'unknown_future_migration']);
        $this->assertSame([], glob($this->directory.'/app/private/backups/backup-*.sqlite'));
    }

    public function test_older_backup_is_migrated_after_restore(): void
    {
        Schema::drop('cash_movements');
        DB::table('migrations')->where('migration', '2026_12_12_195325_create_cash_movements_table')->delete();
        $name = app(DatabaseBackupService::class)->create($this->directory.'/application.sqlite', $this->directory.'/input');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $upload = UploadedFile::fake()->createWithContent('backup.sqlite', file_get_contents($this->directory.'/input/'.$name));

        $this->post(route('backups.restore'), ['backup' => $upload, 'confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Schema::hasTable('cash_movements'));
        $this->assertDatabaseHas('migrations', ['migration' => '2026_12_12_195325_create_cash_movements_table']);
    }
}
