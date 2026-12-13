<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corrigir entrada</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products"><h1>Corrigir entrada de estoque</h1>
<p>Produto: {{ $product->name }}. Quantidade já utilizada desta entrada: {{ $stockEntry->quantity - $stockEntry->remaining_quantity }}.</p>
<p>O custo corrigido será usado nas próximas saídas. Vendas e perdas já registradas mantêm seus custos anteriores.</p>
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ route('stock-entries.update', [$product, $stockEntry->id]) }}">@csrf @method('PUT')
<label class="product-form__field">Origem <select name="origin"><option value="purchase" @selected(old('origin', $stockEntry->origin) === 'purchase')>Compra</option><option value="production" @selected(old('origin', $stockEntry->origin) === 'production')>Produção própria</option></select></label>
<label class="product-form__field">Quantidade total da entrada <input type="number" name="quantity" min="0" max="1000000" required value="{{ old('quantity', $stockEntry->quantity) }}"></label>
<label class="product-form__field">Custo unitário em reais <input name="unit_cost" inputmode="decimal" required value="{{ old('unit_cost', intdiv($stockEntry->unit_cost_cents, 100).','.str_pad((string) ($stockEntry->unit_cost_cents % 100), 2, '0', STR_PAD_LEFT)) }}"></label>
<button type="submit">Salvar correção</button> <a href="{{ route('stock-entries.index', $product) }}">Voltar</a>
</form></main>@include('receivables.poll')</body></html>
