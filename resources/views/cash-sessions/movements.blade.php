<h3>Movimentações em dinheiro</h3>
<ul>
@forelse ($movements as $movement)
    <li>{{ $movement->type === 'deposit' ? 'Entrada' : 'Retirada' }} — {{ $money($movement->amount_cents) }} — {{ $movement->description }} — {{ \Carbon\CarbonImmutable::parse($movement->created_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</li>
@empty
    <li>Nenhuma movimentação registrada.</li>
@endforelse
</ul>
