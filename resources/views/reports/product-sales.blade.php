<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vendas por produto</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Vendas por produto</h1>
<p><a href="{{ route('reports.financial') }}">Voltar ao relatório financeiro</a> | <a href="{{ url('/') }}">Início</a></p>
@if ($errors->any()) <div role="alert"><p>Informe um período válido com data inicial e final.</p></div> @endif
<form class="product-form" method="get" action="{{ route('reports.product-sales') }}">
<label class="product-form__field">Data inicial <input type="date" name="start" required value="{{ old('start', $start) }}"></label>
<label class="product-form__field">Data final <input type="date" name="end" required value="{{ old('end', $end) }}"></label>
<button type="submit">Consultar</button>
</form>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<p>Vendas finalizadas no período, pelo horário {{ $timezone }}. O nome corresponde ao registrado na venda.</p>
@forelse ($products as $product)
<article class="stock-entry">
<h2 class="stock-entry__title">{{ $product->product_name }}</h2>
<p>Quantidade vendida: {{ $product->units }}</p>
<p>Faturamento: {{ $money($product->revenue_cents) }}</p>
@if ($product->incomplete_items === 0)
<p>Custo dos produtos vendidos: {{ $money($product->cost_cents) }}</p>
<p>Faturamento menos custo dos produtos: {{ $money($product->revenue_cents - $product->cost_cents) }}</p>
@else
<p>O custo está incompleto para este produto. Confira os registros de estoque.</p>
@endif
</article>
@empty <p>Nenhuma venda finalizada no período.</p> @endforelse
<p>O valor após custo não inclui taxas, perdas ou despesas gerais.</p>
<nav aria-label="Páginas do relatório">@if ($products->previousPageUrl()) <a href="{{ $products->previousPageUrl() }}">Anterior</a> @endif @if ($products->nextPageUrl()) <a href="{{ $products->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
