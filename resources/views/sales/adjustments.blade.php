<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corrigir custos e taxas</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="sales-history">
    <header class="sales-history__header"><div><p class="sales-history__eyebrow">VENDAS / CORREÇÃO</p><h1>Corrigir custos e taxas</h1><p>Selecione o período e informe somente os valores que deseja corrigir.</p></div><a class="sales-history__checkout-link" href="{{ route('sale-history.index') }}">Voltar ao histórico</a></header>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <section class="sales-history__filters">
        <h2>Período das vendas</h2>
        <form class="sales-history__filter-form" method="get" action="{{ route('sale-adjustments.index') }}">
            <label class="sales-history__field">Data inicial <input type="date" name="start" value="{{ $start }}" required></label>
            <label class="sales-history__field">Data final <input type="date" name="end" value="{{ $end }}" required></label>
            <div class="sales-history__filter-actions"><button type="submit">Consultar</button></div>
        </form>
        <p class="sales-history__note">A consulta usa a data da venda, inclusive quando ela foi lançada retroativamente.</p>
    </section>
    <form method="post" action="{{ route('sale-adjustments.preview') }}">
        @csrf <input type="hidden" name="start" value="{{ $start }}"><input type="hidden" name="end" value="{{ $end }}">
        <section class="sales-history__results">
            <h2>Produtos vendidos</h2>
            <p>Informe o novo custo unitário. Ele será aplicado a todas as unidades vendidas do produto no período.</p>
            <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Produto</th><th>Unidades</th><th>Novo custo por unidade (R$)</th></tr></thead><tbody>
            @forelse ($products as $id => $rows)
                <tr><td>{{ $rows->first()['product_name'] }}</td><td>{{ $rows->sum('quantity') }}</td><td><input name="costs[{{ $id }}]" inputmode="decimal" placeholder="Sem alteração" value="{{ old('costs.'.$id) }}" aria-label="Novo custo unitário de {{ $rows->first()['product_name'] }}"></td></tr>
            @empty <tr><td colspan="3">Nenhum produto vendido no período.</td></tr> @endforelse
            </tbody></table></div>
        </section>
        <section class="sales-history__results">
            <h2>Formas de pagamento</h2>
            <p>Informe a taxa percentual para os pagamentos registrados no período. Deixe em branco para manter a taxa atual.</p>
            <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Forma de pagamento</th><th>Pagamentos</th><th>Nova taxa (%)</th></tr></thead><tbody>
            @forelse ($payments as $id => $rows)
                <tr><td>{{ $rows->first()['payment_method_name'] }}</td><td>{{ $rows->count() }}</td><td><input name="fees[{{ $id }}]" inputmode="decimal" placeholder="Sem alteração" value="{{ old('fees.'.$id) }}" aria-label="Nova taxa de {{ $rows->first()['payment_method_name'] }}"></td></tr>
            @empty <tr><td colspan="3">Nenhum pagamento no período.</td></tr> @endforelse
            </tbody></table></div>
            <p class="sales-history__note">Use vírgula ou ponto e até duas casas decimais. Para zerar um custo ou taxa, informe 0.</p>
            <button type="submit">Conferir alterações</button>
        </section>
    </form>
</main>
@include('receivables.poll')
</body></html>
