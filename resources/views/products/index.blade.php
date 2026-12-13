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
<div class="data-table-wrap"><table class="data-table">
<thead><tr><th scope="col">Produto</th><th scope="col">Código</th><th scope="col">Preço</th><th scope="col">Situação</th><th scope="col">Estoque</th><th scope="col">Ações</th></tr></thead>
<tbody>@forelse ($products as $product)
<tr><td><a class="data-table__name" href="{{ route('products.edit', $product) }}">{{ $product->name }}</a></td><td>{{ $product->internal_code ?? '—' }}</td><td class="data-table__number">R$ {{ number_format(intdiv($product->price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }}</td><td><span class="data-table__status {{ $product->active ? 'data-table__status--active' : '' }}">{{ $product->active ? 'Ativo' : 'Inativo' }}</span></td><td>{{ $product->stock_quantity }}</td><td><div class="data-table__actions"><a class="data-table__icon-action" href="{{ route('stock-entries.create', $product) }}" title="Registrar entrada: {{ $product->name }}" aria-label="Registrar entrada: {{ $product->name }}">@include('table-icon', ['icon' => 'add'])</a><a class="data-table__icon-action" href="{{ route('stock-entries.index', $product) }}" title="Histórico de entradas: {{ $product->name }}" aria-label="Histórico de entradas: {{ $product->name }}">@include('table-icon', ['icon' => 'history'])</a><a class="data-table__icon-action" href="{{ route('stock-losses.create', $product) }}" title="Registrar perda: {{ $product->name }}" aria-label="Registrar perda: {{ $product->name }}">@include('table-icon', ['icon' => 'loss'])</a></div></td></tr>
@empty <tr><td colspan="6" class="data-table__empty">{{ $search !== '' ? 'Nenhum produto encontrado.' : 'Nenhum produto cadastrado.' }}</td></tr> @endforelse</tbody>
</table></div></main>@include('receivables.poll')
</body></html>
