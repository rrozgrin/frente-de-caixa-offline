<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Central de atualizações</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@include('navigation')
<main class="report">
    <header class="report__header">
        <div><h1>Central de atualizações</h1><p>Instale novas versões a partir de um pacote ZIP assinado, mesmo sem internet.</p></div>
    </header>

    <section class="report__section" aria-labelledby="update-status">
        <h2 id="update-status">Instalação atual</h2>
        <p>Versão instalada <strong>{{ $version }}</strong></p>
        <p>{{ $trustedKeyInstalled ? 'Chave pública cadastrada.' : 'Cadastre a chave pública de quem prepara as versões em storage/app/private/update-public.pem.' }}</p>
    </section>
    <section class="report__section" aria-labelledby="update-publisher">
        <h2 id="update-publisher">Preparar um pacote para distribuição</h2>
        <p>Na máquina que publica as versões, gere um par de chaves uma única vez e guarde a chave privada fora da pasta do sistema. Distribua a chave pública por um meio confiável antes da primeira atualização.</p>
        <pre class="update-commands"><code>openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:3072 -out update-private.pem
openssl pkey -in update-private.pem -pubout -out update-public.pem</code></pre>
        <p>Em uma cópia limpa da versão a distribuir, com as dependências de produção instaladas, gere um pacote com um número superior ao da versão que está no PDV.</p>
        <pre class="update-commands"><code>php artisan update:package 1.0.0 ../update-private.pem ../lasaltenita-1.0.0.zip</code></pre>
        <p>Os comandos de atualização requerem as extensões PHP ZIP e OpenSSL.</p>
    </section>

    <section class="report__section" aria-labelledby="update-instructions">
        <h2 id="update-instructions">Instalar uma versão</h2>
        <ol>
            <li>Copie o ZIP assinado para este computador e, na pasta atual do sistema, execute <code>php artisan update:verify pacote.zip</code>.</li>
            <li>Encerre o servidor do PDV e mantenha a instalação antiga fechada durante a troca.</li>
            <li>Execute <code>php artisan update:prepare pacote.zip ../lasaltenita-nova --pdv-fechado</code>. O comando prepara uma nova pasta com uma cópia atualizada do banco.</li>
            <li>Na pasta nova, inicie o sistema com <code>php artisan serve --host=127.0.0.1</code>. Antes de voltar a vender, confira a versão e os dados.</li>
        </ol>
        <p>Guarde a pasta anterior e seus backups. Após registrar operações na versão nova, voltar a abrir a instalação anterior exibirá os dados da data da troca.</p>
    </section>
</main>
</body>
</html>
