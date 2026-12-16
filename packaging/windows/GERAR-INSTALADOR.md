# Gerar o instalador Windows da La Salteñita

Este guia mostra como gerar o arquivo `Instalar-La-Saltenita.exe` no computador usado para desenvolver o sistema. Ele é um **instalador**: inclui a aplicação e o PHP, cria os atalhos e prepara o banco de dados na primeira abertura. O sistema instalado abre no navegador e funciona localmente.

Os comandos abaixo são para o **PowerShell do Windows**, não para o terminal Linux/WSL. É necessário acesso à internet no computador de montagem para obter as ferramentas e as dependências do Composer; o instalador resultante pode ser levado por pendrive e usado offline.

## 1. Preparar as ferramentas

1. Instale o [Inno Setup 7 de 64 bits](https://jrsoftware.org/inno-setup/downloads). Neste computador ele foi instalado para o usuário atual, em `%LOCALAPPDATA%\Programs\Inno Setup 7\ISCC.exe`. Confira o caminho se a instalação for diferente. Consulte as [informações de licença comercial](https://jrsoftware.org/inno-setup/purchase) para uso comercial.
2. Baixe o ZIP oficial do **PHP 8.3 para Windows x64, Non Thread Safe (NTS)** em [PHP para Windows](https://windows.php.net/download/). Use uma versão compatível com `composer.json` e `composer.lock`; o projeto foi montado com PHP 8.3.37. Se necessário, procure versões anteriores nos [arquivos do PHP para Windows](https://windows.php.net/downloads/releases/archives/). O ZIP deve conter `php.exe` e `php.ini-production` na raiz. Não é necessário descompactá-lo manualmente.
3. Baixe `composer.phar` na [página oficial do Composer](https://getcomposer.org/download/) e confira sua integridade usando o SHA-256 publicado na mesma página. O script usará o PHP incluído no ZIP para executar o Composer.
4. Tenha uma cópia atualizada do projeto, incluindo `composer.lock`, `public` e `packaging/windows`. Nesta máquina, o projeto fica no WSL em `\\wsl.localhost\Ubuntu-24.04\var\www\html\lasaltenita`.

O PHP de 64 bits também pode precisar do [Microsoft Visual C++ Redistributable x64](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist) no computador de montagem e no computador de destino. A geração do instalador não inclui nem instala esse componente.

## 2. Conferir os arquivos no PowerShell

Abra o PowerShell e ajuste os caminhos abaixo. Os nomes `php-8.3-nts-x64.zip` e `composer.phar` são exemplos: use os nomes reais dos arquivos baixados.

```powershell
$projeto = '\\wsl.localhost\Ubuntu-24.04\var\www\html\lasaltenita'
$phpZip = Join-Path $env:USERPROFILE 'Documents\php-8.3.37-nts-Win32-vs16-x64.zip'
$composerPhar = 'C:\ProgramData\ComposerSetup\bin\composer.phar'
$inno = Join-Path $env:LOCALAPPDATA 'Programs\Inno Setup 7\ISCC.exe'
$documentos = [Environment]::GetFolderPath('MyDocuments')
$saida = Join-Path $documentos 'LaSaltenita-Instalador'

Test-Path (Join-Path $projeto 'packaging\windows\Montar.ps1')
Test-Path $phpZip
Test-Path $composerPhar
Test-Path $inno
```

Os quatro comandos `Test-Path` devem retornar `True`. Se algum retornar `False`, corrija o caminho correspondente. O destino pode ser criado pelo script, mas **não pode conter uma pasta chamada `distribuicao`**. Para uma nova montagem, escolha outro nome para `$saida`.

Para conferir o hash do Composer, compare o resultado com o SHA-256 da versão baixada, publicado na página oficial:

```powershell
Get-FileHash $composerPhar -Algorithm SHA256
```

Da mesma forma, compare o hash do ZIP do PHP com o checksum oficial correspondente antes de usá-lo:

```powershell
Get-FileHash $phpZip -Algorithm SHA256
```

## 3. Gerar o instalador

Ainda no PowerShell, execute:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File (Join-Path $projeto 'packaging\windows\Montar.ps1') `
  -PhpZip $phpZip `
  -InnoCompiler $inno `
  -OutputDirectory $saida `
  -ComposerPhar $composerPhar
```

A opção `ExecutionPolicy Bypass` vale apenas para esse processo do PowerShell. A montagem pode levar alguns minutos. O script descompacta o PHP, confere as extensões necessárias, copia os arquivos da aplicação, instala as dependências de produção na cópia e chama o compilador do Inno Setup. A instalação dessas dependências pode exigir acesso à internet, a menos que o cache do Composer esteja completo.

Ao terminar sem erros, abra a pasta de saída:

```powershell
explorer.exe $saida
```

O arquivo para copiar e instalar é:

```text
Documentos\LaSaltenita-Instalador\Instalar-La-Saltenita.exe
```

A pasta `distribuicao`, criada junto ao instalador, é usada na montagem. Ela não precisa ser copiada para o computador da loja. O instalador contém o PHP, mas não contém o banco ou o `.env` da instalação de desenvolvimento.

Se o Composer estiver instalado e acessível pelo comando `composer` no PowerShell, é possível omitir `-ComposerPhar`. Nesse caso, o próprio comando `composer` precisa funcionar com um PHP compatível e suas extensões.

## 4. Instalar e testar

Copie o `.exe` para um Windows de 64 bits e execute-o. Abra o atalho **La Salteñita**: na primeira abertura, o sistema cria uma chave e um banco novos, mostra a tela de carregamento e abre o navegador. O ícone na bandeja, perto do relógio, permite abrir ou encerrar o sistema. A porta `8000` deve estar livre.

Faça um teste com dados fictícios: cadastre um produto, registre uma entrada de estoque, abra o caixa, conclua uma venda e feche e abra o sistema para conferir se os dados continuam disponíveis.

A aplicação é instalada em `%LOCALAPPDATA%\LaSaltenita`; banco, logs e backups ficam em `%LOCALAPPDATA%\LaSaltenitaDados`. Para abrir essas pastas, cole os caminhos na barra de endereço do Explorador de Arquivos.

O instalador completo **não substitui uma instalação existente**: ele detecta a instalação e interrompe o processo. Para atualizar uma instalação em uso, é necessário um pacote de atualização compatível e testado para a versão instalada; não apague a instalação ou os dados para contornar esse bloqueio. Os scripts específicos em `packaging/windows` precisam ser revistos e recompilados para cada conjunto de alterações que devem distribuir. A central de atualização offline descrita no README ainda não está integrada e validada para esta instalação Windows.

## 5. Problemas frequentes

- **`distribuicao` já existe:** escolha uma nova pasta de saída; o script não sobrescreve uma montagem anterior.
- **PHP ou extensão ausente:** confira se o ZIP é do PHP correto para Windows x64 e contém a pasta `ext`; o script informa qual extensão não foi carregada.
- **Falha ao instalar dependências:** confira acesso à internet, o caminho do Composer e a compatibilidade entre o PHP, o projeto e `composer.lock`.
- **PHP não inicia:** verifique a arquitetura do Windows e a instalação do Visual C++ Redistributable x64.
- **Porta 8000 em uso:** encerre o programa que a utiliza antes de abrir a La Salteñita.
- **Primeira inicialização interrompida:** se o sistema avisar que encontrou dados incompletos, confira a pasta de dados e a configuração antes de removê-las ou tentar novamente.
