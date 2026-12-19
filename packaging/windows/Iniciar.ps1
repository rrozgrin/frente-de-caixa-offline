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

function Invoke-Artisan {
    param([string[]] $Arguments)

    $process = Start-Process -FilePath $php -ArgumentList (@('artisan') + $Arguments) -WorkingDirectory $appDir -PassThru -WindowStyle Hidden
    while (-not $process.HasExited) {
        [System.Windows.Forms.Application]::DoEvents()
        Start-Sleep -Milliseconds 100
        $process.Refresh()
    }
    if ($process.ExitCode -ne 0) { throw 'Não foi possível preparar o sistema. Consulte o log ou tente novamente.' }
}

function Open-LaSaltenita {
    $url = 'http://127.0.0.1:8000'
    $chromePaths = @(
        (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe'),
        (Join-Path $env:ProgramFiles 'Google\Chrome\Application\chrome.exe')
    )
    if (${env:ProgramFiles(x86)}) {
        $chromePaths += Join-Path ${env:ProgramFiles(x86)} 'Google\Chrome\Application\chrome.exe'
    }
    $chrome = $chromePaths | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
    if ($chrome) {
        $profile = Join-Path $dataDir 'chrome-profile'
        try {
            Start-Process -FilePath $chrome -ArgumentList @('--new-window', '--start-fullscreen', ('--user-data-dir="' + $profile + '"'), $url)
            return
        } catch { }
    }
    Start-Process $url
}

try {
    $acquired = $lock.WaitOne(0)
    if (-not $acquired) {
        try {
            $existingReady = [System.Threading.EventWaitHandle]::OpenExisting('Local\LaSaltenitaReady')
            if ($existingReady.WaitOne(0)) {
                Open-LaSaltenita
            } else {
                [System.Windows.Forms.MessageBox]::Show('O sistema está iniciando. Aguarde a abertura automática.', 'La Salteñita', 'OK', 'Information') | Out-Null
            }
        } catch {
            [System.Windows.Forms.MessageBox]::Show('O sistema está iniciando. Aguarde a abertura automática.', 'La Salteñita', 'OK', 'Information') | Out-Null
        } finally { if ($existingReady) { $existingReady.Dispose() } }
        exit 0
    }
    $readySignal = New-Object System.Threading.EventWaitHandle($false, [System.Threading.EventResetMode]::ManualReset, 'Local\LaSaltenitaReady')
    $readySignal.Reset() | Out-Null
    $loading = New-Object System.Windows.Forms.Form
    $loading.Text = 'La Salteñita'
    $loading.StartPosition = 'CenterScreen'
    $loading.FormBorderStyle = 'FixedDialog'
    $loading.ControlBox = $false
    $loading.ShowInTaskbar = $true
    $loading.ClientSize = New-Object System.Drawing.Size(410, 150)
    $loading.BackColor = [System.Drawing.Color]::FromArgb(245, 181, 27)
    $loadingIcon = New-Object System.Drawing.Icon (Join-Path $PSScriptRoot 'la-saltenita.ico')
    $loading.Icon = $loadingIcon
    $loadingTitle = New-Object System.Windows.Forms.Label
    $loadingTitle.Text = 'Preparando a La Salteñita'
    $loadingTitle.AutoSize = $true
    $loadingTitle.Font = New-Object System.Drawing.Font('Segoe UI', 14, [System.Drawing.FontStyle]::Bold)
    $loadingTitle.Location = New-Object System.Drawing.Point(22, 20)
    $loading.Controls.Add($loadingTitle)
    $loadingMessage = New-Object System.Windows.Forms.Label
    $loadingMessage.Text = 'Aguarde, o sistema será aberto em instantes.'
    $loadingMessage.AutoSize = $true
    $loadingMessage.Location = New-Object System.Drawing.Point(24, 65)
    $loading.Controls.Add($loadingMessage)
    $progress = New-Object System.Windows.Forms.ProgressBar
    $progress.Style = 'Marquee'
    $progress.MarqueeAnimationSpeed = 30
    $progress.Location = New-Object System.Drawing.Point(26, 100)
    $progress.Size = New-Object System.Drawing.Size(358, 18)
    $loading.Controls.Add($progress)
    $loading.Show()
    $loading.Refresh()
    [System.Windows.Forms.Application]::DoEvents()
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
        Invoke-Artisan @('key:generate', '--force', '--no-interaction')
        [System.IO.File]::WriteAllBytes($database, [byte[]]@())
        Invoke-Artisan @('migrate', '--force', '--no-interaction')
        [System.IO.File]::WriteAllText($initialized, 'ok')
    } elseif (-not (Test-Path -LiteralPath $database) -or -not (Test-Path -LiteralPath $envFile)) {
        throw 'O banco ou a configuração da instalação não foi encontrado. Verifique os arquivos antes de iniciar.'
    } else {
        Invoke-Artisan @('migrate', '--force', '--no-interaction')
    }

    $router = Join-Path $appDir 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    $arguments = @('-S', '127.0.0.1:8000', ('"' + $router + '"'))
    $server = Start-Process -FilePath $php -ArgumentList $arguments -WorkingDirectory (Join-Path $appDir 'public') -PassThru -WindowStyle Hidden
    $ready = $false
    for ($attempt = 0; $attempt -lt 120; $attempt++) {
        [System.Windows.Forms.Application]::DoEvents()
        Start-Sleep -Milliseconds 200
        if ($server.HasExited) { throw 'O servidor não iniciou. Consulte o arquivo de log do sistema.' }
        try {
            $response = Invoke-WebRequest 'http://127.0.0.1:8000/up' -UseBasicParsing -TimeoutSec 2
            if ($response.StatusCode -eq 200) { $ready = $true; break }
        } catch { }
    }
    if (-not $ready) { throw 'O servidor não respondeu a tempo.' }
    $tray = New-Object System.Windows.Forms.NotifyIcon
    $tray.Icon = New-Object System.Drawing.Icon (Join-Path $PSScriptRoot 'la-saltenita.ico')
    $tray.Text = 'La Salteñita'
    $menu = New-Object System.Windows.Forms.ContextMenuStrip
    $openItem = $menu.Items.Add('Abrir frente de caixa')
    $exitItem = $menu.Items.Add('Encerrar sistema')
    $openItem.Add_Click({ Open-LaSaltenita })
    $tray.Add_DoubleClick({ Open-LaSaltenita })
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
    $readySignal.Set() | Out-Null
    $loading.Hide()
    Open-LaSaltenita
    [System.Windows.Forms.Application]::Run()
} catch {
    [System.Windows.Forms.MessageBox]::Show($_.Exception.Message, 'La Salteñita', 'OK', 'Error') | Out-Null
    exit 1
} finally {
    if ($loading) { $loading.Dispose() }
    if ($loadingIcon) { $loadingIcon.Dispose() }
    if ($readySignal) { $readySignal.Reset() | Out-Null; $readySignal.Dispose() }
    if ($timer) { $timer.Stop(); $timer.Dispose() }
    if ($tray) { $tray.Visible = $false; $tray.Icon.Dispose(); $tray.Dispose() }
    if ($menu) { $menu.Dispose() }
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -ErrorAction SilentlyContinue }
    if ($acquired) { $lock.ReleaseMutex() }
    $lock.Dispose()
}
