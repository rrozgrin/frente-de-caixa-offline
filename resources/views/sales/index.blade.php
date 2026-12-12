<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Frente de caixa</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body><main class="products">
    <h1>Frente de caixa</h1>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($sale)
        <p>Venda nº {{ $sale->id }} aberta.</p>
        <p>O registro de itens e o pagamento estarão disponíveis nas próximas etapas.</p>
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
</main></body>
</html>
