<?php

namespace App\Services;

use RuntimeException;
use SQLite3;
use Throwable;

class DatabaseRestoreService
{
    public function __construct(private DatabaseBackupService $backups) {}

    public function restore(string $backupPath, string $databasePath, string $backupDirectory): string
    {
        if (! is_file($backupPath) || ! is_readable($backupPath) || ! is_file($databasePath) || realpath($backupPath) === realpath($databasePath)) {
            throw new RuntimeException('Informe um backup diferente do banco atual.');
        }
        $source = new SQLite3($backupPath, SQLITE3_OPEN_READONLY);
        $source->enableExceptions(true);
        $source->busyTimeout(5000);
        $target = null;
        $safetyBackup = null;
        try {
            $source->exec('PRAGMA trusted_schema = OFF');
            if ($source->querySingle('PRAGMA integrity_check') !== 'ok' || $source->querySingle('PRAGMA foreign_key_check') !== null) {
                throw new RuntimeException('O arquivo não passou na verificação de integridade.');
            }
            if ((int) $source->querySingle("SELECT count(*) FROM sqlite_master WHERE type = 'table' AND name = 'migrations'") !== 1) {
                throw new RuntimeException('O arquivo não contém o histórico de migrações da aplicação.');
            }
            $result = $source->query('SELECT migration FROM migrations');
            $migrations = [];
            while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                $migrations[] = $row['migration'];
            }
            $result->finalize();
            $known = array_map(fn ($file) => pathinfo($file, PATHINFO_FILENAME), glob(database_path('migrations/*.php')) ?: []);
            if ($migrations === [] || array_diff($migrations, $known) !== [] || count($migrations) !== count(array_unique($migrations))) {
                throw new RuntimeException('O backup possui migrações incompatíveis com esta aplicação.');
            }
            $safetyBackup = $this->backups->create($databasePath, $backupDirectory);
            $target = new SQLite3($databasePath, SQLITE3_OPEN_READWRITE);
            $target->enableExceptions(true);
            $target->busyTimeout(5000);
            if (! $source->backup($target)) {
                throw new RuntimeException('A restauração do banco falhou.');
            }
            $target->close();
            $target = null;
            $source->close();

            return $safetyBackup;
        } catch (Throwable $exception) {
            if ($target !== null) {
                $target->close();
            }
            $source->close();
            $reason = $exception instanceof RuntimeException ? ' '.$exception->getMessage() : '';
            $suffix = $safetyBackup ? ' Cópia anterior: '.$safetyBackup.'.' : '';
            throw new RuntimeException('Não foi possível restaurar o backup.'.$reason.$suffix, 0, $exception);
        }
    }
}
