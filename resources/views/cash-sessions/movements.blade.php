<h3>Movimentações em dinheiro</h3>
@if ($movements->isNotEmpty()) <p>Uma correção registra o valor oposto no caixa aberto; ela não movimenta dinheiro fisicamente.</p> @endif
@if (! $activeSession && $movements->isNotEmpty()) <p>Abra um caixa para registrar uma correção.</p> @endif
<ul>
@forelse ($movements as $movement)
    <li>Movimentação nº {{ $movement->id }} — {{ $movement->type === 'deposit' ? 'Entrada' : 'Retirada' }} — {{ $money($movement->amount_cents) }} — {{ $movement->description }} — {{ \Carbon\CarbonImmutable::parse($movement->created_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}
    @if ($movement->expense_voided_at) <p>Desconsiderada após desfazer a baixa da despesa nº {{ $movement->linked_expense_id }}.</p>
    @elseif ($movement->reversed_by_id) <p>Corrigida pela movimentação nº {{ $movement->reversed_by_id }}.</p>
    @elseif ($movement->linked_expense_id) <p>Vinculada à despesa nº {{ $movement->linked_expense_id }}.</p>
    @elseif ($activeSession)
        <form method="post" action="{{ route('cash-sessions.movements.reverse', [$activeSession->id, $movement->id]) }}">@csrf <button type="submit">Corrigir movimentação</button></form>
    @endif
    </li>
@empty
    <li>Nenhuma movimentação registrada.</li>
@endforelse
</ul>
