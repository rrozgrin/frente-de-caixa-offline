<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Caixa fechado</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
<main class="cash-report">
    <header class="cash-report__header">
        <div><a class="cash-report__back" href="{{ route('cash-sessions.index') }}">← Voltar ao caixa</a><p class="cash-report__eyebrow">CAIXA / FECHAMENTO</p><h1>Caixa nº {{ $session->id }} fechado</h1><p class="cash-report__description">Aberto em {{ \Carbon\CarbonImmutable::parse($session->opened_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }} e fechado em {{ \Carbon\CarbonImmutable::parse($session->closed_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}.</p></div>
        <a class="cash-report__download" href="{{ route('cash-sessions.pdf', $session->id) }}">↓ Exportar PDF</a>
    </header>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
    <section class="cash-report__section" aria-labelledby="cash-summary-title">
        <div class="cash-report__heading"><div><p class="cash-report__eyebrow">CONFERÊNCIA</p><h2 id="cash-summary-title">Resumo do caixa</h2></div><span>Valores em dinheiro</span></div>
        <div class="cash-report__metrics">
            <div class="cash-report__metric"><span>Valor inicial</span><strong>{{ $money($session->opening_cash_cents) }}</strong></div>
            <div class="cash-report__metric"><span>Dinheiro esperado</span><strong>{{ $money($session->expected_cash_cents) }}</strong></div>
            <div class="cash-report__metric"><span>Dinheiro contado</span><strong>{{ $money($session->counted_cash_cents) }}</strong></div>
        </div>
        <p class="cash-report__difference"><strong>Diferença (contado menos esperado): {{ $money($session->counted_cash_cents - $session->expected_cash_cents) }}</strong></p>
        <p class="cash-report__note">O valor esperado inclui as movimentações registradas. Despesas não são incluídas automaticamente.</p>
    </section>
    <section class="cash-report__section" aria-labelledby="cash-payments-title">
        <div class="cash-report__heading"><div><p class="cash-report__eyebrow">VENDAS</p><h2 id="cash-payments-title">Vendas por forma de pagamento</h2></div></div>
        <div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Forma</th><th scope="col">Valor registrado</th><th scope="col">Taxas</th><th scope="col">Líquido</th></tr></thead><tbody>
        @forelse ($payments as $payment)<tr><td><strong>{{ $payment->payment_method_name }}</strong></td><td class="data-table__number">{{ $money($payment->gross_cents) }}</td><td class="data-table__number">{{ $money($payment->fees_cents) }}</td><td class="data-table__number">{{ $money($payment->gross_cents - $payment->fees_cents) }}</td></tr>@empty <tr><td colspan="4" class="data-table__empty">Nenhuma venda finalizada neste caixa.</td></tr> @endforelse
        </tbody></table></div>
        <p class="cash-report__note">Valores de PIX e cartões são registros do PDV e não confirmam o recebimento pela instituição financeira.</p>
    </section>
    <section class="cash-report__section" aria-label="Detalhamento das movimentações">@include('cash-sessions.movements')</section>
</main>@include('receivables.poll')
</body></html>
