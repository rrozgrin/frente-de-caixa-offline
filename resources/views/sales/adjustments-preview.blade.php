<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Conferir correções</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
@php($money = fn ($value) => 'R$ '.number_format($value / 100, 2, ',', '.'))
<main class="sales-history">
    <header class="sales-history__header"><div><p class="sales-history__eyebrow">VENDAS / CONFERÊNCIA</p><h1>Conferir alterações</h1><p>Período: {{ \Carbon\CarbonImmutable::parse($preview['start'])->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($preview['end'])->format('d/m/Y') }}</p></div><a class="sales-history__checkout-link" href="{{ route('sale-adjustments.index', ['start' => $preview['start'], 'end' => $preview['end']]) }}">Voltar e editar</a></header>
    @if ($preview['allocations'])
    <section class="sales-history__results"><h2>Custos dos produtos</h2><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Produto</th><th>Unidades</th><th>Custo total atual</th><th>Novo custo unitário</th><th>Novo custo total</th></tr></thead><tbody>
    @foreach (collect($preview['allocations'])->groupBy('product_id') as $id => $rows)
        <tr><td>{{ $rows->first()['product_name'] }}</td><td>{{ $rows->sum('quantity') }}</td><td>{{ $money($rows->sum(fn ($row) => $row['quantity'] * $row['unit_cost_cents'])) }}</td><td>{{ $money($preview['costs'][$id]) }}</td><td>{{ $money($rows->sum('quantity') * $preview['costs'][$id]) }}</td></tr>
    @endforeach
    </tbody></table></div></section>
    @endif
    @if ($preview['payments'])
    <section class="sales-history__results"><h2>Taxas de pagamento</h2><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Forma</th><th>Pagamentos</th><th>Taxas atuais</th><th>Nova taxa</th><th>Novas taxas</th></tr></thead><tbody>
    @foreach (collect($preview['payments'])->groupBy('payment_method_id') as $id => $rows)
        <tr><td>{{ $rows->first()['payment_method_name'] }}</td><td>{{ $rows->count() }}</td><td>{{ $money($rows->sum('fee_cents')) }}</td><td>{{ number_format($preview['fees'][$id] / 100, 2, ',', '.') }}%</td><td>{{ $money($rows->sum(fn ($row) => intdiv($row['amount_cents'] * $preview['fees'][$id] + 5000, 10000))) }}</td></tr>
    @endforeach
    </tbody></table></div></section>
    @endif
    <section class="sales-history__results"><p>Os valores serão atualizados nas vendas finalizadas do período e refletirão nos relatórios e recebíveis.</p><form method="post" action="{{ route('sale-adjustments.apply') }}">@csrf <input type="hidden" name="token" value="{{ $token }}"><button type="submit">Confirmar correções</button></form></section>
</main>
@include('receivables.poll')
</body></html>
