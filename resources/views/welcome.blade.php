<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>La Salteñita</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')

    <main class="welcome">
        <section class="welcome__intro">
            <div>
                <p class="welcome__eyebrow">LA SALTEÑITA · EMPANADAS</p>
                <h1 class="welcome__title">Tudo pronto para<br>o seu dia.</h1>
                <p class="welcome__message">Vendas, estoque e finanças em um só lugar.</p>
                <a class="welcome__primary" href="{{ route('sales.index') }}">Abrir frente de caixa <span aria-hidden="true">↗</span></a>
            </div>
            <div class="welcome__intro-mark" aria-hidden="true">LS<span>✳</span></div>
        </section>

        <section class="welcome__section" aria-labelledby="operations-title">
            <div class="welcome__section-heading"><div><p class="welcome__eyebrow">SEU DIA A DIA</p><h2 id="operations-title">Operação da loja</h2></div><span>ACESSO RÁPIDO</span></div>
            <nav class="welcome__grid" aria-label="Operação da loja">
                <a class="welcome-card welcome-card--highlight" href="{{ route('sales.index') }}"><span class="welcome-card__number">01 / VENDAS</span><span class="welcome-card__title">Frente de caixa <span aria-hidden="true">↗</span></span><span class="welcome-card__description">Inicie e finalize vendas.</span></a>
                <a class="welcome-card" href="{{ route('products.index') }}"><span class="welcome-card__number">02 / ESTOQUE</span><span class="welcome-card__title">Produtos <span aria-hidden="true">↗</span></span><span class="welcome-card__description">Produtos, entradas e perdas.</span></a>
                <a class="welcome-card" href="{{ route('cash-sessions.index') }}"><span class="welcome-card__number">03 / CAIXA</span><span class="welcome-card__title">Abertura e fechamento <span aria-hidden="true">↗</span></span><span class="welcome-card__description">Acompanhe o movimento do caixa.</span></a>
                <a class="welcome-card" href="{{ route('sale-history.index') }}"><span class="welcome-card__number">04 / CONSULTA</span><span class="welcome-card__title">Histórico de vendas <span aria-hidden="true">↗</span></span><span class="welcome-card__description">Consulte as vendas registradas.</span></a>
            </nav>
        </section>

        <section class="welcome__section" aria-labelledby="management-title">
            <div class="welcome__section-heading"><div><p class="welcome__eyebrow">ACOMPANHAMENTO</p><h2 id="management-title">Gestão e configurações</h2></div></div>
            <nav class="welcome__links" aria-label="Gestão e configurações">
                <a href="{{ route('expenses.index') }}">Despesas <span aria-hidden="true">↗</span></a>
                <a href="{{ route('receivables.index') }}">Contas a receber <span aria-hidden="true">↗</span></a>
                <a href="{{ route('reports.financial') }}">Relatório financeiro <span aria-hidden="true">↗</span></a>
                <a href="{{ route('payment-methods.index') }}">Taxas de pagamento <span aria-hidden="true">↗</span></a>
                <a href="{{ route('backups.index') }}">Backups <span aria-hidden="true">↗</span></a>
            </nav>
        </section>
        <footer class="welcome__footer">LA SALTEÑITA <span>Feito para acompanhar o seu negócio.</span></footer>
    </main>
@include('receivables.poll')
</body>
</html>
