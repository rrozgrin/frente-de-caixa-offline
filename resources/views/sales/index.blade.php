<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Frente de caixa</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body><main class="products">
    <h1>Frente de caixa</h1>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($sale)
        <p>Venda nº {{ $sale->id }} aberta.</p>
        <div class="sale-products" data-sale-products>
            @forelse ($products as $product)
                <div class="sale-product" data-product-id="{{ $product->id }}" data-url="{{ route('sales.items.update', [$sale, $product]) }}">
                    <strong>{{ $product->name }}</strong>
                    @if (! $product->active || $product->stock_quantity < 1) <p>Produto indisponível. Remova-o da venda.</p> @endif
                    <p>Disponível: {{ $product->stock_quantity }} | R$ {{ number_format(intdiv($product->price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
                    <label for="quantity-{{ $product->id }}">Quantidade na venda</label>
                    <div><button type="button" data-change="-1" aria-label="Diminuir {{ $product->name }}">−</button>
                    <input id="quantity-{{ $product->id }}" data-quantity type="number" min="0" max="{{ $product->stock_quantity }}" value="{{ $items[$product->id]->quantity ?? 0 }}">
                    <button type="button" data-change="1" aria-label="Aumentar {{ $product->name }}">+</button></div>
                </div>
            @empty <p>Nenhum produto disponível em estoque.</p> @endforelse
        </div>
        <p role="alert" data-sale-error></p>
        <h2>Itens da venda</h2>
        <ul data-sale-items>
            @foreach ($items as $item)
                @php($subtotal = $item->quantity * $item->unit_price_cents)
                <li>{{ $item->product_name }} — {{ $item->quantity }} × R$ {{ number_format(intdiv($item->unit_price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($item->unit_price_cents % 100), 2, '0', STR_PAD_LEFT) }} — subtotal R$ {{ number_format(intdiv($subtotal, 100), 0, ',', '.') }},{{ str_pad((string) ($subtotal % 100), 2, '0', STR_PAD_LEFT) }}</li>
            @endforeach
        </ul>
        <p>Total: <strong data-sale-total>R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</strong></p>
        <p>O pagamento estará disponível em uma próxima etapa.</p>
        <form method="post" action="{{ route('sales.cancel', $sale) }}">
            @csrf
            <button type="submit">Cancelar venda</button>
        </form>
    @else
        <p>Nenhuma venda aberta.</p>
        <form method="post" action="{{ route('sales.store') }}">
            @csrf
            <button type="submit">Iniciar venda</button>
        </form>
    @endif
    <p><a href="{{ url('/') }}">Voltar ao início</a></p>
</main>
@if ($sale)<script src="{{ asset('js/sale.js') }}" defer></script>@endif
</body>
</html>
