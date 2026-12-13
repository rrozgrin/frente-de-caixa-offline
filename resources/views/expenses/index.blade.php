<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Despesas</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Despesas gerais</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
<p><a href="{{ route('expenses.create') }}">Registrar despesa</a> | <a href="{{ url('/') }}">Voltar ao início</a></p>
<ul class="products__list">
@forelse ($expenses as $expense)
<li class="products__item"><a href="{{ route('expenses.edit', $expense) }}">{{ $expense->description }}</a> — {{ \Carbon\CarbonImmutable::parse($expense->expense_date)->format('d/m/Y') }} — R$ {{ number_format(intdiv($expense->amount_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($expense->amount_cents % 100), 2, '0', STR_PAD_LEFT) }} — {{ $expense->paid_on ? 'Paga em '.\Carbon\CarbonImmutable::parse($expense->paid_on)->format('d/m/Y').' ('.$expense->payment_method_name.')' : 'Pendente' }} @if ($expense->notes) — {{ $expense->notes }} @endif</li>
@empty <li>Nenhuma despesa registrada.</li> @endforelse
</ul>
<nav aria-label="Páginas de despesas">@if ($expenses->previousPageUrl()) <a href="{{ $expenses->previousPageUrl() }}">Anterior</a> @endif @if ($expenses->nextPageUrl()) <a href="{{ $expenses->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
