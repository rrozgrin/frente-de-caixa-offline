<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Fluxo financeiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Fluxo financeiro por baixa</h1>
<p><a href="{{ route('reports.financial') }}">Voltar aos relatórios</a></p>
@if ($errors->any()) <div role="alert"><p>Informe um período válido com data inicial e final.</p></div> @endif
<form class="product-form" method="get" action="{{ route('reports.cash-flow') }}">
<label class="product-form__field">Data inicial <input type="date" name="start" required value="{{ old('start', $start) }}"></label>
<label class="product-form__field">Data final <input type="date" name="end" required value="{{ old('end', $end) }}"></label>
<button type="submit">Consultar</button></form>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<p>Datas no horário {{ $timezone }}. As baixas de PIX e cartões são previstas ou registradas manualmente, sem consulta ao banco.</p>
<ul><li>Vendas em dinheiro: {{ $money($totals['cash_sales']) }}</li><li>Recebimentos líquidos de PIX e cartões: {{ $money($totals['received']) }}</li><li>Entradas manuais não vinculadas a despesas: {{ $money($totals['deposits']) }}</li><li>Despesas baixadas: {{ $money($totals['expenses']) }}</li><li>Retiradas manuais não vinculadas a despesas: {{ $money($totals['withdrawals']) }}</li></ul>
<p><strong>Diferença das movimentações: {{ $money($totals['net']) }}</strong></p>
<p>Este valor não é um saldo bancário. Ele não inclui fundo inicial, pagamentos anteriores à criação deste controle nem despesas pendentes. As baixas automáticas são previsões e não confirmam o recebimento real.</p>
<p>Para não contar uma despesa em dinheiro duas vezes, vincule a baixa à retirada existente ou crie a retirada durante a baixa.</p>
</main>@include('receivables.poll')
</body></html>
