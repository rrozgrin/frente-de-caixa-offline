<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Backups</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="products">
<h1>Backups do banco de dados</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
<p>As cópias ficam em <code>storage/app/private/backups</code>. Para se proteger de falhas do computador, copie o arquivo para outro dispositivo.</p>
<form method="post" action="{{ route('backups.store') }}">@csrf<button type="submit">Criar backup</button></form>
<h2>Cópias disponíveis</h2>
<ul>@forelse ($backups as $backup)<li>{{ $backup }} — <a href="{{ route('backups.download', $backup) }}">Baixar backup</a></li>@empty<li>Nenhum backup criado.</li>@endforelse</ul>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
</main></body></html>
