<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function index(): View
    {
        $directory = storage_path('app/private/backups');
        $files = glob($directory.DIRECTORY_SEPARATOR.'backup-*.sqlite') ?: [];
        rsort($files);

        return view('backups.index', ['backups' => array_map('basename', $files)]);
    }

    public function store(DatabaseBackupService $backups): RedirectResponse
    {
        try {
            if (DB::connection()->getDriverName() !== 'sqlite') {
                throw new \RuntimeException('Conexão de banco incompatível.');
            }
            $name = $backups->create(DB::connection()->getDatabaseName(), storage_path('app/private/backups'));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('backups.index')->withErrors(['backup' => 'Não foi possível criar o backup. Verifique o espaço e as permissões do disco.']);
        }

        return redirect()->route('backups.index')->with('status', 'Backup criado: '.$name);
    }
}
