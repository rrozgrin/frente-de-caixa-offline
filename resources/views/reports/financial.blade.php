<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Relatório financeiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="products">
<h1>Relatório financeiro</h1>
<p><a href="{{ route('reports.cash-flow') }}">Ver fluxo financeiro por baixa</a></p>
<p><a href="{{ route('reports.cash-movements') }}">Ver movimentações em dinheiro</a></p>
<p><a href="{{ route('reports.product-sales') }}">Ver vendas por produto</a></p>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
@if ($errors->any()) <div role="alert"><p>Informe um período válido com data inicial e final.</p></div> @endif
<form class="product-form" method="get" action="{{ route('reports.financial') }}">
<label class="product-form__field">Data inicial <input type="date" name="start" required value="{{ old('start', $start) }}"></label>
<label class="product-form__field">Data final <input type="date" name="end" required value="{{ old('end', $end) }}"></label>
<button type="submit">Consultar</button>
</form>
<p>Período no horário {{ $timezone }}. As despesas usam a data informada no cadastro.</p>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<ul>
<li>Vendas finalizadas: {{ $money($totals['revenue']) }}</li>
<li>Custo dos produtos vendidos: {{ $money($totals['cost']) }}</li>
<li>Taxas de pagamento: {{ $money($totals['fees']) }}</li>
<li>Custo das perdas: {{ $money($totals['loss_cost']) }}</li>
<li>Despesas gerais: {{ $money($totals['expenses']) }}</li>
</ul>
<p><strong>Resultado estimado: {{ $money($totals['result']) }}</strong></p>
<h2>Pagamentos por forma</h2>
<p>Os valores líquidos correspondem aos pagamentos registrados, descontadas as taxas. Não representam confirmação de recebimento pelo banco ou pela operadora.</p>
@forelse ($totals['payments'] as $payment)
<article class="stock-entry">
<h3 class="stock-entry__title">{{ $payment->payment_method_name }}</h3>
<p>Valor registrado: {{ $money($payment->gross_cents) }}</p>
<p>Taxas: {{ $money($payment->fees_cents) }}</p>
<p>Líquido após taxas: {{ $money($payment->gross_cents - $payment->fees_cents) }}</p>
</article>
@empty <p>Nenhum pagamento registrado no período.</p> @endforelse
<p>Receita potencial não realizada pelas perdas: {{ $money($totals['lost_revenue']) }}. Este valor é informativo e não é descontado do resultado.</p>
<p>O resultado considera somente os registros do sistema. Evite lançar como despesa geral um custo que já esteja incluído no custo dos produtos, para não contá-lo duas vezes.</p>
</main>@include('receivables.poll')
</body></html>
