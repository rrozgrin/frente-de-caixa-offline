<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Fluxo financeiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="report">
    <header class="report__header"><div><p class="report__eyebrow">RELATÓRIOS / FINANCEIRO</p><h1>Fluxo financeiro por baixa</h1><p>Acompanhe as entradas e saídas registradas no período.</p></div></header>
    @include('reports.navigation')
    @include('reports.filter', ['action' => route('reports.cash-flow')])
    @php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
    <section class="report__section" aria-labelledby="flow-summary">
        <div class="report__section-heading"><div><p class="report__eyebrow">RESUMO</p><h2 id="flow-summary">Movimentações do período</h2></div><span>Datas no horário {{ $timezone }}</span></div>
        <div class="report__result"><span>Entradas menos saídas</span><strong>Diferença das movimentações: {{ $money($totals['net']) }}</strong><small>Este valor não é um saldo bancário.</small></div>
        <div class="report__metrics">
            <p class="report__metric report__metric--income">Vendas em dinheiro: {{ $money($totals['cash_sales']) }}</p>
            <p class="report__metric report__metric--income">Recebimentos líquidos de PIX e cartões: {{ $money($totals['received']) }}</p>
            <p class="report__metric report__metric--income">Entradas manuais não vinculadas a despesas: {{ $money($totals['deposits']) }}</p>
            <p class="report__metric">Despesas baixadas: {{ $money($totals['expenses']) }}</p>
            <p class="report__metric">Retiradas manuais não vinculadas a despesas: {{ $money($totals['withdrawals']) }}</p>
        </div>
        <p class="report__note">As baixas de PIX e cartões são previstas ou registradas manualmente, sem consulta ao banco. As baixas automáticas não confirmam o recebimento real.</p>
        <p class="report__note">Este valor não inclui fundo inicial, pagamentos anteriores à criação deste controle nem despesas pendentes. Para não contar uma despesa em dinheiro duas vezes, vincule a baixa à retirada existente ou crie a retirada durante a baixa.</p>
    </section>
</main>@include('receivables.poll')
</body></html>
