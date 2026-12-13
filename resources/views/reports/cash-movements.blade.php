<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Movimentações em dinheiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="report">
    <header class="report__header"><div><p class="report__eyebrow">RELATÓRIOS / CAIXA</p><h1>Movimentações em dinheiro</h1><p>Vendas e movimentações manuais realizadas em dinheiro.</p></div></header>
    @include('reports.navigation')
    @include('reports.filter', ['action' => route('reports.cash-movements')])
    @php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
    <section class="report__section" aria-labelledby="cash-summary">
        <div class="report__section-heading"><div><p class="report__eyebrow">RESUMO</p><h2 id="cash-summary">Movimentações do período</h2></div><span>Datas no horário {{ $timezone }}</span></div>
        <div class="report__result"><span>Entradas menos retiradas</span><strong>Diferença das movimentações do período: {{ $money($report['net']) }}</strong><small>Este valor não é o saldo do caixa.</small></div>
        <div class="report__metrics"><p class="report__metric report__metric--income">Vendas em dinheiro: {{ $money($report['sales']) }}</p><p class="report__metric report__metric--income">Entradas manuais: {{ $money($report['deposits']) }}</p><p class="report__metric">Retiradas manuais: {{ $money($report['withdrawals']) }}</p></div>
        <p class="report__note">O fundo inicial e despesas não vinculadas a retiradas não entram neste relatório. PIX e cartões constam no relatório financeiro.</p>
    </section>
    <section class="report__section" aria-labelledby="records-title">
        <div class="report__section-heading"><div><p class="report__eyebrow">DETALHAMENTO</p><h2 id="records-title">Registros</h2></div></div>
        <div class="report__table-wrap"><table class="report-table"><thead><tr><th scope="col">Data e hora</th><th scope="col">Movimentação</th><th scope="col">Caixa</th><th scope="col">Valor</th></tr></thead><tbody>
            @forelse ($report['rows'] as $row)
                <tr><td>{{ \Carbon\CarbonImmutable::parse($row->occurred_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }}</td><td>@if ($row->kind === 'sale') Venda <a href="{{ route('sale-history.show', $row->sale_id) }}">nº {{ $row->sale_id }}</a> @else {{ $row->kind === 'deposit' ? 'Entrada' : 'Retirada' }} — {{ $row->description }} @endif</td><td>{{ $row->cash_session_id ? 'Caixa nº '.$row->cash_session_id : 'Sem caixa associado' }}</td><td>{{ $money($row->amount_cents) }}</td></tr>
            @empty <tr><td colspan="4">Nenhuma movimentação encontrada.</td></tr> @endforelse
        </tbody></table></div>
        <nav class="report__pagination" aria-label="Páginas das movimentações">@if ($report['rows']->previousPageUrl()) <a href="{{ $report['rows']->previousPageUrl() }}">Anterior</a> @endif @if ($report['rows']->nextPageUrl()) <a href="{{ $report['rows']->nextPageUrl() }}">Próxima</a> @endif</nav>
    </section>
</main>@include('receivables.poll')
</body></html>
