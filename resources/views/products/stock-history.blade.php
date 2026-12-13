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
    @forelse ($entries as $entry)
        @php($total = $entry->quantity * $entry->unit_cost_cents)
        <article class="stock-entry">
            <h2 class="stock-entry__title">{{ $entry->origin === 'purchase' ? 'Compra' : 'Produção própria' }}</h2>
            <p>Registrada em {{ \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y H:i') }}</p>
            <p>Quantidade: {{ $entry->quantity }}</p>
            <p>Quantidade ainda disponível: {{ $entry->remaining_quantity }}</p>
            <p>Custo unitário: R$ {{ number_format(intdiv($entry->unit_cost_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($entry->unit_cost_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
            <p>Quantidade total × custo atual: R$ {{ number_format(intdiv($total, 100), 0, ',', '.') }},{{ str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT) }}</p>
            <p><a href="{{ route('stock-entries.edit', [$product, $entry->id]) }}">Corrigir entrada</a></p>
        </article>
    @empty
        <p>Nenhuma entrada registrada para este produto.</p>
    @endforelse
    <nav aria-label="Páginas do histórico">
        @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Anterior</a> @endif
        @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Próxima</a> @endif
    </nav>
</main>
@include('receivables.poll')
</body>
</html>
