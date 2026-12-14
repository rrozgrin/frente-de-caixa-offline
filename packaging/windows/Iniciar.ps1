$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms

$appDir = Join-Path $PSScriptRoot 'app'
$php = Join-Path $PSScriptRoot 'php\php.exe'
$dataDir = Join-Path $env:LOCALAPPDATA 'LaSaltenitaDados'
$storage = Join-Path $dataDir 'storage'
$database = Join-Path $dataDir 'database.sqlite'
$envFile = Join-Path $appDir '.env'
$lock = New-Object System.Threading.Mutex($false, 'Local\LaSaltenitaPDV')
$acquired = $false

try {
    $acquired = $lock.WaitOne(0)
    if (-not $acquired) {
        throw 'O sistema já está aberto. Utilize a janela existente.'
    }
    if (-not (Test-Path -LiteralPath $php) -or -not (Test-Path -LiteralPath (Join-Path $appDir 'vendor\autoload.php'))) {
        throw 'A instalação está incompleta. Reinstale o aplicativo.'
    }

    $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, 8000)
    try { $listener.Start() } catch { throw 'A porta 8000 está em uso. Feche o programa que a utiliza e tente novamente.' } finally { $listener.Stop() }

    foreach ($directory in @($dataDir, $storage, (Join-Path $storage 'app\private'), (Join-Path $storage 'framework\cache\data'), (Join-Path $storage 'framework\sessions'), (Join-Path $storage 'framework\views'), (Join-Path $storage 'logs'), (Join-Path $appDir 'bootstrap\cache'))) {
        [System.IO.Directory]::CreateDirectory($directory) | Out-Null
    }
    $env:LASALTENITA_PHP_EXT = Join-Path $PSScriptRoot 'php\ext'
    $env:LARAVEL_STORAGE_PATH = $storage
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_URL = ''
    $env:DB_DATABASE = $database
    $env:APP_URL = 'http://127.0.0.1:8000'
    $env:APP_DEBUG = 'false'
    $env:APP_ENV = 'production'
    $env:APP_CONFIG_CACHE = Join-Path $dataDir 'config.php'
    $env:APP_PACKAGES_CACHE = Join-Path $dataDir 'packages.php'
    $env:APP_SERVICES_CACHE = Join-Path $dataDir 'services.php'
    $env:APP_ROUTES_CACHE = Join-Path $dataDir 'routes.php'
    $env:APP_EVENTS_CACHE = Join-Path $dataDir 'events.php'

    Set-Location -LiteralPath $appDir
    $initialized = Join-Path $dataDir 'initialized'
    if (-not (Test-Path -LiteralPath $initialized)) {
        if ((Test-Path -LiteralPath $database) -or (Test-Path -LiteralPath $envFile)) {
            throw 'Foi encontrada uma instalação de dados incompleta. Não foi criado outro banco. Verifique a pasta LaSaltenitaDados.'
        }
        Copy-Item -LiteralPath (Join-Path $appDir '.env.example') -Destination $envFile
        & $php artisan key:generate --force --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Não foi possível gerar a chave da aplicação.' }
        [System.IO.File]::WriteAllBytes($database, [byte[]]@())
        & $php artisan migrate --force --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Não foi possível preparar o banco de dados.' }
        [System.IO.File]::WriteAllText($initialized, 'ok')
    } elseif (-not (Test-Path -LiteralPath $database) -or -not (Test-Path -LiteralPath $envFile)) {
        throw 'O banco ou a configuração da instalação não foi encontrado. Verifique os arquivos antes de iniciar.'
    }

    $router = Join-Path $appDir 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    $arguments = @('-S', '127.0.0.1:8000', ('"' + $router + '"'))
    $server = Start-Process -FilePath $php -ArgumentList $arguments -WorkingDirectory (Join-Path $appDir 'public') -PassThru -NoNewWindow
    $ready = $false
    for ($attempt = 0; $attempt -lt 50; $attempt++) {
        Start-Sleep -Milliseconds 200
        if ($server.HasExited) { throw 'O servidor não iniciou. Consulte o arquivo de log do sistema.' }
        try {
            $client = New-Object System.Net.Sockets.TcpClient
            $client.Connect('127.0.0.1', 8000)
            $client.Close()
            $ready = $true
            break
        } catch { if ($client) { $client.Dispose() } }
    }
    if (-not $ready) { throw 'O servidor não respondeu a tempo.' }
    Start-Process 'http://127.0.0.1:8000'
    Write-Host 'La Salteñita está aberta. Mantenha esta janela aberta enquanto usa o sistema.'
    Write-Host 'Para encerrar, pressione Ctrl+C ou feche esta janela.'
    $server.WaitForExit()
} catch {
    [System.Windows.Forms.MessageBox]::Show($_.Exception.Message, 'La Salteñita', 'OK', 'Error') | Out-Null
    exit 1
} finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -ErrorAction SilentlyContinue }
    if ($acquired) { $lock.ReleaseMutex() }
    $lock.Dispose()
}
