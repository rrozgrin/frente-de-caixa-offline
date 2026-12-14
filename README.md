# La Salteñita — PDV offline

Sistema de ponto de venda para uma loja de empanadas, com controle de produtos, estoque, vendas, caixa e finanças. A aplicação roda no computador da loja e é acessada pelo navegador. Depois da instalação das dependências, a operação diária e a geração de PDFs funcionam sem internet.

## Funcionalidades

- Cadastro de produtos, preços, códigos internos e códigos de barras.
- Entradas de estoque por compra ou produção, com quantidade e custo unitário.
- Controle de custos por PEPS, consumindo primeiro as unidades das entradas mais antigas.
- Registro de perdas e correção de perdas lançadas por engano.
- Frente de caixa com pesquisa, seleção de quantidades e persistência dos itens durante a venda.
- Limpeza de uma venda aberta para recomeçar usando o mesmo número.
- Pagamento dividido entre dinheiro, PIX, débito e crédito, com taxas e troco.
- Histórico de vendas e cancelamento de vendas finalizadas com devolução do estoque.
- Abertura e fechamento de caixa, entradas, retiradas e correções de movimentações.
- Demonstrativo de caixa fechado com exportação em PDF.
- Despesas com baixa, correção e vínculo com movimentações de caixa.
- Contas a receber com prazos configuráveis, baixa manual e baixa automática prevista.
- Relatórios financeiros, fluxo financeiro por baixa, movimentações em dinheiro e vendas por produto.
- Backup e restauração do banco por arquivo.
- Central de atualizações offline com pacotes ZIP assinados.

## Tecnologias e organização

| Área | Tecnologia |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 e Eloquent |
| Banco | SQLite com chaves estrangeiras, WAL, `synchronous=FULL` e espera de bloqueio de 5 segundos |
| Interface | Blade, CSS puro com BEM e JavaScript servido localmente |
| PDF | Laravel DomPDF |
| Testes | PHPUnit |
| Formatação PHP | Laravel Pint |

As regras de negócio ficam em Services. Controllers recebem as requisições e coordenam as operações. Form Requests validam os dados de entrada. As classes CSS seguem BEM, e o JavaScript usa atributos `data-*` para identificar comportamentos.

```text
app/Http/Controllers/   Fluxos HTTP
app/Http/Requests/      Validação de entrada
app/Http/Middleware/    Acesso local, cabeçalhos e coordenação do banco
app/Models/            Modelos Eloquent
app/Services/          Vendas, estoque, recebíveis, backups e atualizações
config/                Configuração
database/migrations/  Evolução do banco de dados
public/css/            Estilos da aplicação
public/js/             Comportamentos da interface
resources/views/       Telas Blade e modelo do PDF
routes/                Rotas e comandos
tests/                Testes automatizados
```

## Requisitos

- PHP compatível com as versões registradas em `composer.lock`.
- Composer para instalar as dependências.
- Extensões PHP exigidas pelas dependências, incluindo PDO SQLite, SQLite3, OpenSSL, ZIP, DOM, XML, Mbstring e GD.
- Navegador atualizado com JavaScript habilitado.
- Permissão de escrita em `storage`, `bootstrap/cache` e no diretório do banco SQLite.
- Espaço disponível para o banco, backups e preparação de novas versões.

O Composer confere os requisitos das dependências com o comando abaixo.

```bash
composer check-platform-reqs
```

Os estilos e scripts usados pelas telas estão em `public/css` e `public/js`. A execução dessas telas usa diretamente esses arquivos. O projeto também contém configuração de Vite em `package.json`.

## Instalação para desenvolvimento

Execute os comandos na pasta do projeto. A instalação das dependências requer internet ou um cache local previamente preparado.

```bash
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

No `.env`, configure o nome, o endereço e o banco.

```dotenv
APP_NAME="La Salteñita"
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
REPORT_TIMEZONE=America/Sao_Paulo
DB_CONNECTION=sqlite
```

Por padrão, o banco fica em `database/database.sqlite`. Para escolher outro arquivo, defina `DB_DATABASE` com o caminho absoluto. Use aspas quando o caminho contiver espaços.

Na primeira instalação, gere a chave da aplicação e crie o banco.

```bash
php artisan key:generate --no-interaction
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --no-interaction
```

A chave `APP_KEY` deve acompanhar a instalação e suas configurações. O comando de geração da chave é uma etapa da primeira instalação.

Inicie a aplicação.

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Abra `http://127.0.0.1:8000` no navegador. O middleware de acesso aceita o endereço IPv4 local `127.0.0.1`. Use esse endereço também na barra do navegador.

## Uso diário

