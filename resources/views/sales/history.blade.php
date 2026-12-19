<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histórico de vendas</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')
@php
    $money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
@endphp
<main class="sales-history">
    <header class="sales-history__header">
        <div><p class="sales-history__eyebrow">VENDAS / CONSULTA</p><h1>Histórico de vendas</h1><p>Consulte vendas finalizadas e canceladas.</p></div>
        <div><a class="sales-history__checkout-link" href="{{ route('sale-adjustments.index') }}">Corrigir custos e taxas</a> <a class="sales-history__checkout-link" href="{{ route('sales.index') }}">Ir para frente de caixa <span aria-hidden="true">↗</span></a></div>
    </header>
    @if ($errors->any()) <div role="alert"><p>Confira o período e o número informado.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <section class="sales-history__filters" aria-labelledby="history-filter-title">
        <div class="sales-history__section-heading"><div><p class="sales-history__eyebrow">PESQUISA</p><h2 id="history-filter-title">Filtrar vendas</h2></div><span>Preencha os campos que desejar.</span></div>
        <form class="sales-history__filter-form" method="get" action="{{ route('sale-history.index') }}">
            <label class="sales-history__field">Data inicial <input type="date" name="start" value="{{ request('start') }}"></label>
            <label class="sales-history__field">Data final <input type="date" name="end" value="{{ request('end') }}"></label>
            <label class="sales-history__field">Número da venda <input type="number" name="number" min="1" placeholder="Ex.: 123" value="{{ request('number') }}"></label>
            <div class="sales-history__filter-actions"><button type="submit">Buscar vendas</button><a href="{{ route('sale-history.index') }}">Limpar filtros</a></div>
        </form>
        <p class="sales-history__note">As datas usam o horário de {{ $timezone }}. O filtro considera a data de finalização ou cancelamento.</p>
    </section>
    <section class="sales-history__results" aria-labelledby="history-results-title">
        <div class="sales-history__section-heading"><div><p class="sales-history__eyebrow">RESULTADOS</p><h2 id="history-results-title">Vendas registradas</h2></div><span>{{ $sales->total() }} {{ $sales->total() === 1 ? 'venda encontrada' : 'vendas encontradas' }}</span></div>
        <div class="sales-history__summary"><span>Total das vendas finalizadas nos resultados</span><strong>R$ {{ number_format(intdiv($total, 100), 0, ',', '.') }},{{ str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT) }}</strong><small>Vendas canceladas não entram neste total.</small></div>
        <div class="data-table-wrap"><table class="data-table">
            <thead><tr><th scope="col">Venda</th><th scope="col">Situação</th><th scope="col">Data e hora</th><th scope="col">Total</th><th scope="col">Custo dos produtos</th><th scope="col">Lucro bruto (R$)</th><th scope="col">Lucro bruto (%)</th><th scope="col">Detalhes</th></tr></thead>
            <tbody>@forelse ($sales as $sale)
                @php
                    $cost = $saleCosts->get($sale->id);
                    $hasCost = $cost !== null && $cost->incomplete_items === 0;
                    $profit = $hasCost && $sale->status === 'finalized' ? $sale->total_cents - $cost->cost_cents : null;
                @endphp
                <tr>
                    <td><a class="data-table__name" href="{{ route('sale-history.show', $sale) }}">Venda nº {{ $sale->id }}</a></td>
                    <td><span class="data-table__status {{ $sale->status === 'finalized' ? 'data-table__status--active' : 'data-table__status--canceled' }}">{{ $sale->status === 'finalized' ? 'Finalizada' : 'Cancelada' }}</span></td>
                    <td>{{ \Carbon\CarbonImmutable::parse($sale->status === 'canceled' ? $sale->canceled_at : ($sale->sold_at ?? $sale->finalized_at), 'UTC')->setTimezone($timezone)->format($sale->status !== 'canceled' && $sale->sold_at ? 'd/m/Y' : 'd/m/Y H:i') }}</td>
                    <td class="data-table__number">R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="data-table__number">{{ $hasCost ? $money($cost->cost_cents) : '—' }}</td>
                    <td class="data-table__number">{{ $profit === null ? '—' : $money($profit) }}</td>
                    <td class="data-table__number">{{ $profit === null || $sale->total_cents === 0 ? '—' : number_format($profit * 100 / $sale->total_cents, 2, ',', '.').'%' }}</td>
                    <td><a class="data-table__icon-action" href="{{ route('sale-history.show', $sale) }}" title="Ver detalhes da venda nº {{ $sale->id }}" aria-label="Ver detalhes da venda nº {{ $sale->id }}">@include('table-icon', ['icon' => 'view'])</a></td>
                </tr>
            @empty <tr><td colspan="8" class="data-table__empty">Nenhuma venda encontrada.</td></tr> @endforelse</tbody>
        </table></div>
        <p class="sales-history__note">Lucro bruto = total da venda menos o custo histórico dos produtos, antes de taxas e despesas. Percentual sobre o total da venda. Vendas canceladas e registros com custos incompletos exibem — no lucro.</p>
        <nav class="sales-history__pagination" aria-label="Páginas do histórico">@if ($sales->previousPageUrl()) <a href="{{ $sales->previousPageUrl() }}">← Anterior</a> @endif @if ($sales->nextPageUrl()) <a href="{{ $sales->nextPageUrl() }}">Próxima →</a> @endif</nav>
    </section>
</main>
@include('receivables.poll')
</body>
</html>
