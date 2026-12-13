<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Venda {{ $sale->id }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')
@php($money = fn ($cents) => 'R$ '.number_format(intdiv($cents, 100), 0, ',', '.').','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT))
<main class="sale-detail">
    <header class="sale-detail__header">
        <div><a class="sale-detail__back" href="{{ route('sale-history.index') }}">← Voltar ao histórico</a><p class="sale-detail__eyebrow">HISTÓRICO / DETALHES</p><h1>Venda nº {{ $sale->id }}</h1><p class="sale-detail__date">{{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }} em {{ \Carbon\CarbonImmutable::parse($sale->status === 'canceled' ? $sale->canceled_at : $sale->finalized_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }} ({{ $timezone }})</p></div>
        <span class="data-table__status {{ $sale->status === 'finalized' ? 'data-table__status--active' : 'data-table__status--canceled' }}">{{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }}</span>
    </header>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif

    <div class="sale-detail__summary"><span>Total da venda</span><strong>{{ $money($sale->total_cents) }}</strong><small>Valor registrado na venda</small></div>

    <section class="sale-detail__section" aria-labelledby="sale-items-title">
        <div class="sale-detail__section-heading"><div><p class="sale-detail__eyebrow">PRODUTOS</p><h2 id="sale-items-title">Itens da venda</h2></div></div>
        <div class="data-table-wrap"><table class="data-table">
            <thead><tr><th scope="col">Produto e custo</th><th scope="col">Quantidade</th><th scope="col">Preço unitário</th><th scope="col">Subtotal</th></tr></thead>
            <tbody>@forelse ($items as $item)
                @php($subtotal = $item->quantity * $item->unit_price_cents)
                <tr><td><strong>{{ $item->product_name }}</strong>
                    @if ($sale->finalized_at)
                        @php($itemAllocations = $allocations->get($item->id, collect()))
                        @if ($itemAllocations->isNotEmpty())
                            @php($itemCost = $itemAllocations->sum(fn ($allocation) => $allocation->quantity * $allocation->unit_cost_cents))
                            <div class="sale-detail__cost"><p>Custo total registrado: {{ $money($itemCost) }}</p><ul>@foreach ($itemAllocations as $allocation)<li>Entrada nº {{ $allocation->stock_entry_id }} — {{ $allocation->quantity }} × {{ $money($allocation->unit_cost_cents) }} de custo</li>@endforeach</ul></div>
                        @else <p class="sale-detail__cost">Custo das entradas não disponível.</p> @endif
                    @endif
                </td><td>{{ $item->quantity }}</td><td class="data-table__number">{{ $money($item->unit_price_cents) }}</td><td class="data-table__number">{{ $money($subtotal) }}</td></tr>
            @empty <tr><td colspan="4" class="data-table__empty">Nenhum item registrado.</td></tr> @endforelse</tbody>
        </table></div>
    </section>

    <section class="sale-detail__section" aria-labelledby="sale-payments-title">
        <div class="sale-detail__section-heading"><div><p class="sale-detail__eyebrow">RECEBIMENTO</p><h2 id="sale-payments-title">Pagamentos</h2></div></div>
        @if ($sale->status === 'canceled' && $sale->finalized_at) <p class="sale-detail__note">Esta venda foi cancelada após a finalização. Os pagamentos abaixo são apenas históricos e não entram nos totais.</p> @endif
        <div class="data-table-wrap"><table class="data-table">
            <thead><tr><th scope="col">Forma de pagamento</th><th scope="col">Valor</th><th scope="col">Recebido e troco</th><th scope="col">Taxa</th></tr></thead>
            <tbody>@forelse ($payments as $payment)
                <tr><td><strong>{{ $payment->payment_method_name }}</strong></td><td class="data-table__number">{{ $money($payment->amount_cents) }}</td><td>@if ($payment->received_amount_cents !== null) Recebido: {{ $money($payment->received_amount_cents) }}<br>Troco: {{ $money($payment->change_amount_cents) }} @else — @endif</td><td>Taxa registrada: {{ intdiv($payment->fee_basis_points, 100) }},{{ str_pad((string) ($payment->fee_basis_points % 100), 2, '0', STR_PAD_LEFT) }}% — {{ $money($payment->fee_cents) }}</td></tr>
            @empty <tr><td colspan="4" class="data-table__empty">Nenhum pagamento registrado.</td></tr> @endforelse</tbody>
        </table></div>
    </section>

    @if ($sale->status === 'finalized')
        <section class="sale-detail__section sale-detail__section--danger" aria-labelledby="cancel-sale-title">
            <div class="sale-detail__section-heading"><div><p class="sale-detail__eyebrow">AJUSTE DA VENDA</p><h2 id="cancel-sale-title">Cancelar venda finalizada</h2></div></div>
            <p>O estoque será devolvido e os pagamentos deixarão de contar nos relatórios e no fechamento do caixa associado. A devolução ao cliente deve ser feita fora do sistema.</p>
            <form method="post" action="{{ route('sale-history.cancel', $sale) }}">@csrf
                <label class="sale-detail__confirmation"><input type="checkbox" name="confirm" value="1" required> Confirmo o cancelamento desta venda.</label>
                <p><button class="sale-detail__cancel" type="submit">Cancelar venda finalizada</button></p>
            </form>
        </section>
    @endif
</main>
@include('receivables.poll')
</body>
</html>
