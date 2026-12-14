$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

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
        Start-Process 'http://127.0.0.1:8000'
        exit 0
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
    $server = Start-Process -FilePath $php -ArgumentList $arguments -WorkingDirectory (Join-Path $appDir 'public') -PassThru -WindowStyle Hidden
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
    $tray = New-Object System.Windows.Forms.NotifyIcon
    $tray.Icon = New-Object System.Drawing.Icon (Join-Path $PSScriptRoot 'la-saltenita.ico')
    $tray.Text = 'La Salteñita'
    $menu = New-Object System.Windows.Forms.ContextMenuStrip
    $openItem = $menu.Items.Add('Abrir frente de caixa')
    $exitItem = $menu.Items.Add('Encerrar sistema')
    $openItem.Add_Click({ Start-Process 'http://127.0.0.1:8000' })
    $tray.Add_DoubleClick({ Start-Process 'http://127.0.0.1:8000' })
    $exitItem.Add_Click({ [System.Windows.Forms.Application]::ExitThread() })
    $tray.ContextMenuStrip = $menu
    $tray.Visible = $true
    $timer = New-Object System.Windows.Forms.Timer
    $timer.Interval = 2000
    $timer.Add_Tick({
        if ($server.HasExited) {
            [System.Windows.Forms.MessageBox]::Show('O servidor foi encerrado. Abra o sistema novamente.', 'La Salteñita', 'OK', 'Error') | Out-Null
            [System.Windows.Forms.Application]::ExitThread()
        }
    })
    $timer.Start()
    Start-Process 'http://127.0.0.1:8000'
    [System.Windows.Forms.Application]::Run()
} catch {
    [System.Windows.Forms.MessageBox]::Show($_.Exception.Message, 'La Salteñita', 'OK', 'Error') | Out-Null
    exit 1
} finally {
    if ($timer) { $timer.Stop(); $timer.Dispose() }
    if ($tray) { $tray.Visible = $false; $tray.Icon.Dispose(); $tray.Dispose() }
    if ($menu) { $menu.Dispose() }
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -ErrorAction SilentlyContinue }
    if ($acquired) { $lock.ReleaseMutex() }
    $lock.Dispose()
}
