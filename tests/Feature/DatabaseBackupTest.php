<?php

namespace Tests\Feature;

use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\File;
use RuntimeException;
use SQLite3;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/pos-backup-test-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_backup_captures_wal_data_and_can_be_opened_as_a_restored_copy(): void
    {
        $sourcePath = $this->directory.'/source.sqlite';
        $source = new SQLite3($sourcePath);
        $source->enableExceptions(true);
        $source->exec('PRAGMA journal_mode=WAL');
        $source->exec('CREATE TABLE products (name TEXT NOT NULL)');
        $source->exec("INSERT INTO products (name) VALUES ('Carne')");
        $backupDirectory = $this->directory.'/backups';
        $service = app(DatabaseBackupService::class);
        $first = $service->create($sourcePath, $backupDirectory);
        $source->exec("INSERT INTO products (name) VALUES ('Queijo')");
        $second = $service->create($sourcePath, $backupDirectory);
        $this->assertNotSame($first, $second);
        $restoredPath = $this->directory.'/restored.sqlite';
        $this->assertTrue(copy($backupDirectory.'/'.$first, $restoredPath));
        $restored = new SQLite3($restoredPath, SQLITE3_OPEN_READONLY);
        $this->assertSame('ok', $restored->querySingle('PRAGMA integrity_check'));
        $this->assertSame(1, $restored->querySingle('SELECT COUNT(*) FROM products'));
        $this->assertSame('Carne', $restored->querySingle('SELECT name FROM products'));
        $restored->close();
        $newer = new SQLite3($backupDirectory.'/'.$second, SQLITE3_OPEN_READONLY);
        $this->assertSame(2, $newer->querySingle('SELECT COUNT(*) FROM products'));
        $newer->close();
        $source->close();
    }

    public function test_missing_database_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        app(DatabaseBackupService::class)->create($this->directory.'/missing.sqlite', $this->directory.'/backups');
    }

    public function test_invalid_database_does_not_leave_a_completed_backup(): void
    {
        $path = $this->directory.'/invalid.sqlite';
        file_put_contents($path, 'invalid sqlite content');
        try {
            app(DatabaseBackupService::class)->create($path, $this->directory.'/backups');
            $this->fail('O banco inválido deveria ser rejeitado.');
        } catch (\Exception $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }
        $this->assertSame([], glob($this->directory.'/backups/*'));
    }

    public function test_only_named_backup_files_can_be_downloaded(): void
    {
        $this->app->useStoragePath($this->directory);
        $source = new SQLite3($this->directory.'/source.sqlite');
        $source->exec('CREATE TABLE example (id INTEGER)');
        $source->close();
        $name = app(DatabaseBackupService::class)->create($this->directory.'/source.sqlite', $this->directory.'/app/private/backups');
        $this->get(route('backups.index'))->assertOk()->assertSee($name)->assertSee(route('backups.download', $name));
        $this->get(route('backups.download', $name))->assertOk()->assertDownload($name)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('backups.download', 'source.sqlite'))->assertNotFound();
        $this->get(route('backups.download', 'backup-20260101-010101-aaaaaaaaaaaaaaaa.sqlite'))->assertNotFound();
        $linkName = 'backup-20260101-010101-bbbbbbbbbbbbbbbb.sqlite';
        if (PHP_OS_FAMILY !== 'Windows' && symlink($this->directory.'/source.sqlite', $this->directory.'/app/private/backups/'.$linkName)) {
            $this->get(route('backups.download', $linkName))->assertNotFound();
            $this->get(route('backups.index'))->assertDontSee($linkName);
        }
    }
}
