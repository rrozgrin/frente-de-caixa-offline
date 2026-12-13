<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Backups</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Backups do banco de dados</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
<p>As cópias ficam em <code>storage/app/private/backups</code>. Para se proteger de falhas do computador, copie o arquivo para outro dispositivo.</p>
<form method="post" action="{{ route('backups.store') }}">@csrf<button type="submit">Criar backup</button></form>
<h2>Restaurar backup</h2>
<p>Esta operação substitui os dados atuais pelos dados do arquivo. Use apenas uma cópia de confiança e feche as outras abas do sistema antes de continuar.</p>
<form class="product-form" method="post" enctype="multipart/form-data" action="{{ route('backups.restore') }}">@csrf
<label class="product-form__field">Arquivo SQLite <input type="file" name="backup" accept=".sqlite,.db,.sqlite3" required></label>
<label><input type="checkbox" name="confirm" value="1" required> Entendo que os dados atuais serão substituídos.</label>
<p><button type="submit">Restaurar backup</button></p>
</form>
<h2>Cópias disponíveis</h2>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Arquivo</th><th scope="col">Ação</th></tr></thead><tbody>@forelse ($backups as $backup)<tr><td>{{ $backup }}</td><td><a class="data-table__icon-action" href="{{ route('backups.download', $backup) }}" title="Baixar backup: {{ $backup }}" aria-label="Baixar backup: {{ $backup }}">@include('table-icon', ['icon' => 'download'])</a></td></tr>@empty<tr><td colspan="2" class="data-table__empty">Nenhum backup criado.</td></tr>@endforelse</tbody></table></div>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
</main>@include('receivables.poll')
</body></html>
