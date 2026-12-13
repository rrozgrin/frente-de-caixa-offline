<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Produtos</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products"><h1 class="products__title">Produtos</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
<a href="{{ route('products.create') }}">Cadastrar produto</a>
<form class="product-search" action="{{ route('products.index') }}" method="get">
<label for="product-search">Buscar por nome, código interno ou código de barras</label>
<input id="product-search" name="search" type="search" maxlength="255" value="{{ $search }}">
<button type="submit">Buscar</button>
<a href="{{ route('products.index') }}">Limpar busca</a>
</form>
<ul class="products__list">
@forelse ($products as $product)
<li class="products__item"><a href="{{ route('products.edit', $product) }}">{{ $product->name }}</a> @if ($product->internal_code !== null) — Código: {{ $product->internal_code }} @endif — R$ {{ number_format(intdiv($product->price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }} — {{ $product->active ? 'Ativo' : 'Inativo' }} — Estoque: {{ $product->stock_quantity }} — <a href="{{ route('stock-entries.create', $product) }}">Registrar entrada</a> — <a href="{{ route('stock-entries.index', $product) }}">Histórico de entradas</a> — <a href="{{ route('stock-losses.create', $product) }}">Registrar perda</a></li>
@empty <li>{{ $search !== '' ? 'Nenhum produto encontrado.' : 'Nenhum produto cadastrado.' }}</li> @endforelse
</ul></main>@include('receivables.poll')
</body></html>
