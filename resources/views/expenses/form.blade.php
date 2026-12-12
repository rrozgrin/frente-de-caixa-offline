<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Despesa</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="products">
<h1>{{ $expense->exists ? 'Editar despesa' : 'Registrar despesa' }}</h1>
@if ($errors->any()) <div role="alert"><p>Confira os campos informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">@csrf @if ($expense->exists) @method('PUT') @endif
<label class="product-form__field">Descrição <input name="description" maxlength="255" required value="{{ old('description', $expense->description) }}"></label>
<label class="product-form__field">Observação (opcional) <textarea name="notes" maxlength="500" rows="3">{{ old('notes', $expense->notes) }}</textarea></label>
<label class="product-form__field">Valor em reais <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount', $expense->exists ? intdiv($expense->amount_cents, 100).','.str_pad((string) ($expense->amount_cents % 100), 2, '0', STR_PAD_LEFT) : '') }}"></label>
<label class="product-form__field">Data da despesa <input type="date" name="expense_date" required value="{{ old('expense_date', $expense->expense_date) }}"></label>
<button type="submit">Salvar</button> <a href="{{ route('expenses.index') }}">Voltar</a>
</form></main></body></html>
