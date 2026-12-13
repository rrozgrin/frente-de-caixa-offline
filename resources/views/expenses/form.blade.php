<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Despesa</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>{{ $expense->exists ? 'Editar despesa' : 'Registrar despesa' }}</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os campos informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<form class="product-form" method="post" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">@csrf @if ($expense->exists) @method('PUT') @endif
<label class="product-form__field">Descrição <input name="description" maxlength="255" required value="{{ old('description', $expense->description) }}"></label>
<label class="product-form__field">Observação (opcional) <textarea name="notes" maxlength="500" rows="3">{{ old('notes', $expense->notes) }}</textarea></label>
<label class="product-form__field">Valor em reais <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount', $expense->exists ? intdiv($expense->amount_cents, 100).','.str_pad((string) ($expense->amount_cents % 100), 2, '0', STR_PAD_LEFT) : '') }}"></label>
<label class="product-form__field">Data da despesa <input type="date" name="expense_date" required value="{{ old('expense_date', $expense->expense_date) }}"></label>
<button type="submit">Salvar</button> <a href="{{ route('expenses.index') }}">Voltar</a>
</form>
@if ($expense->exists)
    <h2>Pagamento</h2>
    @if ($payment)
        <p>Paga em {{ \Carbon\CarbonImmutable::parse($payment->paid_on)->format('d/m/Y') }} por {{ $payment->payment_method_name }}.</p>
        @if ($payment->cash_movement_id) <p>Retirada vinculada ao caixa registrada. Alterar o valor da despesa também atualizará a retirada e o valor esperado do caixa, mesmo se ele já estiver fechado.</p> @endif
        <form class="product-form" method="post" action="{{ route('expenses.payments.correct', [$expense, $payment->id]) }}">@csrf @method('PUT')
            <label class="product-form__field">Data da baixa <input type="date" name="paid_on" required value="{{ old('paid_on', $payment->paid_on) }}"></label>
            <label class="product-form__field">Forma de pagamento <select name="payment_method">@foreach ($methods as $method)<option value="{{ $method->code }}" @selected(old('payment_method') ? old('payment_method') === $method->code : $method->id === $payment->payment_method_id)>{{ $method->name }}</option>@endforeach</select></label>
            @if ($payment->cash_movement_id) <p>Para mudar a forma de pagamento da baixa vinculada ao caixa, desfaça a baixa e registre outra.</p> @else <p>Esta baixa não está vinculada a uma retirada de caixa.</p> @endif
            <button type="submit">Corrigir dados da baixa</button>
        </form>
        <form method="post" action="{{ route('expenses.payments.undo', [$expense, $payment->id]) }}">@csrf
            <p>Desfazer a baixa torna a despesa pendente. @if ($payment->cash_movement_id) A retirada vinculada será desconsiderada no caixa e nos relatórios. @else Nenhuma movimentação de caixa será alterada automaticamente. @endif</p>
            <label><input type="checkbox" name="confirm" value="1" required> Confirmo que a baixa foi registrada por engano.</label>
            <p><button type="submit">Desfazer baixa</button></p>
        </form>
    @else
        <p>Pendente. Para pagamento em dinheiro, você pode vincular uma retirada existente de mesmo valor ou criar uma nova no caixa aberto.</p>
        <form class="product-form" method="post" action="{{ route('expenses.settle', $expense) }}">@csrf
            <label class="product-form__field">Data da baixa <input type="date" name="paid_on" required value="{{ old('paid_on', \Carbon\CarbonImmutable::now(config('app.report_timezone'))->format('Y-m-d')) }}"></label>
            <label class="product-form__field">Forma de pagamento <select name="payment_method">@foreach ($methods as $method)<option value="{{ $method->code }}" @selected(old('payment_method') === $method->code)>{{ $method->name }}</option>@endforeach</select></label>
            <label><input type="checkbox" name="register_cash_movement" value="1" @checked(old('register_cash_movement'))> Registrar retirada no caixa aberto para pagamento em dinheiro</label>
            <p>A retirada no caixa é registrada no momento da baixa, mesmo que a data informada seja diferente.</p>
            <label class="product-form__field">Ou vincular retirada já registrada <select name="linked_movement"><option value="">Nenhuma</option>@foreach ($availableMovements as $movement)<option value="{{ $movement->id }}" @selected(old('linked_movement') == $movement->id)>Caixa nº {{ $movement->cash_session_id }} — {{ $movement->description }} — {{ \Carbon\CarbonImmutable::parse($movement->created_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</option>@endforeach</select></label>
            @if (! $cashSession) <p>Nenhum caixa aberto. A opção de retirada exige um caixa aberto.</p> @endif
            <p><button type="submit">Dar baixa</button></p>
        </form>
    @endif
    @if ($voidedPayments->isNotEmpty())
        <h3>Baixas desfeitas</h3>
        <ul>@foreach ($voidedPayments as $voided)<li>{{ $voided->payment_method_name }} — data informada {{ \Carbon\CarbonImmutable::parse($voided->paid_on)->format('d/m/Y') }} — desfeita em {{ \Carbon\CarbonImmutable::parse($voided->voided_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}
        @if (! $payment)<form method="post" action="{{ route('expenses.payments.restore', [$expense, $voided->id]) }}">@csrf <label><input type="checkbox" name="confirm" value="1" required> Confirmo que desejo restaurar esta baixa e sua retirada vinculada, se houver.</label> <button type="submit">Restaurar baixa</button></form>@endif
        </li>@endforeach</ul>
    @endif
@endif
</main>@include('receivables.poll')
</body></html>
