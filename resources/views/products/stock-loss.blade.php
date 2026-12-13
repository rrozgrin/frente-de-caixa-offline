<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Registrar perda</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Registrar perda</h1><p>Produto: {{ $product->name }}. Estoque atual: {{ $product->stock_quantity }}.</p>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ route('stock-losses.store', $product) }}">@csrf
<label class="product-form__field">Quantidade perdida <input type="number" name="quantity" min="1" max="{{ $product->stock_quantity }}" required value="{{ old('quantity', 1) }}"></label>
<label class="product-form__field">Motivo <input name="reason" maxlength="500" required value="{{ old('reason') }}"></label>
<button type="submit">Registrar perda</button> <a href="{{ route('products.index') }}">Voltar</a>
</form>
<h2>Perdas registradas</h2>
@forelse ($losses as $loss)
@php($potential = $loss->quantity * $loss->unit_sale_price_cents)
<article class="stock-entry">
<p>{{ \Carbon\Carbon::parse($loss->created_at)->format('d/m/Y H:i') }} — {{ $loss->quantity }} unidade(s)</p>
<p>Motivo: {{ $loss->reason }}</p>
<p>Custo da perda: R$ {{ number_format(intdiv($loss->cost_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($loss->cost_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
<p>Receita potencial não realizada: R$ {{ number_format(intdiv($potential, 100), 0, ',', '.') }},{{ str_pad((string) ($potential % 100), 2, '0', STR_PAD_LEFT) }}</p>
@if ($loss->corrected_at)
<p>Perda corrigida. Ela não entra no relatório financeiro.</p>
@else
<form method="post" action="{{ route('stock-losses.correct', [$product, $loss->id]) }}">@csrf
<label><input type="checkbox" name="confirm" value="1" required> Confirmo que esta perda foi registrada por engano e que as unidades devem voltar ao estoque.</label>
<p><button type="submit">Corrigir perda</button></p></form>
@endif
</article>
@empty <p>Nenhuma perda registrada para este produto.</p> @endforelse
<nav aria-label="Páginas de perdas">@if ($losses->previousPageUrl()) <a href="{{ $losses->previousPageUrl() }}">Anterior</a> @endif @if ($losses->nextPageUrl()) <a href="{{ $losses->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
