<nav class="tabs" aria-label="Tipos de relatório">
    <a class="tabs__link {{ request()->routeIs('reports.financial') ? 'tabs__link--active' : '' }}" href="{{ route('reports.financial') }}">Financeiro</a>
    <a class="tabs__link {{ request()->routeIs('reports.cash-flow') ? 'tabs__link--active' : '' }}" href="{{ route('reports.cash-flow') }}">Fluxo financeiro</a>
    <a class="tabs__link {{ request()->routeIs('reports.cash-movements') ? 'tabs__link--active' : '' }}" href="{{ route('reports.cash-movements') }}">Movimentações em dinheiro</a>
    <a class="tabs__link {{ request()->routeIs('reports.product-sales') ? 'tabs__link--active' : '' }}" href="{{ route('reports.product-sales') }}">Vendas por produto</a>
</nav>
