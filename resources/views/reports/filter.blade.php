@if ($errors->any()) <div role="alert"><p>Informe um período válido com data inicial e final.</p></div> @endif
<form class="report-filter" method="get" action="{{ $action }}">
    <div class="report-filter__intro"><strong>Período de consulta</strong><span>Selecione as datas para atualizar o relatório.</span></div>
    <label class="report-filter__field">Data inicial <input type="date" name="start" required value="{{ old('start', $start) }}"></label>
    <label class="report-filter__field">Data final <input type="date" name="end" required value="{{ old('end', $end) }}"></label>
    <button type="submit">Consultar</button>
</form>
<p class="report__period">Período consultado: {{ \Carbon\CarbonImmutable::parse($start)->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($end)->format('d/m/Y') }}</p>
