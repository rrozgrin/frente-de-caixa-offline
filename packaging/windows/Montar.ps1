param(
    [Parameter(Mandatory = $true)][string] $PhpZip,
    [Parameter(Mandatory = $true)][string] $InnoCompiler,
    [Parameter(Mandatory = $true)][string] $OutputDirectory,
    [string] $ComposerPhar
)
$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$phpZipPath = (Resolve-Path -LiteralPath $PhpZip).Path
$compilerPath = (Resolve-Path -LiteralPath $InnoCompiler).Path
[System.IO.Directory]::CreateDirectory($OutputDirectory) | Out-Null
$output = (Resolve-Path -LiteralPath $OutputDirectory).Path
$package = Join-Path $output 'distribuicao'
if (Test-Path -LiteralPath $package) { throw 'A pasta distribuicao já existe. Escolha uma pasta de saída vazia.' }
[System.IO.Directory]::CreateDirectory($package) | Out-Null

try {
    $phpDir = Join-Path $package 'php'
    Expand-Archive -LiteralPath $phpZipPath -DestinationPath $phpDir
    $php = Join-Path $phpDir 'php.exe'
    if (-not (Test-Path -LiteralPath $php)) { throw 'O ZIP informado não contém php.exe na raiz.' }
    $iniTemplate = Join-Path $phpDir 'php.ini-production'
    if (-not (Test-Path -LiteralPath $iniTemplate)) { throw 'O ZIP do PHP não contém php.ini-production.' }
    $ini = [System.IO.File]::ReadAllText($iniTemplate)
    $ini = [regex]::Replace($ini, '(?m)^;?extension_dir\s*=.*$', 'extension_dir = "${LASALTENITA_PHP_EXT}"')
    $ini = [regex]::Replace($ini, '(?m)^variables_order\s*=.*$', 'variables_order = "EGPCS"')
    foreach ($extension in @('curl', 'dom', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo_sqlite', 'sqlite3', 'xml', 'zip')) {
        $dll = Join-Path $phpDir "ext\php_$extension.dll"
        if (Test-Path -LiteralPath $dll) { $ini += "`r`nextension=$extension" }
    }
    [System.IO.File]::WriteAllText((Join-Path $phpDir 'php.ini'), $ini)
    $env:LASALTENITA_PHP_EXT = Join-Path $phpDir 'ext'
    $requiredExtensions = @('curl', 'dom', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo_sqlite', 'sqlite3', 'xml', 'zip')
    $loadedExtensions = & $php -m
    if ($LASTEXITCODE -ne 0) { throw 'O PHP não iniciou.' }
    foreach ($extension in $requiredExtensions) {
        if ($loadedExtensions -notcontains $extension) { throw "A extensão PHP $extension está ausente." }
    }

    $app = Join-Path $package 'app'
    [System.IO.Directory]::CreateDirectory($app) | Out-Null
    foreach ($directory in @('app', 'bootstrap', 'config', 'database\migrations', 'public', 'resources', 'routes')) {
        $destination = Join-Path $app $directory
        [System.IO.Directory]::CreateDirectory($destination) | Out-Null
        Copy-Item -Path (Join-Path $project "$directory\*") -Destination $destination -Recurse -Force
    }
    foreach ($file in @('artisan', 'composer.json', 'composer.lock', '.env.example')) {
        Copy-Item -LiteralPath (Join-Path $project $file) -Destination $app
    }
    if (Test-Path -LiteralPath (Join-Path $project '.release-version')) {
        Copy-Item -LiteralPath (Join-Path $project '.release-version') -Destination $app
    }
    foreach ($excluded in @('bootstrap\cache', 'public\storage', 'public\hot')) {
        $path = Join-Path $app $excluded
        if (Test-Path -LiteralPath $path) { Remove-Item -LiteralPath $path -Recurse -Force }
    }
    Push-Location $app
    try {
        $composerJson = Get-Content -LiteralPath (Join-Path $app 'composer.json') -Raw | ConvertFrom-Json
        $composerJson.config.'optimize-autoloader' = $false
        [System.IO.File]::WriteAllText((Join-Path $app 'composer.json'), ($composerJson | ConvertTo-Json -Depth 100), (New-Object System.Text.UTF8Encoding($false)))
        if ($ComposerPhar) {
            $composerPath = (Get-Item -LiteralPath $ComposerPhar).FullName
            & $php $composerPath install --no-dev --prefer-dist --no-interaction --no-scripts
        } else {
            & composer install --no-dev --prefer-dist --no-interaction --no-scripts
        }
        if ($LASTEXITCODE -ne 0) { throw 'Falha ao instalar dependências de produção.' }
        & $php -r 'require $argv[1];' (Join-Path $app 'vendor\autoload.php')
        if ($LASTEXITCODE -ne 0) { throw 'O PHP incluído não atende aos requisitos das dependências.' }
    } finally { Pop-Location }
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'Iniciar.ps1') -Destination $package
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'la-saltenita.ico') -Destination $package
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'la-saltenita.ico') -Destination (Join-Path $package 'la-saltenita-atalho.ico')
    & $compilerPath ("/DPackageDir=$package") (Join-Path $PSScriptRoot 'instalador.iss')
    if ($LASTEXITCODE -ne 0) { throw 'Falha ao compilar o instalador.' }
} catch {
    Write-Error $_
    exit 1
}
