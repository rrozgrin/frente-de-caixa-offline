<h3>Movimentações em dinheiro</h3>
@if ($movements->isNotEmpty()) <p>Uma correção registra o valor oposto no caixa aberto; ela não movimenta dinheiro fisicamente.</p> @endif
@if (! $activeSession && $movements->isNotEmpty()) <p>Abra um caixa para registrar uma correção.</p> @endif
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Movimentação</th><th scope="col">Tipo</th><th scope="col">Valor</th><th scope="col">Descrição</th><th scope="col">Data e hora</th><th scope="col">Situação / ação</th></tr></thead><tbody>
@forelse ($movements as $movement)
<tr><td>Movimentação nº {{ $movement->id }}</td><td>{{ $movement->type === 'deposit' ? 'Entrada' : 'Retirada' }}</td><td class="data-table__number">{{ $money($movement->amount_cents) }}</td><td>{{ $movement->description }}</td><td>{{ \Carbon\CarbonImmutable::parse($movement->created_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</td><td>
    @if ($movement->expense_voided_at) Desconsiderada após desfazer a baixa da despesa nº {{ $movement->linked_expense_id }}.
    @elseif ($movement->reversed_by_id) Corrigida pela movimentação nº {{ $movement->reversed_by_id }}.
    @elseif ($movement->linked_expense_id) Vinculada à despesa nº {{ $movement->linked_expense_id }}.
    @elseif ($activeSession)
        <form method="post" action="{{ route('cash-sessions.movements.reverse', [$activeSession->id, $movement->id]) }}">@csrf <button class="data-table__icon-action" type="submit" title="Corrigir movimentação nº {{ $movement->id }}" aria-label="Corrigir movimentação nº {{ $movement->id }}">@include('table-icon', ['icon' => 'undo'])</button></form>
    @else — @endif
</td></tr>
@empty <tr><td colspan="6" class="data-table__empty">Nenhuma movimentação registrada.</td></tr> @endforelse
</tbody></table></div>
