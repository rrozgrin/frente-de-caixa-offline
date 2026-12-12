<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function index(): View
    {
        $directory = storage_path('app/private/backups');
        $files = array_filter(glob($directory.DIRECTORY_SEPARATOR.'backup-*.sqlite') ?: [], fn ($file) => ! is_link($file) && is_file($file) && preg_match('/^backup-\d{8}-\d{6}-[a-f0-9]{16}\.sqlite$/D', basename($file)));
        rsort($files);

        return view('backups.index', ['backups' => array_map('basename', $files)]);
    }

    public function download(string $name): BinaryFileResponse
    {
        abort_unless(preg_match('/^backup-\d{8}-\d{6}-[a-f0-9]{16}\.sqlite$/D', $name), 404);
        $file = storage_path('app/private/backups'.DIRECTORY_SEPARATOR.$name);
        abort_unless(is_file($file) && ! is_link($file) && is_readable($file), 404);

        return response()->download($file, $name, ['Content-Type' => 'application/vnd.sqlite3', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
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
