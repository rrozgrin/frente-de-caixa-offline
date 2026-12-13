<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>La Salteñita</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="welcome">
        <h1 class="welcome__title">La Salteñita</h1>
        <p class="welcome__message">O ponto de venda está em desenvolvimento.</p>
        <a href="{{ route('products.index') }}">Produtos</a>
        <a href="{{ route('sales.index') }}">Frente de caixa</a>
        <a href="{{ route('cash-sessions.index') }}">Abertura e fechamento de caixa</a>
        <a href="{{ route('sale-history.index') }}">Histórico de vendas</a>
        <a href="{{ route('expenses.index') }}">Despesas</a>
        <a href="{{ route('receivables.index') }}">Contas a receber</a>
        <a href="{{ route('reports.financial') }}">Relatório financeiro</a>
        <a href="{{ route('backups.index') }}">Backups</a>
        <a href="{{ route('payment-methods.index') }}">Taxas de pagamento</a>
    </main>
@include('receivables.poll')
</body>
</html>
