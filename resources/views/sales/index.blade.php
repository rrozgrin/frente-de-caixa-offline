<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Frente de caixa</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')

<main class="checkout">
    <header class="checkout__header">
        <div><p class="checkout__eyebrow">OPERAÇÃO DA LOJA</p><h1>Frente de caixa</h1><p class="checkout__subtitle">Selecione os produtos e acompanhe a venda em tempo real.</p></div>
        @if ($sale) <span class="checkout__status">Venda nº {{ $sale->id }} aberta.</span> @endif
    </header>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if (! $cashSessionOpen) <p class="checkout__notice">Não há caixa aberto. Vendas finalizadas agora não entrarão em um fechamento. <a href="{{ route('cash-sessions.index') }}">Abrir caixa</a></p> @endif
    @if ($errors->any()) <div class="checkout__error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    @if ($sale)
        <div class="checkout__layout">
            <section class="checkout__panel" aria-labelledby="products-title">
                <div class="checkout__panel-heading"><div><p class="checkout__eyebrow">CATÁLOGO</p><h2 id="products-title">Produtos</h2></div><span class="checkout__panel-caption">Selecione as quantidades</span></div>
                <label class="checkout__search-label" for="sale-search">Buscar por nome ou código</label>
                <input class="checkout__search" id="sale-search" type="search" placeholder="Nome, código interno ou código de barras" data-sale-search>
                <p class="checkout__hint">Selecione a quantidade ou digite um código e pressione Enter para adicionar uma unidade.</p>
                <div class="sale-products" data-sale-products tabindex="0" role="region" aria-label="Lista de produtos">
                    @forelse ($products as $product)
                        <div class="sale-product" data-product-id="{{ $product->id }}" data-search="{{ $product->name }} {{ $product->internal_code }} {{ $product->barcode }}" data-barcode="{{ $product->barcode }}" data-internal-code="{{ $product->internal_code }}" data-available="{{ $product->active && $product->stock_quantity > 0 ? '1' : '0' }}" data-url="{{ route('sales.items.update', [$sale, $product]) }}">
                            <strong class="sale-product__name">{{ $product->name }}</strong>
                            @if ($product->internal_code) <span class="sale-product__code">Código {{ $product->internal_code }}</span> @endif
                            @if (! $product->active || $product->stock_quantity < 1) <p>Produto indisponível. Remova-o da venda.</p> @endif
                            <p class="sale-product__price">R$ {{ number_format(intdiv($product->price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($product->price_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
                            @if (isset($items[$product->id]) && $items[$product->id]->unit_price_cents !== $product->price_cents)
                                <p class="sale-product__stock">Preço registrado nesta venda: R$ {{ number_format(intdiv($items[$product->id]->unit_price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($items[$product->id]->unit_price_cents % 100), 2, '0', STR_PAD_LEFT) }}</p>
                            @endif
                            <p class="sale-product__stock"><span class="sale-product__stock-dot" aria-hidden="true"></span>Disponível: {{ $product->stock_quantity }}</p>
                            <label class="sale-product__label" for="quantity-{{ $product->id }}">Quantidade na venda</label>
                            <div class="sale-product__controls"><button type="button" data-change="-1" aria-label="Diminuir {{ $product->name }}">−</button>
                            <input id="quantity-{{ $product->id }}" data-quantity type="number" min="0" max="{{ $product->stock_quantity }}" value="{{ $items[$product->id]->quantity ?? 0 }}">
                            <button type="button" data-change="1" aria-label="Aumentar {{ $product->name }}">+</button></div>
                        </div>
                    @empty <p>Nenhum produto disponível em estoque.</p> @endforelse
                </div>
                <p class="checkout__hint" data-search-empty hidden>Nenhum produto encontrado.</p>
                <p class="checkout__saving" role="status" data-sale-saving hidden>Salvando alteração...</p>
                <p class="checkout__error" role="alert" data-sale-error></p>
            </section>
            <section class="checkout__panel checkout__summary" aria-labelledby="sale-title">
                <div class="checkout__panel-heading"><div><p class="checkout__eyebrow">PEDIDO Nº {{ $sale->id }}</p><h2 id="sale-title">Venda atual</h2></div><span class="checkout__panel-caption" data-sale-count>{{ $items->sum('quantity') }} {{ $items->sum('quantity') === 1 ? 'item' : 'itens' }}</span></div>
                <p class="checkout__hint">Confira os itens antes de finalizar.</p>
                <p class="checkout__empty" data-sale-empty @if ($items->isNotEmpty()) hidden @endif>Nenhum produto adicionado. Selecione os produtos ao lado para iniciar a venda.</p>
                <ul class="checkout__items" data-sale-items tabindex="0" aria-label="Itens da venda">
                    @foreach ($items as $item)
                        @php($subtotal = $item->quantity * $item->unit_price_cents)
                        <li class="checkout-item"><div><strong class="checkout-item__name">{{ $item->product_name }}</strong><span class="checkout-item__detail">{{ $item->quantity }} × R$ {{ number_format(intdiv($item->unit_price_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($item->unit_price_cents % 100), 2, '0', STR_PAD_LEFT) }}</span></div><strong class="checkout-item__subtotal">R$ {{ number_format(intdiv($subtotal, 100), 0, ',', '.') }},{{ str_pad((string) ($subtotal % 100), 2, '0', STR_PAD_LEFT) }}</strong></li>
                    @endforeach
                </ul>
                <div class="checkout__total"><span>Total da venda</span><strong data-sale-total data-cents="{{ $sale->total_cents }}">R$ {{ number_format(intdiv($sale->total_cents, 100), 0, ',', '.') }},{{ str_pad((string) ($sale->total_cents % 100), 2, '0', STR_PAD_LEFT) }}</strong></div>
                <form class="product-form" method="post" action="{{ route('sales.finalize', $sale) }}" data-finalize-form>
                    @csrf
                    <h3 class="checkout__payment-title">Pagamento</h3>
                    <p class="checkout__hint">Para dividir o pagamento, adicione as formas e informe o valor de cada parte. Com uma única forma, deixe o valor em branco para usar o total da venda.</p>
                    @php($paymentRows = is_array(old('payments')) && count(old('payments')) ? old('payments') : [['payment_method' => 'cash']])
                    <div data-payment-rows>
                        @foreach ($paymentRows as $payment)
                            @include('sales.payment-row', ['index' => $loop->index, 'payment' => is_array($payment) ? $payment : []])
                        @endforeach
                    </div>
                    <template data-payment-template>@include('sales.payment-row', ['index' => '__INDEX__', 'payment' => []])</template>
                    <button type="button" data-add-payment>Adicionar forma de pagamento</button>
                    <p aria-live="polite" data-payment-summary></p>
                    <button type="submit" data-finalize-button>Finalizar venda</button>
                </form>
                <form method="post" action="{{ route('sales.clear', $sale) }}" data-clear-sale-form>@csrf<button class="checkout__clear" type="submit" data-clear-sale-button>Limpar e recomeçar venda</button></form>
                <form method="post" action="{{ route('sales.cancel', $sale) }}">@csrf<button class="checkout__cancel" type="submit">Cancelar venda</button></form>
            </section>
        </div>
    @else
        <section class="checkout__panel checkout__start"><p class="checkout__eyebrow">PRONTO PARA COMEÇAR?</p><h2>Nenhuma venda aberta.</h2><p>Inicie uma venda para selecionar os produtos e registrar o pagamento.</p><form method="post" action="{{ route('sales.store') }}">@csrf<button type="submit">Iniciar venda →</button></form></section>
    @endif
</main>
@if ($sale)<script src="{{ asset('js/sale.js') }}" defer></script>@endif
@include('receivables.poll')
</body>
</html>
