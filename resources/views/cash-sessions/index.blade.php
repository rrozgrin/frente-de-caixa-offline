<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Caixa</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="products">
<h1>Abertura e fechamento de caixa</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
@php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
@if ($session)
<h2>Caixa nº {{ $session->id }} aberto</h2>
<p>Valor inicial em dinheiro: {{ $money($session->opening_cash_cents) }}</p>
<h3>Vendas registradas neste caixa</h3>
@forelse ($payments as $payment)
<p>{{ $payment->payment_method_name }} — {{ $money($payment->gross_cents) }} — taxas {{ $money($payment->fees_cents) }} — líquido {{ $money($payment->gross_cents - $payment->fees_cents) }}</p>
@empty <p>Nenhuma venda finalizada neste caixa.</p> @endforelse
<p><strong>Dinheiro esperado: {{ $money($expected) }}</strong></p>
<p>O valor esperado soma o fundo inicial e as vendas em dinheiro. Retiradas e despesas ainda não são incluídas automaticamente.</p>
<form class="product-form" method="post" action="{{ route('cash-sessions.close', $session->id) }}">@csrf
<label class="product-form__field">Dinheiro contado em reais <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount') }}"></label>
<button type="submit">Fechar caixa</button></form>
@else
<p>Nenhum caixa aberto. Somente vendas finalizadas enquanto o caixa estiver aberto serão associadas a ele.</p>
<form class="product-form" method="post" action="{{ route('cash-sessions.store') }}">@csrf
<label class="product-form__field">Valor inicial em dinheiro <input name="amount" inputmode="decimal" required placeholder="0,00" value="{{ old('amount', '0,00') }}"></label>
<button type="submit">Abrir caixa</button></form>
@endif
<h2>Caixas fechados</h2>
<ul>@forelse ($history as $closed)<li><a href="{{ route('cash-sessions.show', $closed->id) }}">Caixa nº {{ $closed->id }}</a> — {{ \Carbon\CarbonImmutable::parse($closed->closed_at, 'UTC')->setTimezone(config('app.report_timezone'))->format('d/m/Y H:i') }}</li>@empty <li>Nenhum caixa fechado.</li> @endforelse</ul>
<nav aria-label="Páginas de caixas">@if ($history->previousPageUrl()) <a href="{{ $history->previousPageUrl() }}">Anterior</a> @endif @if ($history->nextPageUrl()) <a href="{{ $history->nextPageUrl() }}">Próxima</a> @endif</nav>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
</main></body></html>
