<nav class="report-nav" aria-label="Tipos de relatório">
    <a class="report-nav__link {{ request()->routeIs('reports.financial') ? 'report-nav__link--active' : '' }}" href="{{ route('reports.financial') }}">Financeiro</a>
    <a class="report-nav__link {{ request()->routeIs('reports.cash-flow') ? 'report-nav__link--active' : '' }}" href="{{ route('reports.cash-flow') }}">Fluxo financeiro</a>
    <a class="report-nav__link {{ request()->routeIs('reports.cash-movements') ? 'report-nav__link--active' : '' }}" href="{{ route('reports.cash-movements') }}">Movimentações em dinheiro</a>
    <a class="report-nav__link {{ request()->routeIs('reports.product-sales') ? 'report-nav__link--active' : '' }}" href="{{ route('reports.product-sales') }}">Vendas por produto</a>
</nav>
