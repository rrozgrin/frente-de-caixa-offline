<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vendas por produto</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@include('navigation')
<main class="report">
    <header class="report__header"><div><p class="report__eyebrow">RELATÓRIOS / PRODUTOS</p><h1>Vendas por produto</h1><p>Conheça o desempenho dos produtos vendidos no período.</p></div></header>
    @include('reports.navigation')
    @include('reports.filter', ['action' => route('reports.product-sales')])
    @php($money = fn ($cents) => ($cents < 0 ? '- R$ ' : 'R$ ').number_format(intdiv(abs($cents), 100), 0, ',', '.').','.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT))
    <section class="report__section" aria-labelledby="products-report-title">
        <div class="report__section-heading"><div><p class="report__eyebrow">DETALHAMENTO</p><h2 id="products-report-title">Produtos vendidos</h2></div><span>Datas no horário {{ $timezone }}</span></div>
        <p class="report__description">Vendas finalizadas no período. O nome corresponde ao registrado na venda.</p>
        <div class="report__details">
            @forelse ($products as $product)
                <article class="report-detail report-detail--product"><h3>{{ $product->product_name }}</h3><div class="report-detail__values"><p>Quantidade vendida: {{ $product->units }}</p><p>Faturamento: {{ $money($product->revenue_cents) }}</p>
                    @if ($product->incomplete_items === 0)
                        <p>Custo dos produtos vendidos: {{ $money($product->cost_cents) }}</p><p>Faturamento menos custo dos produtos: {{ $money($product->revenue_cents - $product->cost_cents) }}</p>
                    @else <p>O custo está incompleto para este produto. Confira os registros de estoque.</p> @endif
                </div></article>
            @empty <p class="report__empty">Nenhuma venda finalizada no período.</p> @endforelse
        </div>
        <p class="report__note">O valor após custo não inclui taxas, perdas ou despesas gerais.</p>
        <nav class="report__pagination" aria-label="Páginas do relatório">@if ($products->previousPageUrl()) <a href="{{ $products->previousPageUrl() }}">Anterior</a> @endif @if ($products->nextPageUrl()) <a href="{{ $products->nextPageUrl() }}">Próxima</a> @endif</nav>
    </section>
</main>@include('receivables.poll')
</body></html>
