<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Contas a receber</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="products">
<h1>Contas a receber</h1>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<p>A baixa automática registra o recebimento previsto no vencimento. O sistema não consulta o banco ou a operadora. A atualização ocorre enquanto o sistema está aberto ou quando for acessado novamente. Atualize a página para ver as alterações.</p>
<p>Dias úteis consideram segunda a sexta-feira, sem descontar feriados.</p>
<h2>Prazos para novas vendas</h2>
<form class="product-form" method="post" action="{{ route('receivables.terms') }}">@csrf @method('PUT')
@foreach ($terms as $term)
<fieldset><legend>{{ $term->name }}</legend>
<label class="product-form__field">Prazo <input type="number" min="0" max="3650" name="terms[{{ $term->code }}][days]" required value="{{ old('terms.'.$term->code.'.days', $term->days) }}"></label>
<label class="product-form__field">Tipo de dia <select name="terms[{{ $term->code }}][day_type]"><option value="calendar" @selected(old('terms.'.$term->code.'.day_type', $term->day_type) === 'calendar')>Corridos</option><option value="business" @selected(old('terms.'.$term->code.'.day_type', $term->day_type) === 'business')>Úteis</option></select></label>
</fieldset>
@endforeach
<p><button type="submit">Salvar prazos</button></p></form>
@php($money = fn ($cents) => 'R$ '.number_format(intdiv($cents, 100), 0, ',', '.').','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT))
<h2>Recebimentos</h2>
<p><strong>Valor líquido pendente: {{ $money($pending) }}</strong></p>
@forelse ($receivables as $receivable)
<article class="stock-entry">
<h3 class="stock-entry__title">Venda <a href="{{ route('sale-history.show', $receivable->sale_id) }}">nº {{ $receivable->sale_id }}</a> — {{ $receivable->payment_method_name }}</h3>
<p>Valor líquido: {{ $money($receivable->amount_cents - $receivable->fee_cents) }} — Vencimento: {{ \Carbon\CarbonImmutable::parse($receivable->due_on)->format('d/m/Y') }}</p>
@if ($receivable->received_on)
<p>{{ $receivable->settlement_type === 'automatic' ? 'Baixa automática prevista' : 'Baixa manual' }} em {{ \Carbon\CarbonImmutable::parse($receivable->received_on)->format('d/m/Y') }}</p>
<form method="post" action="{{ route('receivables.pending', $receivable->id) }}">@csrf <button type="submit">Marcar como pendente</button></form>
@else
<p>Pendente</p>
@if ($receivable->automatic_suspended)
<p>Baixa automática suspensa para este recebimento.</p>
<form method="post" action="{{ route('receivables.resume-automatic', $receivable->id) }}">@csrf <button type="submit">Reativar baixa automática</button></form>
@endif
<form class="product-form" method="post" action="{{ route('receivables.settle', $receivable->id) }}">@csrf
<label class="product-form__field">Data de recebimento <input type="date" name="received_on" required value="{{ \Carbon\CarbonImmutable::now(config('app.report_timezone'))->format('Y-m-d') }}"></label>
<button type="submit">Dar baixa manual</button></form>
@endif
</article>
@empty <p>Nenhuma conta a receber registrada.</p> @endforelse
<nav aria-label="Páginas de recebimentos">@if ($receivables->previousPageUrl()) <a href="{{ $receivables->previousPageUrl() }}">Anterior</a> @endif @if ($receivables->nextPageUrl()) <a href="{{ $receivables->nextPageUrl() }}">Próxima</a> @endif</nav>
<p>Para vendas anteriores à criação deste controle, os vencimentos foram calculados com os prazos padrão. As baixas automáticas são previsões e não confirmam o recebimento real.</p>
<p><a href="{{ url('/') }}">Voltar ao início</a></p>
</main>@include('receivables.poll')
</body></html>
