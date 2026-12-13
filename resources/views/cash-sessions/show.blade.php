<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Caixa fechado</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<h1>Caixa nº {{ $session->id }} fechado</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
<p>Aberto em {{ \Carbon\CarbonImmutable::parse($session->opened_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }} e fechado em {{ \Carbon\CarbonImmutable::parse($session->closed_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}.</p>
<p>Valor inicial: {{ $money($session->opening_cash_cents) }}</p>
<h2>Vendas por forma de pagamento</h2>
@forelse ($payments as $payment)<p>{{ $payment->payment_method_name }} — {{ $money($payment->gross_cents) }} — taxas {{ $money($payment->fees_cents) }} — líquido {{ $money($payment->gross_cents - $payment->fees_cents) }}</p>@empty <p>Nenhuma venda finalizada neste caixa.</p> @endforelse
<p>Dinheiro esperado: {{ $money($session->expected_cash_cents) }}</p>
<p>Dinheiro contado: {{ $money($session->counted_cash_cents) }}</p>
<p><strong>Diferença (contado menos esperado): {{ $money($session->counted_cash_cents - $session->expected_cash_cents) }}</strong></p>
@include('cash-sessions.movements')
<p>O esperado inclui as movimentações registradas. Despesas não são incluídas automaticamente. Valores de PIX e cartões são registros do PDV e não confirmam o recebimento pela instituição financeira.</p>
<p><a href="{{ route('cash-sessions.index') }}">Voltar ao caixa</a></p>
</main>@include('receivables.poll')
</body></html>
