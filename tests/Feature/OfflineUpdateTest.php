<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use SQLite3;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use ZipArchive;

class OfflineUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_package_prepares_a_separate_installation_with_the_existing_data(): void
    {
        $directory = sys_get_temp_dir().'/lasaltenita-update-test-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($directory.'/storage/app/private', 0700);
        $this->app->useStoragePath($directory.'/storage');
        $this->app->useEnvironmentPath($directory);
        File::put($directory.'/.env', "APP_NAME=PDV\nDB_DATABASE=\"old-database.sqlite\"\n");

        try {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $privateKey);
            File::put($directory.'/private.pem', $privateKey);
            File::put($directory.'/storage/app/private/update-public.pem', openssl_pkey_get_details($key)['key']);
            // The suite uses an in-memory database. A separate process creates the file used by the installer.
            $source = $directory.'/source.sqlite';
            touch($source);
            $migration = '2026_12_13_221444_allow_expense_payment_reversals';
            $paths = array_filter(glob(database_path('migrations/*.php')), fn (string $path): bool => basename($path) !== $migration.'.php');
            $options = array_map(fn (string $path): string => '--path='.$path, $paths);
            $migrate = new Process([PHP_BINARY, base_path('artisan'), 'migrate', '--force', '--no-interaction', '--realpath', ...$options], base_path(), [
                'APP_ENV' => false,
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $source,
                'DB_URL' => '',
            ]);
            $migrate->mustRun();
            $product = Product::factory()->make(['name' => 'Empanada do teste']);
            config(['database.connections.update_source' => array_replace(config('database.connections.sqlite'), ['database' => $source])]);
            $product->setConnection('update_source')->save();
            DB::disconnect('update_source');
            config(['database.connections.sqlite.database' => $source]);

            $package = $directory.'/update.zip';
            $destination = $directory.'/new-release';
            $version = '999999.0.0';
            $this->artisan('update:package', ['version' => $version, 'private-key' => $directory.'/private.pem', 'output' => $package])->assertSuccessful();
            $this->artisan('update:verify', ['package' => $package])->assertSuccessful();
            $this->get(route('updates.index'))->assertOk()->assertSee('Chave pública cadastrada.');

            $arguments = ['package' => $package, 'destination' => $destination];
            $this->artisan('update:prepare', $arguments)->assertFailed();
            $this->assertDirectoryDoesNotExist($destination);
            $this->artisan('update:prepare', $arguments + ['--pdv-fechado' => true])->assertSuccessful();

            $this->assertSame($version, trim(File::get($destination.'/.release-version')));
            $this->assertStringContainsString($destination.'/database/database.sqlite', File::get($destination.'/.env'));
            $copy = new SQLite3($destination.'/database/database.sqlite', SQLITE3_OPEN_READONLY);
            $this->assertSame('Empanada do teste', $copy->querySingle('SELECT name FROM products'));
            $this->assertSame($migration, $copy->querySingle("SELECT migration FROM migrations WHERE migration LIKE '%allow_expense_payment_reversals'"));
            $copy->close();
            $original = new SQLite3($source, SQLITE3_OPEN_READONLY);
            $this->assertNull($original->querySingle("SELECT migration FROM migrations WHERE migration LIKE '%allow_expense_payment_reversals'"));
            $original->close();

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($package));
            $this->assertFalse($zip->locateName('.env'));
            $this->assertFalse($zip->locateName('database/database.sqlite'));
            $zip->addFromString('routes/web.php', 'arquivo adulterado');
            $zip->close();

            $this->artisan('update:verify', ['package' => $package])->expectsOutput('Um arquivo do pacote foi alterado.')->assertFailed();
            $this->artisan('update:prepare', ['package' => $package, 'destination' => $directory.'/tampered', '--pdv-fechado' => true])->assertFailed();
            $this->assertDirectoryDoesNotExist($directory.'/tampered');
        } finally {
            config(['database.connections.sqlite.database' => ':memory:']);
            File::deleteDirectory($directory);
        }
    }
}
