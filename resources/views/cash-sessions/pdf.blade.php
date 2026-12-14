<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Fechamento do caixa nº {{ $session->id }}</title>
<style>
    @page { margin: 38px; }
    body { font-family: DejaVu Sans, sans-serif; color: #26231c; font-size: 10px; }
    .brand { color: #8b6500; font-size: 10px; font-weight: bold; letter-spacing: 1px; }
    h1 { margin: 8px 0; font-size: 23px; }
    h2 { margin: 25px 0 10px; font-size: 15px; }
    .subtitle, .note { color: #625d52; line-height: 1.5; }
    .summary { width: 100%; margin: 16px 0; border-collapse: collapse; }
    .summary td { width: 33%; padding: 10px; background: #fff2ce; border: 1px solid #eadcac; }
    .summary strong { display: block; margin-top: 5px; font-size: 13px; }
    .difference { padding: 11px; background: #f5f3ed; border: 1px solid #ddd7ca; font-weight: bold; }
    table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .data th, .data td { padding: 7px; border: 1px solid #e1ddd4; text-align: left; vertical-align: top; overflow-wrap: break-word; }
    .data th { background: #f5f3ed; font-size: 9px; }
    .data tr { page-break-inside: avoid; }
    .status { color: #625d52; font-size: 9px; }
</style>
</head>
<body>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<p class="brand">LA SALTEÑITA · FECHAMENTO DE CAIXA</p>
<h1>Caixa nº {{ $session->id }} fechado</h1>
<p class="subtitle">Aberto em {{ \Carbon\CarbonImmutable::parse($session->opened_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }} e fechado em {{ \Carbon\CarbonImmutable::parse($session->closed_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }} ({{ config('app.report_timezone') }}).</p>
<h2>Resumo do caixa</h2>
<table class="summary"><tr><td>Valor inicial<strong>{{ $money($session->opening_cash_cents) }}</strong></td><td>Dinheiro esperado<strong>{{ $money($session->expected_cash_cents) }}</strong></td><td>Dinheiro contado<strong>{{ $money($session->counted_cash_cents) }}</strong></td></tr></table>
<p class="difference">Diferença (contado menos esperado): {{ $money($session->counted_cash_cents - $session->expected_cash_cents) }}</p>
<h2>Vendas por forma de pagamento</h2>
<table class="data"><thead><tr><th>Forma</th><th>Valor registrado</th><th>Taxas</th><th>Líquido</th></tr></thead><tbody>
@forelse ($payments as $payment)<tr><td>{{ $payment->payment_method_name }}</td><td>{{ $money($payment->gross_cents) }}</td><td>{{ $money($payment->fees_cents) }}</td><td>{{ $money($payment->gross_cents - $payment->fees_cents) }}</td></tr>@empty<tr><td colspan="4">Nenhuma venda finalizada neste caixa.</td></tr>@endforelse
</tbody></table>
<h2>Movimentações em dinheiro</h2>
<table class="data"><thead><tr><th>Nº / tipo</th><th>Data e hora</th><th>Descrição / situação</th><th>Valor</th></tr></thead><tbody>
@forelse ($movements as $movement)
<tr><td>{{ $movement->id }} / {{ $movement->type === 'deposit' ? 'Entrada' : 'Retirada' }}</td><td>{{ \Carbon\CarbonImmutable::parse($movement->created_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</td><td>{{ $movement->description }}
@if ($movement->expense_voided_at)<br><span class="status">Desconsiderada após desfazer a baixa da despesa nº {{ $movement->linked_expense_id }}.</span>
@elseif ($movement->reversed_by_id)<br><span class="status">Corrigida pela movimentação nº {{ $movement->reversed_by_id }}.</span>
@elseif ($movement->linked_expense_id)<br><span class="status">Vinculada à despesa nº {{ $movement->linked_expense_id }}.</span>@endif
</td><td>{{ $money($movement->amount_cents) }}</td></tr>
@empty<tr><td colspan="4">Nenhuma movimentação registrada.</td></tr>@endforelse
</tbody></table>
<p class="note">O valor esperado inclui as movimentações registradas. Despesas não são incluídas automaticamente. Valores de PIX e cartões são registros do PDV e não confirmam o recebimento pela instituição financeira.</p>
</body></html>
