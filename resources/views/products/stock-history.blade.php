<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histórico de entradas</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')

<main class="products">
    <h1>Histórico de entradas</h1>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    <p>{{ $product->name }} — Estoque atual: {{ $product->stock_quantity }}</p>
    <p><a href="{{ route('stock-entries.create', $product) }}">Registrar entrada</a> | <a href="{{ route('products.index') }}">Voltar aos produtos</a></p>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th scope="col">Origem</th><th scope="col">Data e hora</th><th scope="col">Quantidade</th><th scope="col">Disponível</th><th scope="col">Custo unitário</th><th scope="col">Quantidade total × custo atual</th><th scope="col">Ação</th></tr></thead><tbody>
    @forelse ($entries as $entry)
        @php($total = $entry->quantity * $entry->unit_cost_cents)
        <tr><td>{{ $entry->origin === 'purchase' ? 'Compra' : 'Produção própria' }}</td><td>{{ \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y H:i') }}</td><td>{{ $entry->quantity }}</td><td>{{ $entry->remaining_quantity }}</td><td class="data-table__number">R$ {{ number_format(intdiv($entry->unit_cost_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($entry->unit_cost_cents % 100), 2, '0', STR_PAD_LEFT) }}</td><td class="data-table__number">R$ {{ number_format(intdiv($total, 100), 0, ',', '.') }},{{ str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT) }}</td><td><a class="data-table__icon-action" href="{{ route('stock-entries.edit', [$product, $entry->id]) }}" title="Corrigir entrada nº {{ $entry->id }}" aria-label="Corrigir entrada nº {{ $entry->id }}">@include('table-icon', ['icon' => 'edit'])</a></td></tr>
    @empty <tr><td colspan="7" class="data-table__empty">Nenhuma entrada registrada para este produto.</td></tr> @endforelse
    </tbody></table></div>
    <nav aria-label="Páginas do histórico">
        @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Anterior</a> @endif
        @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Próxima</a> @endif
    </nav>
</main>
@include('receivables.poll')
</body>
</html>
