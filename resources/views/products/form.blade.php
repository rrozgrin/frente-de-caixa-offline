<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Produto</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products"><h1>{{ $product->exists ? 'Editar produto' : 'Cadastrar produto' }}</h1>
@if ($errors->any()) <div role="alert"><p>Revise os campos informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
@csrf @if ($product->exists) @method('PUT') @endif
<label class="product-form__field">Nome <input name="name" required maxlength="255" value="{{ old('name', $product->name) }}"></label>
<label class="product-form__field">Código interno (opcional) <input name="internal_code" maxlength="64" value="{{ old('internal_code', $product->internal_code) }}"></label>
<label class="product-form__field">Código de barras <input name="barcode" maxlength="255" value="{{ old('barcode', $product->barcode) }}"></label>
<label class="product-form__field">Preço em reais <input name="price" inputmode="decimal" required placeholder="8,50" value="{{ old('price', $product->exists ? intdiv($product->price_cents, 100).','.str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) : '') }}"></label>
<label class="product-form__field">Ordem de exibição <input type="number" name="display_order" min="0" max="1000000" required value="{{ old('display_order', $product->display_order ?? 0) }}"></label>
<label class="product-form__field">Situação <select name="active"><option value="1" @selected(old('active', $product->active ?? 1) == 1)>Ativo</option><option value="0" @selected(old('active', $product->active ?? 1) == 0)>Inativo</option></select></label>
<button type="submit">Salvar</button> <a href="{{ route('products.index') }}">Voltar</a>
</form></main>@include('receivables.poll')
</body></html>
