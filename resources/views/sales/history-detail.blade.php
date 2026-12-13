<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Venda {{ $sale->id }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Venda nº {{ $sale->id }}</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
<p>{{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }} em {{ \Carbon\CarbonImmutable::parse($sale->status === 'canceled' ? $sale->canceled_at : $sale->finalized_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }} ({{ $timezone }})</p>
<h2>Itens</h2>
<ul>@forelse ($items as $item)
@php($subtotal = $item->quantity * $item->unit_price_cents)
<li>{{ $item->product_name }} — {{ $item->quantity }} × R$ {{ number_format(intdiv($item->unit_price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($item->unit_price_cents % 100), 2, '0', STR_PAD_LEFT) }} — subtotal R$ {{ number_format(intdiv($subtotal, 100), 0, ',', '.') }},{{ str_pad((string) ($subtotal % 100), 2, '0', STR_PAD_LEFT) }}
@if ($sale->finalized_at)
    @php($itemAllocations = $allocations->get($item->id, collect()))
    @if ($itemAllocations->isNotEmpty())
        @php($itemCost = $itemAllocations->sum(fn ($allocation) => $allocation->quantity * $allocation->unit_cost_cents))
        <p>Custo total registrado: R$ {{ number_format(intdiv($itemCost, 100), 0, ',', '.') }},{{ str_pad((string) ($itemCost % 100), 2, '0', STR_PAD_LEFT) }}</p>
        <ul>@foreach ($itemAllocations as $allocation)
            <li>Entrada nº {{ $allocation->stock_entry_id }} — {{ $allocation->quantity }} × R$ {{ number_format(intdiv($allocation->unit_cost_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($allocation->unit_cost_cents % 100), 2, '0', STR_PAD_LEFT) }} de custo</li>
        @endforeach</ul>
    @else
        <p>Custo das entradas não disponível.</p>
    @endif
@endif
</li>
@empty <li>Nenhum item registrado.</li> @endforelse</ul>
<p><strong>Total: R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</strong></p>
<h2>Pagamento</h2>
@forelse ($payments as $payment)
<p>{{ $payment->payment_method_name }} — R$ {{ number_format(intdiv($payment->amount_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($payment->amount_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
@if ($payment->received_amount_cents !== null)
<p>Recebido: R$ {{ number_format(intdiv($payment->received_amount_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($payment->received_amount_cents % 100), 2, '0', STR_PAD_LEFT) }} — Troco: R$ {{ number_format(intdiv($payment->change_amount_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($payment->change_amount_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
@endif
<p>Taxa registrada: {{ intdiv($payment->fee_basis_points, 100) }},{{ str_pad((string) ($payment->fee_basis_points % 100), 2, '0', STR_PAD_LEFT) }}% — R$ {{ number_format(intdiv($payment->fee_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($payment->fee_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
@empty <p>Nenhum pagamento registrado.</p> @endforelse
@if ($sale->status === 'finalized')
<h2>Cancelar venda finalizada</h2>
<p>O estoque será devolvido e os pagamentos deixarão de contar nos relatórios e no fechamento do caixa associado. A devolução ao cliente deve ser feita fora do sistema.</p>
<form method="post" action="{{ route('sale-history.cancel', $sale) }}">@csrf
<label><input type="checkbox" name="confirm" value="1" required> Confirmo o cancelamento desta venda.</label>
<p><button type="submit">Cancelar venda finalizada</button></p></form>
@elseif ($sale->finalized_at)
<p>Esta venda foi cancelada após a finalização. Os pagamentos acima são apenas históricos e não entram nos totais.</p>
@endif
<p><a href="{{ route('sale-history.index') }}">Voltar ao histórico</a></p>
</main>@include('receivables.poll')
</body></html>
