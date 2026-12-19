<header class="site-header {{ request()->is('/') ? '' : 'site-header--internal' }}">
    <div class="site-header__inner">
        <a class="site-header__brand" href="{{ url('/') }}" aria-label="La Salteñita, início">
            <img class="site-header__logo" src="{{ asset('images/la-saltenita-logo.png') }}" alt="La Salteñita Empanadas">
        </a>
        <nav class="site-nav" aria-label="Navegação principal">
            <a class="site-nav__link {{ request()->routeIs('sales.*') ? 'site-nav__link--active' : '' }}" href="{{ route('sales.index') }}">Frente de caixa</a>
            <a class="site-nav__link {{ request()->routeIs('products.*', 'stock-entries.*', 'stock-losses.*') ? 'site-nav__link--active' : '' }}" href="{{ route('products.index') }}">Produtos e estoque</a>
            <a class="site-nav__link {{ request()->routeIs('cash-sessions.*') ? 'site-nav__link--active' : '' }}" href="{{ route('cash-sessions.index') }}">Caixa</a>
            <a class="site-nav__link {{ request()->routeIs('sale-history.*', 'sale-adjustments.*') ? 'site-nav__link--active' : '' }}" href="{{ route('sale-history.index') }}">Vendas</a>
            <a class="site-nav__link {{ request()->routeIs('expenses.*') ? 'site-nav__link--active' : '' }}" href="{{ route('expenses.index') }}">Despesas</a>
            <a class="site-nav__link {{ request()->routeIs('receivables.*') ? 'site-nav__link--active' : '' }}" href="{{ route('receivables.index') }}">Contas a receber</a>
            <a class="site-nav__link {{ request()->routeIs('reports.*') ? 'site-nav__link--active' : '' }}" href="{{ route('reports.financial') }}">Relatórios</a>
            <details class="site-nav__more">
                <summary>Mais</summary>
                <div class="site-nav__dropdown">
                    <a href="{{ route('payment-methods.index') }}">Taxas de pagamento</a>
                    <a href="{{ route('backups.index') }}">Backups</a>
                    <a href="{{ route('updates.index') }}">Central de atualizações</a>
                </div>
            </details>
            <button class="site-nav__fullscreen" type="button" data-fullscreen-toggle hidden aria-pressed="false">Tela cheia</button>
        </nav>
    </div>
</header>
<script src="{{ asset('js/fullscreen.js') }}" defer></script>
