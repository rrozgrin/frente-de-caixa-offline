<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Movimentações em dinheiro</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Movimentações em dinheiro</h1>
<p><a href="{{ route('reports.financial') }}">Voltar ao relatório financeiro</a> | <a href="{{ url('/') }}">Início</a></p>
@if ($errors->any()) <div role="alert"><p>Informe um período válido com data inicial e final.</p></div> @endif
<form class="product-form" method="get" action="{{ route('reports.cash-movements') }}">
<label class="product-form__field">Data inicial <input type="date" name="start" required value="{{ old('start', $start) }}"></label>
<label class="product-form__field">Data final <input type="date" name="end" required value="{{ old('end', $end) }}"></label>
<button type="submit">Consultar</button>
</form>
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<p>Datas no horário {{ $timezone }}.</p>
<ul><li>Vendas em dinheiro: {{ $money($report['sales']) }}</li><li>Entradas manuais: {{ $money($report['deposits']) }}</li><li>Retiradas manuais: {{ $money($report['withdrawals']) }}</li></ul>
<p><strong>Diferença das movimentações do período: {{ $money($report['net']) }}</strong></p>
<p>A diferença não é o saldo do caixa. O fundo inicial e despesas não vinculadas a retiradas não entram neste relatório. PIX e cartões constam no relatório financeiro.</p>
<h2>Registros</h2>
<ul>@forelse ($report['rows'] as $row)
<li>{{ \Carbon\CarbonImmutable::parse($row->occurred_at, 'UTC')->setTimezone($timezone)->format('d/m/Y H:i') }} —
@if ($row->kind === 'sale') Venda <a href="{{ route('sale-history.show', $row->sale_id) }}">nº {{ $row->sale_id }}</a>
@else {{ $row->kind === 'deposit' ? 'Entrada' : 'Retirada' }} — {{ $row->description }} @endif
— {{ $money($row->amount_cents) }} — {{ $row->cash_session_id ? 'Caixa nº '.$row->cash_session_id : 'Sem caixa associado' }}</li>
@empty <li>Nenhuma movimentação encontrada.</li> @endforelse</ul>
<nav aria-label="Páginas das movimentações">@if ($report['rows']->previousPageUrl()) <a href="{{ $report['rows']->previousPageUrl() }}">Anterior</a> @endif @if ($report['rows']->nextPageUrl()) <a href="{{ $report['rows']->nextPageUrl() }}">Próxima</a> @endif</nav>
</main>@include('receivables.poll')
</body></html>