1. Cadastre os produtos e seus preços.
2. Registre as entradas de estoque com quantidade e custo unitário.
3. Abra o caixa e informe o fundo inicial em dinheiro.
4. Acesse a frente de caixa e selecione os produtos da venda aberta automaticamente.
5. Abra o painel lateral de pagamento, adicione as parcelas e finalize a venda.
6. Registre despesas, perdas e movimentações conforme ocorrerem.
7. Confira o dinheiro, feche o caixa e exporte o demonstrativo em PDF quando precisar.

A venda aberta é recuperada ao retornar à frente de caixa. Os itens são salvos conforme as quantidades são alteradas. A opção **Limpar e recomeçar venda** remove os itens e zera o total da venda aberta.

A frente de caixa exige um caixa aberto. Ao acessar a tela sem caixa ativo, informe o valor inicial no formulário de abertura. Após abrir, a tela exibe **Caixa: ID** e recupera a venda aberta ou inicia uma nova automaticamente. Após finalizar ou cancelar uma venda, o retorno à frente de caixa prepara a próxima venda. O servidor também exige caixa aberto ao alterar itens e finalizar o pagamento.

Produtos disponíveis mostram o estoque na tela, e o servidor limita a quantidade vendida ao saldo existente. A finalização também verifica a disponibilidade e registra as alocações PEPS. Triggers do SQLite fazem a baixa e a devolução do saldo quando o status da venda muda.

O cancelamento de uma venda finalizada devolve o estoque e exclui seus pagamentos dos totais de relatórios, recebíveis e caixa associado. A devolução financeira ao cliente é realizada pelo operador junto à forma de pagamento usada.

## Recebimentos e relatórios

Os prazos iniciais de recebimento são PIX no mesmo dia, débito em um dia útil e crédito em 30 dias corridos. Os prazos podem ser alterados em **Contas a receber** para novas vendas. Dias úteis consideram segunda a sexta-feira.

A baixa automática registra a previsão na data de vencimento. Ela é processada enquanto o sistema está aberto ou quando ele é acessado novamente. A conferência com banco ou operadora é feita pelo operador. Também é possível marcar um recebimento como pendente e registrar uma baixa manual.

O relatório financeiro considera vendas, custo dos produtos, taxas, perdas e despesas. O fluxo financeiro usa as datas das baixas. Ao registrar despesas, considere os custos já contabilizados nos produtos para evitar duplicidade.

O PDF do fechamento fica disponível em **Caixa → caixa fechado → Exportar PDF**.

## Backups e restauração

Acesse **Mais → Backups** para criar e baixar uma cópia do banco. Os arquivos locais são guardados em `storage/app/private/backups`. Copie os backups para outro dispositivo para ter uma cópia externa ao computador do PDV.

Para restaurar, selecione um arquivo SQLite na própria tela de backups, feche as outras abas do sistema e confirme a substituição dos dados. A restauração valida o banco e suas migrações e cria uma cópia de segurança do banco anterior.

O backup gerado pela aplicação contém o banco de dados. Guarde também o `.env`, a chave pública de atualização e os arquivos locais necessários para reconstruir a instalação. Em modo WAL, utilize o recurso de backup da aplicação para obter uma cópia consistente do banco em uso.

## Atualizações offline

Acesse **Mais → Central de atualizações** para consultar a versão e as instruções. A preparação é executada pelo terminal, com o servidor do PDV encerrado. Um pacote pode ser transportado por pendrive ou outro meio de cópia de arquivos.

### Cadastrar a chave confiável

Na máquina que prepara as versões, gere um par de chaves uma única vez. Os exemplos abaixo guardam as chaves na pasta acima do projeto.

```bash
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:3072 -out ../update-private.pem
openssl pkey -in ../update-private.pem -pubout -out ../update-public.pem
```

Guarde a chave privada em local controlado. No computador do PDV, cadastre a chave pública de origem confiável em `storage/app/private/update-public.pem`.

### Gerar o pacote

