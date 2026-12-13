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
<ul class="products__list">
@forelse ($sales as $sale)
<li class="products__item"><a href="{{ route('sale-history.show', $sale) }}">Venda nº {{ $sale->id }}</a> — {{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }} — {{ \Carbon\CarbonImmutable::parse($sale->status === 'canceled' ? $sale->canceled_at : $sale->finalized_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }} — R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</li>
@empty <li>Nenhuma venda encontrada.</li> @endforelse
</ul>
<nav aria-label="Páginas do histórico">@if ($sales->previousPageUrl()) <a href="{{ $sales->previousPageUrl() }}">Anterior</a> @endif @if ($sales->nextPageUrl()) <a href="{{ $sales->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
