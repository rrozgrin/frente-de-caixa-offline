<?php

use App\Services\OfflineUpdateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('update:package {version} {private-key} {output}', function (OfflineUpdateService $updates): int {
    try {
        $updates->create($this->argument('version'), $this->argument('private-key'), $this->argument('output'));
        $this->info('Pacote assinado criado.');

        return 0;
    } catch (Exception $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Gerar o ZIP assinado de uma nova versão');

Artisan::command('update:verify {package}', function (OfflineUpdateService $updates): int {
    try {
        $this->info('Pacote verificado. Versão '.$updates->verify($this->argument('package')).'.');

        return 0;
    } catch (Exception $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Conferir origem, versão e integridade de um pacote offline');

Artisan::command('update:prepare {package} {destination} {--pdv-fechado}', function (OfflineUpdateService $updates): int {
    if (! $this->option('pdv-fechado')) {
        $this->error('Encerre o servidor do PDV antes de preparar a versão e confirme com --pdv-fechado.');

        return 1;
    }
    try {
        $version = $updates->prepare($this->argument('package'), $this->argument('destination'));
        $this->info("Versão {$version} preparada. Inicie o PDV na pasta de destino.");

        return 0;
    } catch (Exception $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Preparar uma instalação offline com uma cópia migrada do banco');
