<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Relatório financeiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="report">
    <header class="report__header"><div><p class="report__eyebrow">RELATÓRIOS / VISÃO GERAL</p><h1>Relatório financeiro</h1><p>Uma visão do resultado da loja no período selecionado.</p></div></header>
    @include('reports.navigation')
    @include('reports.filter', ['action' => route('reports.financial')])
    @php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
    <section class="report__section" aria-labelledby="financial-summary">
        <div class="report__section-heading"><div><p class="report__eyebrow">DEMONSTRATIVO</p><h2 id="financial-summary">Resultado do período</h2></div><span>Período no horário {{ $timezone }}</span></div>
        <div class="report__result"><span>Resumo financeiro</span><strong>Resultado estimado: {{ $money($totals['result']) }}</strong><small>Vendas menos custos, taxas, perdas e despesas gerais.</small></div>
        <div class="report__metrics">
            <p class="report__metric report__metric--income">Vendas finalizadas: {{ $money($totals['revenue']) }}</p>
            <p class="report__metric">Custo dos produtos vendidos: {{ $money($totals['cost']) }}</p>
            <p class="report__metric">Taxas de pagamento: {{ $money($totals['fees']) }}</p>
            <p class="report__metric">Custo das perdas: {{ $money($totals['loss_cost']) }}</p>
            <p class="report__metric">Despesas gerais: {{ $money($totals['expenses']) }}</p>
        </div>
        <p class="report__note">As despesas usam a data informada no cadastro. O resultado considera somente os registros do sistema. Evite lançar como despesa geral um custo já incluído no custo dos produtos.</p>
    </section>
    <section class="report__section" aria-labelledby="payments-title">
        <div class="report__section-heading"><div><p class="report__eyebrow">COMPOSIÇÃO</p><h2 id="payments-title">Pagamentos por forma</h2></div></div>
        <p class="report__description">Valores registrados descontadas as taxas. Eles não confirmam o recebimento pelo banco ou pela operadora.</p>
        <div class="report__details">
            @forelse ($totals['payments'] as $payment)
                <article class="report-detail"><h3>{{ $payment->payment_method_name }}</h3><p>Valor registrado: {{ $money($payment->gross_cents) }}</p><p>Taxas: {{ $money($payment->fees_cents) }}</p><p>Líquido após taxas: {{ $money($payment->gross_cents - $payment->fees_cents) }}</p></article>
            @empty <p class="report__empty">Nenhum pagamento registrado no período.</p> @endforelse
        </div>
        <p class="report__note">Receita potencial não realizada pelas perdas: {{ $money($totals['lost_revenue']) }}. Este valor é informativo e não é descontado do resultado.</p>
    </section>
</main>@include('receivables.poll')
</body></html>
