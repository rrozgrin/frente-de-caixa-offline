<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Produtos</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products products--wide"><h1 class="products__title">Produtos</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
<a href="{{ route('products.create') }}">Cadastrar produto</a>
<form class="product-search" action="{{ route('products.index') }}" method="get">
<label for="product-search">Buscar por nome, código interno ou código de barras</label>
<input id="product-search" name="search" type="search" maxlength="255" value="{{ $search }}">
<button type="submit">Buscar</button>
<a href="{{ route('products.index') }}">Limpar busca</a>
</form>
<p class="products__cost-note">Valores por unidade. O custo segue a próxima entrada disponível pelo PEPS ou, sem saldo, a última entrada registrada. Lucro bruto = preço de venda − custo. O percentual é calculado sobre o preço de venda, antes de taxas, perdas e despesas.</p>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<div class="data-table-wrap"><table class="data-table">
<thead><tr><th scope="col">Produto</th><th scope="col">Código</th><th scope="col">Preço de venda</th><th scope="col">Preço de custo</th><th scope="col">Lucro bruto (R$)</th><th scope="col">Lucro bruto (%)</th><th scope="col">Situação</th><th scope="col">Estoque</th><th scope="col">Ações</th></tr></thead>
<tbody>@forelse ($products as $product)
<tr><td><a class="data-table__name" href="{{ route('products.edit', $product) }}" data-edit-product="{{ $product->id }}">{{ $product->name }}</a></td><td>{{ $product->internal_code ?? '—' }}</td><td class="data-table__number">R$ {{ number_format(intdiv($product->price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }}</td><td class="data-table__number">{{ $product->cost_cents === null ? '—' : $money($product->cost_cents) }}</td><td class="data-table__number">{{ $product->profit_cents === null ? '—' : $money($product->profit_cents) }}</td><td class="data-table__number">{{ $product->profit_percentage === null ? '—' : number_format($product->profit_percentage, 2, ',', '.').'%' }}</td><td><span class="data-table__status {{ $product->active ? 'data-table__status--active' : '' }}">{{ $product->active ? 'Ativo' : 'Inativo' }}</span></td><td>{{ $product->stock_quantity }}</td><td><div class="data-table__actions"><a class="data-table__icon-action" href="{{ route('stock-entries.create', $product) }}" title="Registrar entrada: {{ $product->name }}" aria-label="Registrar entrada: {{ $product->name }}">@include('table-icon', ['icon' => 'add'])</a><a class="data-table__icon-action" href="{{ route('stock-entries.index', $product) }}" title="Histórico de entradas: {{ $product->name }}" aria-label="Histórico de entradas: {{ $product->name }}">@include('table-icon', ['icon' => 'history'])</a><a class="data-table__icon-action" href="{{ route('stock-losses.create', $product) }}" title="Registrar perda: {{ $product->name }}" aria-label="Registrar perda: {{ $product->name }}">@include('table-icon', ['icon' => 'loss'])</a></div></td></tr>
@empty <tr><td colspan="9" class="data-table__empty">{{ $search !== '' ? 'Nenhum produto encontrado.' : 'Nenhum produto cadastrado.' }}</td></tr> @endforelse</tbody>
</table></div>
@foreach ($products as $product)
<dialog class="product-modal" aria-labelledby="product-modal-title-{{ $product->id }}" data-product-dialog="{{ $product->id }}" data-reopen="{{ old('editing_product_id') == $product->id ? '1' : '0' }}">
    <div class="product-modal__header"><h2 id="product-modal-title-{{ $product->id }}">Editar produto</h2><button type="button" class="product-modal__close" data-close-product aria-label="Fechar edição">×</button></div>
    @if ($errors->any() && old('editing_product_id') == $product->id)
        <div role="alert"><p>Revise os campos informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form class="product-form" method="post" action="{{ route('products.update', $product) }}">
        @csrf @method('PUT')
        <input type="hidden" name="editing_product_id" value="{{ $product->id }}">
        @php($editing = old('editing_product_id') == $product->id)
        <label class="product-form__field">Nome <input name="name" required maxlength="255" value="{{ $editing ? old('name', $product->name) : $product->name }}"></label>
        <label class="product-form__field">Código interno (opcional) <input name="internal_code" maxlength="64" value="{{ $editing ? old('internal_code', $product->internal_code) : $product->internal_code }}"></label>
        <label class="product-form__field">Código de barras <input name="barcode" maxlength="255" value="{{ $editing ? old('barcode', $product->barcode) : $product->barcode }}"></label>
        <label class="product-form__field">Preço em reais <input name="price" inputmode="decimal" required value="{{ $editing ? old('price') : intdiv($product->price_cents, 100).','.str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }}"></label>
        <label class="product-form__field">Ordem de exibição <input type="number" name="display_order" min="0" max="1000000" required value="{{ $editing ? old('display_order', $product->display_order) : $product->display_order }}"></label>
        <label class="product-form__field">Situação <select name="active"><option value="1" @selected(($editing ? old('active', $product->active) : $product->active) == 1)>Ativo</option><option value="0" @selected(($editing ? old('active', $product->active) : $product->active) == 0)>Inativo</option></select></label>
        <p class="products__cost-note">Para alterar estoque ou custo, utilize as ações de entradas e perdas.</p>
        <button type="submit">Salvar alterações</button>
    </form>
</dialog>
@endforeach
</main>
<script src="{{ asset('js/products.js') }}" defer></script>@include('receivables.poll')
</body></html>
