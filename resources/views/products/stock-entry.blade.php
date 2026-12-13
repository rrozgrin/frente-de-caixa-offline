<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Entrada de estoque</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products"><h1>Entrada de estoque</h1>
<p>Produto: {{ $product->name }}. Estoque atual: {{ $product->stock_quantity }}.</p>
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ route('stock-entries.store', $product) }}">
@csrf
<label class="product-form__field">Origem <select name="origin" required><option value="purchase" @selected(old('origin') === 'purchase')>Compra</option><option value="production" @selected(old('origin') === 'production')>Produção própria</option></select></label>
<label class="product-form__field">Quantidade <input type="number" name="quantity" min="1" max="1000000" required value="{{ old('quantity', 1) }}"></label>
<label class="product-form__field">Custo unitário em reais <input name="unit_cost" inputmode="decimal" placeholder="4,50" required value="{{ old('unit_cost') }}"></label>
<button type="submit">Registrar entrada</button> <a href="{{ route('products.index') }}">Voltar</a>
</form></main>@include('receivables.poll')
</body></html>
