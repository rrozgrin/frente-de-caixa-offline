<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Caixa</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="page">
<header class="page__header"><div><p class="page__eyebrow">CAIXA / GESTÃO</p><h1>Abertura e fechamento de caixa</h1><p>Consulte o histórico e acompanhe as operações do caixa.</p></div></header>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
@php
    $money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
@endphp
@php
    $allowedTabs = ['historico', 'abertura', 'movimentacoes', 'fechamento'];
    $tab = in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'historico';
@endphp
<nav class="tabs" aria-label="Seções do caixa">
    <a class="tabs__link {{ $tab === 'historico' ? 'tabs__link--active' : '' }}" href="{{ route('cash-sessions.index') }}" @if ($tab === 'historico') aria-current="page" @endif>Histórico</a>
    <a class="tabs__link {{ $tab === 'abertura' ? 'tabs__link--active' : '' }}" href="{{ route('cash-sessions.index', ['tab' => 'abertura']) }}" @if ($tab === 'abertura') aria-current="page" @endif>Abertura</a>
    <a class="tabs__link {{ $tab === 'movimentacoes' ? 'tabs__link--active' : '' }}" href="{{ route('cash-sessions.index', ['tab' => 'movimentacoes']) }}" @if ($tab === 'movimentacoes') aria-current="page" @endif>Movimentações</a>
    <a class="tabs__link {{ $tab === 'fechamento' ? 'tabs__link--active' : '' }}" href="{{ route('cash-sessions.index', ['tab' => 'fechamento']) }}" @if ($tab === 'fechamento') aria-current="page" @endif>Fechamento</a>
</nav>
<section class="panel" aria-label="Histórico de caixas" @if ($tab !== 'historico') hidden @endif>
<h2>Caixas fechados</h2>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Caixa</th><th scope="col">Fechado em</th></tr></thead><tbody>@forelse ($history as $closed)<tr><td><a class="data-table__name" href="{{ route('cash-sessions.show', $closed->id) }}">Caixa nº {{ $closed->id }}</a></td><td>{{ \Carbon\CarbonImmutable::parse($closed->closed_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</td></tr>@empty <tr><td colspan="2" class="data-table__empty">Nenhum caixa fechado.</td></tr> @endforelse</tbody></table></div>
<nav aria-label="Páginas de caixas">@if ($history->previousPageUrl()) <a href="{{ $history->previousPageUrl() }}">Anterior</a> @endif @if ($history->nextPageUrl()) <a href="{{ $history->nextPageUrl() }}">Próxima</a> @endif</nav>
</section>
<section class="panel" aria-label="Abertura de caixa" @if ($tab !== 'abertura') hidden @endif>
@if ($session)
<h2>Caixa nº {{ $session->id }} aberto</h2>
<p>Valor inicial em dinheiro: {{ $money($session->opening_cash_cents) }}</p>
@else
<p>Nenhum caixa aberto. Somente vendas finalizadas enquanto o caixa estiver aberto serão associadas a ele.</p>
<form class="product-form" method="post" action="{{ route('cash-sessions.store') }}">@csrf
<label class="product-form__field">Valor inicial em dinheiro <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount', '0,00') }}"></label>
<button type="submit">Abrir caixa</button></form>
@endif
</section>
<section class="panel" aria-label="Movimentações do caixa" @if ($tab !== 'movimentacoes') hidden @endif>
@if ($session)
<h3>Registrar movimentação em dinheiro</h3>
<form class="product-form" method="post" action="{{ route('cash-sessions.movements.store', $session->id) }}">@csrf
<input type="hidden" name="operation_key" value="{{ old('operation_key', (string) \Illuminate\Support\Str::uuid()) }}">
<label class="product-form__field">Tipo <select name="type"><option value="deposit" @selected(old('type') === 'deposit')>Entrada</option><option value="withdrawal" @selected(old('type') === 'withdrawal')>Retirada</option></select></label>
<label class="product-form__field">Valor em reais <input name="movement_amount" inputmode="decimal" required placeholder="0,00" value="{{ old('movement_amount') }}"></label>
<label class="product-form__field">Descrição <input name="description" maxlength="255" required value="{{ old('description') }}"></label>
<button type="submit">Registrar movimentação</button></form>
@include('cash-sessions.movements')
@else
<p>Abra um caixa para registrar movimentações.</p>
@endif
</section>
<section class="panel" aria-label="Fechamento de caixa" @if ($tab !== 'fechamento') hidden @endif>
@if ($session)
<h2>Caixa nº {{ $session->id }} aberto</h2>
<p>Valor inicial em dinheiro: {{ $money($session->opening_cash_cents) }}</p>
<h3>Vendas registradas neste caixa</h3>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Forma</th><th scope="col">Valor registrado</th><th scope="col">Taxas</th><th scope="col">Líquido</th></tr></thead><tbody>
@forelse ($payments as $payment)
<tr><td>{{ $payment->payment_method_name }}</td><td class="data-table__number">{{ $money($payment->gross_cents) }}</td><td class="data-table__number">{{ $money($payment->fees_cents) }}</td><td class="data-table__number">{{ $money($payment->gross_cents - $payment->fees_cents) }}</td></tr>
@empty <tr><td colspan="4" class="data-table__empty">Nenhuma venda finalizada neste caixa.</td></tr> @endforelse
</tbody></table></div>
<div class="summary-card"><strong>Dinheiro esperado: {{ $money($expected) }}</strong></div>
<p>O valor esperado considera o fundo inicial, as vendas em dinheiro e as movimentações registradas. Despesas não são incluídas automaticamente.</p>
<form class="product-form" method="post" action="{{ route('cash-sessions.close', $session->id) }}">@csrf
<label class="product-form__field">Dinheiro contado em reais <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount') }}"></label>
<button type="submit">Fechar caixa</button></form>
@else
<p>Nenhum caixa aberto para fechamento.</p>
@endif
</section>

</main>@include('receivables.poll')
</body></html>
