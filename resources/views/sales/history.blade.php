<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Histórico de vendas</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Histórico de vendas</h1>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
@if ($errors->any()) <div role="alert"><p>Confira o período e o número informado.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="get" action="{{ route('sale-history.index') }}">
<label class="product-form__field">Data inicial <input type="date" name="start" value="{{ request('start') }}"></label>
<label class="product-form__field">Data final <input type="date" name="end" value="{{ request('end') }}"></label>
<label class="product-form__field">Número da venda <input type="number" name="number" min="1" value="{{ request('number') }}"></label>
<button type="submit">Buscar</button> <a href="{{ route('sale-history.index') }}">Limpar filtros</a>
</form>
<p>As datas usam o horário de {{ $timezone }}. O filtro considera a data de finalização ou cancelamento.</p>
<p><strong>Total das vendas finalizadas nos resultados: R$ {{ number_format(intdiv($total, 100), 0, ',', '.') }},{{ str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT) }}</strong></p>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Venda</th><th scope="col">Situação</th><th scope="col">Data e hora</th><th scope="col">Total</th></tr></thead><tbody>
@forelse ($sales as $sale)
<tr><td><a class="data-table__name" href="{{ route('sale-history.show', $sale) }}">Venda nº {{ $sale->id }}</a></td><td>{{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }}</td><td>{{ \Carbon\CarbonImmutable::parse($sale->status === 'canceled' ? $sale->canceled_at : $sale->finalized_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }}</td><td class="data-table__number">R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</td></tr>
@empty <tr><td colspan="4" class="data-table__empty">Nenhuma venda encontrada.</td></tr> @endforelse
</tbody></table></div>
<nav aria-label="Páginas do histórico">@if ($sales->previousPageUrl()) <a href="{{ $sales->previousPageUrl() }}">Anterior</a> @endif @if ($sales->nextPageUrl()) <a href="{{ $sales->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
