<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Taxas de pagamento</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Taxas de pagamento</h1>
<p>Informe a taxa percentual de cada forma de pagamento. Exemplo: 2,50 para 2,50%.</p>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira as taxas informadas. Use valores entre 0 e 100 com até duas casas decimais.</p></div> @endif
<form class="product-form" method="post" action="{{ route('payment-methods.update') }}">@csrf @method('PUT')
@foreach ($methods as $method)
<label class="product-form__field">{{ $method->name }} (%) <input name="fees[{{ $method->code }}]" inputmode="decimal" required value="{{ old('fees.'.$method->code, intdiv($method->fee_basis_points, 100).','.str_pad((string) ($method->fee_basis_points % 100), 2, '0', STR_PAD_LEFT)) }}"></label>
@endforeach
<button type="submit">Salvar taxas</button> <a href="{{ url('/') }}">Voltar</a>
</form></main>@include('receivables.poll')
</body></html>