Use uma cópia limpa da versão a distribuir, com as dependências de produção instaladas. Execute esse passo na cópia de distribuição.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan update:package 1.0.0 ../update-private.pem ../lasaltenita-1.0.0.zip
```

Escolha uma versão no formato `X.Y.Z`, superior à instalada nos computadores que receberão o pacote. Escolha também um nome de arquivo ZIP novo.

O pacote inclui o código, as migrações, os recursos públicos e as dependências em `vendor`. O manifesto assinado identifica a versão e os hashes dos arquivos. O `.env`, o banco da loja e o conteúdo de `storage` são tratados localmente durante a preparação. O limite do pacote é de 256 MB, tanto para o ZIP quanto para a soma dos arquivos descompactados.

### Preparar a nova instalação no PDV

Com o pacote e a chave pública no computador, execute na pasta da instalação atual.

```bash
php artisan update:verify ../lasaltenita-1.0.0.zip
```

Encerre o servidor do PDV e mantenha a instalação antiga fechada durante a troca. Em seguida, prepare um diretório novo fora da instalação atual.

```bash
php artisan update:prepare ../lasaltenita-1.0.0.zip ../lasaltenita-1.0.0 --pdv-fechado
```

A opção `--pdv-fechado` declara que o operador encerrou o servidor. O diretório de destino precisa ter um nome simples, estar dentro de uma pasta existente e ainda não existir.

O comando verifica o pacote, copia o banco SQLite, aplica as migrações na cópia e prepara o `.env` com o caminho do novo banco. A versão é registrada em `.release-version`. Uma instalação sem esse arquivo apresenta a versão inicial `0.0.0`.

Inicie a nova instalação e confira seus dados antes de voltar a registrar operações.

```bash
cd ../lasaltenita-1.0.0
php artisan serve --host=127.0.0.1 --port=8000
```

Atualize também o caminho de eventuais atalhos de inicialização. Guarde a instalação anterior até concluir a conferência. Depois de registrar vendas na nova versão, a pasta antiga continua contendo os dados da data da troca. O preparo cria um novo diretório de armazenamento, portanto backups antigos e outros arquivos privados precisam ser guardados separadamente.

A atualização exige SQLite local em arquivo e um PHP compatível com a nova versão. O pacote Windows usa um runtime PHP próprio, conforme a seção de instalação para Windows.

## Instalador para Windows

Os arquivos em `packaging/windows` preparam um instalador por usuário, sem exigir acesso de administrador. Para montar o instalador em um computador Windows, são necessários Composer com suas dependências, Inno Setup 6 e um ZIP oficial do PHP para Windows compatível com o projeto. O runtime PHP incluído precisa das extensões conferidas pelo script de montagem. A máquina de montagem precisa acessar as dependências do Composer ou ter um cache previamente preparado.

Em uma cópia do projeto no Windows, execute no PowerShell, ajustando os caminhos de acordo com o ambiente:

```powershell
.\packaging\windows\Montar.ps1 -PhpZip C:\instalacao\php.zip -InnoCompiler "C:\Program Files (x86)\Inno Setup 6\ISCC.exe" -OutputDirectory C:\instalacao\saida
```

O diretório de saída deve existir ou poder ser criado e ainda não conter uma pasta chamada `distribuicao`. O script reúne os arquivos necessários, instala as dependências de produção na cópia de distribuição e compila `Instalar-La-Saltenita.exe` no diretório de saída.

Após a instalação, abra o atalho **La Salteñita**. Na primeira execução, a aplicação cria a chave e o banco. Mantenha a janela de inicialização aberta enquanto utiliza o PDV. O banco, logs e backups ficam em `%LOCALAPPDATA%\LaSaltenitaDados` e a aplicação em `%LOCALAPPDATA%\LaSaltenita`. A porta local 8000 deve estar livre.

A central de atualização existente ainda precisa de integração e validação específicas com esta instalação Windows. Preserve os dados ao remover o aplicativo e faça cópias de segurança em outro dispositivo. Se a primeira inicialização for interrompida, o inicializador interrompe novas tentativas ao encontrar dados incompletos para permitir a conferência dos arquivos.

## Testes e desenvolvimento

Os testes usam PHPUnit e um SQLite em memória, conforme `phpunit.xml`. O teste de atualização offline usa também pastas temporárias e um banco de teste em arquivo.

Execute a suíte completa ou um teste específico.

```bash
composer test
vendor/bin/phpunit tests/Feature/SaleItemTest.php
```

Formate as alterações PHP antes de finalizar uma entrega.

```bash
vendor/bin/pint --dirty --format agent
```

Adicione cobertura para mudanças em regras de venda, estoque, custos, caixa e pagamentos. Os commits seguem Conventional Commits, como `feat:`, `fix:`, `style:` e `docs:`.

## Problemas comuns

| Sintoma | Verificação |
| --- | --- |
| Acesso recusado pelo navegador | Use `127.0.0.1` e confira o endereço usado para iniciar o servidor. |
| Tabela ausente no SQLite | Confira `DB_DATABASE` e execute `php artisan migrate --no-interaction` na instalação correta. |
| Configuração antiga após editar o `.env` | Execute `php artisan config:clear`. |
| Estilo ou JavaScript antigo | Atualize a página com `Ctrl + F5`. |
| Falha para gravar banco, sessão ou cache | Confira as permissões de `storage`, `bootstrap/cache` e do diretório do banco. |
| Pacote de atualização recusado | Confira a chave pública, a versão do pacote e a integridade do arquivo recebido. |
| Migração da atualização falhou | Confira os requisitos da versão e os registros em `storage/logs`. |

Os registros da aplicação ficam em `storage/logs`. Mantenha `APP_DEBUG=false` no computador de operação.
