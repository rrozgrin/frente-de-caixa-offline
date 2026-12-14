<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Contas a receber</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="page">
<header class="page__header"><div><p class="page__eyebrow">FINANCEIRO</p><h1>Contas a receber</h1></div></header>
@php
    $tab = request('tab') === 'prazos' ? 'prazos' : 'recebimentos';
@endphp
<nav class="tabs" aria-label="Seções de contas a receber">
<a class="tabs__link {{ $tab === 'recebimentos' ? 'tabs__link--active' : '' }}" href="{{ route('receivables.index') }}" @if ($tab === 'recebimentos') aria-current="page" @endif>Recebimentos</a>
<a class="tabs__link {{ $tab === 'prazos' ? 'tabs__link--active' : '' }}" href="{{ route('receivables.index', ['tab' => 'prazos']) }}" @if ($tab === 'prazos') aria-current="page" @endif>Prazos</a>
</nav>
@if (session('status')) <p role="status">{{ session('status') }}</p> @endif
@if ($errors->any()) <div role="alert"><p>Confira os dados informados.</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<section class="panel" aria-label="Prazos para novas vendas" @if ($tab !== 'prazos') hidden @endif>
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
</section>
<section class="panel" aria-label="Lista de recebimentos" @if ($tab !== 'recebimentos') hidden @endif>
@php($money = fn ($cents) => 'R$ '.number_format(intdiv($cents, 100), 0, ',', '.').','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT))
<h2>Recebimentos</h2>
<p><strong>Valor líquido pendente: {{ $money($pending) }}</strong></p>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Venda</th><th scope="col">Forma</th><th scope="col">Valor líquido</th><th scope="col">Vencimento</th><th scope="col">Situação</th><th scope="col">Ações</th></tr></thead><tbody>
@forelse ($receivables as $receivable)
<tr><td><a class="data-table__name" href="{{ route('sale-history.show', $receivable->sale_id) }}">Venda nº {{ $receivable->sale_id }}</a></td><td>{{ $receivable->payment_method_name }}</td><td class="data-table__number">{{ $money($receivable->amount_cents - $receivable->fee_cents) }}</td><td>{{ \Carbon\CarbonImmutable::parse($receivable->due_on)->format('d/m/Y') }}</td><td>
@if ($receivable->received_on)
{{ $receivable->settlement_type === 'automatic' ? 'Baixa automática prevista' : 'Baixa manual' }} em {{ \Carbon\CarbonImmutable::parse($receivable->received_on)->format('d/m/Y') }}
@else Pendente @if ($receivable->automatic_suspended) <p>Baixa automática suspensa para este recebimento.</p> @endif @endif
</td><td>
@if ($receivable->received_on)
<form method="post" action="{{ route('receivables.pending', $receivable->id) }}">@csrf <button class="data-table__icon-action" type="submit" title="Marcar como pendente: venda nº {{ $receivable->sale_id }}" aria-label="Marcar como pendente: venda nº {{ $receivable->sale_id }}">@include('table-icon', ['icon' => 'undo'])</button></form>
@else
@if ($receivable->automatic_suspended)
<form method="post" action="{{ route('receivables.resume-automatic', $receivable->id) }}">@csrf <button class="data-table__icon-action" type="submit" title="Reativar baixa automática: venda nº {{ $receivable->sale_id }}" aria-label="Reativar baixa automática: venda nº {{ $receivable->sale_id }}">@include('table-icon', ['icon' => 'resume'])</button></form>
@endif
<form class="data-table__form" method="post" action="{{ route('receivables.settle', $receivable->id) }}">@csrf
<label>Data de recebimento <input type="date" name="received_on" required value="{{ \Carbon\CarbonImmutable::now(config('app.report_timezone'))->format('Y-m-d') }}"></label>
<button class="data-table__icon-action" type="submit" title="Dar baixa manual: venda nº {{ $receivable->sale_id }}" aria-label="Dar baixa manual: venda nº {{ $receivable->sale_id }}">@include('table-icon', ['icon' => 'confirm'])</button></form>
@endif
</td></tr>
@empty <tr><td colspan="6" class="data-table__empty">Nenhuma conta a receber registrada.</td></tr> @endforelse
</tbody></table></div>
<nav aria-label="Páginas de recebimentos">@if ($receivables->previousPageUrl()) <a href="{{ $receivables->previousPageUrl() }}">Anterior</a> @endif @if ($receivables->nextPageUrl()) <a href="{{ $receivables->nextPageUrl() }}">Próxima</a> @endif</nav>
<p>Para vendas anteriores à criação deste controle, os vencimentos foram calculados com os prazos padrão. As baixas automáticas são previsões e não confirmam o recebimento real.</p>
</section>
</main>@include('receivables.poll')
</body></html>
