<?php

namespace App\Services;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use RuntimeException;
use SQLite3;
use Symfony\Component\Process\Process;
use ZipArchive;

class OfflineUpdateService
{
    private const ROOT_FILES = ['artisan', 'composer.json', 'composer.lock', 'public/.htaccess'];

    private const DIRECTORIES = ['app', 'bootstrap', 'config', 'database/migrations', 'public', 'resources', 'routes', 'vendor'];

    private const REQUIRED = ['artisan', 'bootstrap/app.php', 'public/index.php', 'vendor/autoload.php', 'composer.lock'];

    private const MAX_BYTES = 268435456;

    public function __construct(private DatabaseBackupService $backups) {}

    public function version(): string
    {
        $path = base_path('.release-version');

        return is_file($path) ? trim(File::get($path)) : '0.0.0';
    }

    public function create(string $version, string $keyPath, string $output): void
    {
        $this->checkVersion($version);
        $key = openssl_pkey_get_private(File::get($keyPath));
        if ($key === false) {
            throw new RuntimeException('Chave privada inválida.');
        }

        $files = [];
        $paths = self::ROOT_FILES;
        foreach (self::DIRECTORIES as $directory) {
            foreach (File::allFiles(base_path($directory)) as $file) {
                $paths[] = $directory.'/'.str_replace('\\', '/', $file->getRelativePathname());
            }
        }
        foreach (array_unique($paths) as $path) {
            if (! $this->allowed($path) || ! is_file(base_path($path)) || realpath(base_path($path)) !== base_path(str_replace('/', DIRECTORY_SEPARATOR, $path))) {
                continue;
            }
            if (realpath($keyPath) === realpath(base_path($path))) {
                throw new RuntimeException('Guarde a chave privada fora dos diretórios empacotados.');
            }
            $files[$path] = hash_file('sha256', base_path($path));
        }

        $manifest = json_encode(['app' => 'lasaltenita', 'version' => $version, 'files' => $files], JSON_THROW_ON_ERROR);
        if (! openssl_sign($manifest, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Não foi possível assinar o pacote.');
        }

        $zip = new ZipArchive;
        if ($zip->open($output, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Use um caminho de saída novo para o pacote.');
        }
        try {
            if (! $zip->addFromString('manifest.json', $manifest) || ! $zip->addFromString('manifest.sig', $signature)) {
                throw new RuntimeException('Não foi possível gravar a assinatura.');
            }
            foreach ($files as $path => $hash) {
                if (! $zip->addFile(base_path($path), $path)) {
                    throw new RuntimeException('Não foi possível incluir '.$path.'.');
                }
            }
        } finally {
            if (! $zip->close()) {
                throw new RuntimeException('Não foi possível gravar o pacote.');
            }
        }
    }

    public function verify(string $package): string
    {
        return $this->inspect($package);
    }

    public function prepare(string $package, string $destination): string
    {
        $parent = realpath(dirname($destination));
        $name = basename($destination);
        if ($parent === false || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/', $name)) {
            throw new RuntimeException('Informe um diretório novo com um nome simples, dentro de uma pasta existente.');
        }
        $destination = $parent.DIRECTORY_SEPARATOR.$name;
        $current = rtrim(strtolower(str_replace('\\', '/', (string) realpath(base_path()))), '/').'/';
        if (str_starts_with(strtolower(str_replace('\\', '/', $destination)).'/', $current)) {
            throw new RuntimeException('Escolha um destino fora da instalação atual.');
        }
        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('O diretório de destino já existe.');
        }
        $source = config('database.connections.sqlite.database');
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.url') || ! is_string($source) || ! is_file($source)) {
            throw new RuntimeException('A preparação requer um banco SQLite local em arquivo.');
        }

        $stage = $parent.DIRECTORY_SEPARATOR.'.lasaltenita-update-'.bin2hex(random_bytes(12));
        if (! mkdir($stage, 0700)) {
            throw new RuntimeException('Não foi possível preparar o diretório temporário.');
        }

        try {
            $version = $this->inspect($package, $stage);
            $backup = $this->backups->create($source, $stage.'/database');
            $database = $stage.'/database/database.sqlite';
            if (! rename($stage.'/database/'.$backup, $database)) {
                throw new RuntimeException('Não foi possível preparar a cópia do banco.');
            }
            $this->checkMigrations($stage, $database);
            foreach (['bootstrap/cache', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
                File::ensureDirectoryExists($stage.'/'.$directory, 0700);
            }
            if (File::put($stage.'/.release-version', $version."\n") !== strlen($version) + 1) {
                throw new RuntimeException('Não foi possível registrar a nova versão.');
            }
            if (! File::copy($this->publicKeyPath(), $stage.'/storage/app/private/update-public.pem')) {
                throw new RuntimeException('Não foi possível copiar a chave pública.');
            }
            $environment = File::get(app()->environmentFilePath());
            $this->writeEnvironment($stage, $environment, $database);

            $migration = new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], $stage, [
                'APP_ENV' => false,
                'APP_CONFIG_CACHE' => false,
                'APP_SERVICES_CACHE' => false,
                'APP_PACKAGES_CACHE' => false,
                'APP_ROUTES_CACHE' => false,
                'APP_EVENTS_CACHE' => false,
                'LARAVEL_STORAGE_PATH' => $stage.'/storage',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $database,
                'DB_URL' => '',
            ], timeout: 120);
            $migration->run();
            if (! $migration->isSuccessful()) {
                throw new RuntimeException('As migrações falharam na cópia. Verifique os requisitos da versão antes de tentar novamente.');
            }
            $this->writeEnvironment($stage, $environment, $destination.'/database/database.sqlite');
            if (file_exists($destination) || is_link($destination) || ! rename($stage, $destination)) {
                throw new RuntimeException('Não foi possível concluir o diretório da nova versão.');
            }

            return $version;
        } finally {
            if (is_dir($stage)) {
                File::deleteDirectory($stage);
            }
        }
    }

    private function inspect(string $package, ?string $stage = null): string
    {
        $zip = new ZipArchive;
        if (! is_file($package) || filesize($package) > self::MAX_BYTES || $zip->open($package, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Pacote ZIP inválido ou maior que 256 MB.');
        }
        try {
            $manifest = $zip->getFromName('manifest.json', 4 * 1024 * 1024);
            $signature = $zip->getFromName('manifest.sig', 8192);
            if (! is_file($this->publicKeyPath())) {
                throw new RuntimeException('Instale a chave pública confiável no computador do PDV.');
            }
            $key = openssl_pkey_get_public(File::get($this->publicKeyPath()));
            if ($manifest === false || $signature === false || $key === false || openssl_verify($manifest, $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
                throw new RuntimeException('A assinatura do pacote não é válida.');
            }

            $data = json_decode($manifest, true, 512, JSON_THROW_ON_ERROR);
            if (($data['app'] ?? null) !== 'lasaltenita' || ! is_string($data['version'] ?? null) || ! is_array($data['files'] ?? null)) {
                throw new RuntimeException('O pacote não é uma atualização da La Salteñita.');
            }
            $this->checkVersion($data['version']);
            $files = $data['files'];
            if (array_diff(self::REQUIRED, array_keys($files)) !== [] || $zip->numFiles !== count($files) + 2) {
                throw new RuntimeException('O pacote está incompleto ou contém arquivos extras.');
            }

            $size = 0;
            $seen = [];
            foreach ($files as $path => $hash) {
                if (! is_string($path) || ! $this->allowed($path) || isset($seen[strtolower($path)])) {
                    throw new RuntimeException('O pacote contém um caminho inválido ou duplicado.');
                }
                $seen[strtolower($path)] = true;
                $stat = $zip->statName($path);
                if ($stat === false || ($size += $stat['size']) > self::MAX_BYTES) {
                    throw new RuntimeException('O pacote está incompleto ou excede o limite descompactado.');
                }
                $this->checkFile($zip, $path, $hash, $stat['size'], $stage);
            }

            return $data['version'];
        } finally {
            $zip->close();
        }
    }

    private function checkFile(ZipArchive $zip, string $path, mixed $hash, int $size, ?string $stage): void
    {
        $input = $zip->getStream($path);
        if ($input === false) {
            throw new RuntimeException('Não foi possível ler um arquivo do pacote.');
        }

        $output = null;
        try {
            if ($stage !== null) {
                $target = $stage.'/'.$path;
                File::ensureDirectoryExists(dirname($target), 0700);
                $output = fopen($target, 'xb');
                if ($output === false) {
                    throw new RuntimeException('Não foi possível preparar '.$path.'.');
                }
            }
            $context = hash_init('sha256');
            $bytes = 0;
            while (! feof($input)) {
                $chunk = fread($input, 65536);
                if ($chunk === false || ($chunk === '' && ! feof($input))
                    || ($bytes += strlen($chunk)) > $size
                    || ($output !== null && fwrite($output, $chunk) !== strlen($chunk))) {
                    throw new RuntimeException('Falha na leitura ou gravação de um arquivo do pacote.');
                }
                hash_update($context, $chunk);
            }
            if ($bytes !== $size || ! is_string($hash) || ! hash_equals($hash, hash_final($context))) {
                throw new RuntimeException('Um arquivo do pacote foi alterado.');
            }
        } finally {
            fclose($input);
            if (is_resource($output)) {
                fclose($output);
            }
        }
    }

    private function checkMigrations(string $stage, string $database): void
    {
        $copy = new SQLite3($database, SQLITE3_OPEN_READONLY);
        $copy->enableExceptions(true);
        try {
            $result = $copy->query('SELECT migration FROM migrations');
            while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                $migration = $row['migration'];
                if (basename($migration) !== $migration || ! is_file($stage.'/database/migrations/'.$migration.'.php')) {
                    throw new RuntimeException('A versão não inclui todas as migrações do banco atual.');
                }
            }
            $result->finalize();
        } finally {
            $copy->close();
        }
    }

    private function allowed(string $path): bool
    {
        if (in_array($path, self::ROOT_FILES, true)) {
            return true;
        }
        if (! preg_match('~\A[a-zA-Z0-9_@+.,= -]+(?:/[a-zA-Z0-9_@+.,= -]+)+\z~', $path)
            || preg_match('~(?:^|/)(?:\.|[^/]*[. ](?:/|$)|(?:aux|con|nul|prn|com[0-9]|lpt[0-9])(?:[./]|$))~i', $path)
            || str_starts_with($path, 'bootstrap/cache/')
            || str_starts_with($path, 'public/storage/')
            || $path === 'public/hot') {
            return false;
        }
        foreach (self::DIRECTORIES as $directory) {
            if (str_starts_with($path, $directory.'/')) {
                return true;
            }
        }

        return false;
    }

    private function checkVersion(string $version): void
    {
        if (! preg_match('/\A(?:0|[1-9][0-9]{0,5})(?:\.(?:0|[1-9][0-9]{0,5})){2}\z/', $version)
            || ! version_compare($version, $this->version(), '>')) {
            throw new RuntimeException('Informe uma versão X.Y.Z superior à instalada.');
        }
    }

    private function writeEnvironment(string $directory, string $environment, string $database): void
    {
        $database = str_replace(DIRECTORY_SEPARATOR, '/', $database);
        if (strpbrk($database, "\"\$\r\n\\") !== false) {
            throw new RuntimeException('O caminho do destino contém caracteres incompatíveis com o arquivo .env.');
        }
        $environment .= "\nDB_CONNECTION=sqlite\nDB_URL=\nDB_DATABASE=\"{$database}\"\n";
        $values = Dotenv::parse($environment);
        if (($values['DB_DATABASE'] ?? null) !== $database || ($values['DB_CONNECTION'] ?? null) !== 'sqlite' || ! empty($values['DB_URL'])) {
            throw new RuntimeException('Não foi possível configurar o banco da nova versão.');
        }
        $path = $directory.'/.env';
        if (File::put($path, $environment) !== strlen($environment)) {
            throw new RuntimeException('Não foi possível copiar a configuração local.');
        }
        chmod($path, 0600);
    }

    public function publicKeyPath(): string
    {
        return storage_path('app/private/update-public.pem');
    }
}
