<?php

namespace App\Services;

use RuntimeException;
use SQLite3;
use Throwable;

class DatabaseBackupService
{
    public function create(string $databasePath, string $directory): string
    {
        if (! is_file($databasePath) || ! is_readable($databasePath)) {
            throw new RuntimeException('Banco de dados indisponível para backup.');
        }
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar o diretório de backups.');
        }

        $name = 'backup-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(8)).'.sqlite';
        $finalPath = $directory.DIRECTORY_SEPARATOR.$name;
        $temporaryPath = $finalPath.'.tmp';
        $handle = fopen($temporaryPath, 'x');
        if ($handle === false) {
            throw new RuntimeException('Não foi possível criar o arquivo de backup.');
        }
        fclose($handle);
        @chmod($temporaryPath, 0600);
        $source = null;
        $destination = null;
        try {
            $source = new SQLite3($databasePath, SQLITE3_OPEN_READONLY);
            $source->enableExceptions(true);
            $source->busyTimeout(5000);
            $destination = new SQLite3($temporaryPath, SQLITE3_OPEN_READWRITE);
            $destination->enableExceptions(true);
            $destination->busyTimeout(5000);
            if (! $source->backup($destination) || $destination->querySingle('PRAGMA integrity_check') !== 'ok') {
                throw new RuntimeException('A verificação do backup falhou.');
            }
            $destination->close();
            $destination = null;
            $source->close();
            $source = null;
            if (! rename($temporaryPath, $finalPath)) {
                throw new RuntimeException('Não foi possível concluir o backup.');
            }
        } catch (Throwable $exception) {
            if ($destination !== null) {
                $destination->close();
            }
            if ($source !== null) {
                $source->close();
            }
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
            throw $exception;
        }

        return $name;
    }
}
