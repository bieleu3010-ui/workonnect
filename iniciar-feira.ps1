[CmdletBinding()]
param(
    [string] $Xampp = 'C:\xampp',
    [ValidatePattern('^workonnect_feira(?:_[a-z0-9_]+)?$')]
    [string] $Banco = 'workonnect_feira_publica',
    [ValidateRange(1024, 65535)]
    [int] $Porta = 8787,
    [switch] $SomentePreparar,
    [switch] $SegundoPlano
)

$ErrorActionPreference = 'Stop'
$php = Join-Path $Xampp 'php\php.exe'
$mysql = Join-Path $Xampp 'mysql\bin\mysql.exe'

if (!(Test-Path -LiteralPath $php) -or !(Test-Path -LiteralPath $mysql)) {
    throw 'XAMPP nao encontrado. Informe a pasta com o parametro -Xampp.'
}

$env:WORKONNECT_DB_NAME = $Banco
$env:WORKONNECT_MODO_FEIRA = '1'
$dbHost = if ($env:WORKONNECT_DB_HOST) { $env:WORKONNECT_DB_HOST } else { '127.0.0.1' }
$dbPort = if ($env:WORKONNECT_DB_PORT) { $env:WORKONNECT_DB_PORT } else { '3306' }
$dbUser = if ($env:WORKONNECT_DB_USER) { $env:WORKONNECT_DB_USER } else { 'root' }
$mysqlArgs = @("--host=$dbHost", "--port=$dbPort", "--user=$dbUser", '--default-character-set=utf8mb4', '--batch', '--skip-column-names')
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)

$senhaMysqlAnterior = $env:MYSQL_PWD
$env:MYSQL_PWD = $env:WORKONNECT_DB_PASSWORD
try {
    $existe = & $mysql @mysqlArgs -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$Banco';"
    if ($LASTEXITCODE -ne 0) {
        throw 'Inicie o MySQL pelo painel do XAMPP e confira a configuracao de conexao.'
    }

    if ($existe -eq '0') {
        $arquivos = @('workonnect.sql', 'dados_demonstracao.sql', 'dados_chat_demonstracao.sql')
        foreach ($arquivo in $arquivos) {
            $caminho = Join-Path $PSScriptRoot "database\$arquivo"
            $sql = Get-Content -LiteralPath $caminho -Raw -Encoding UTF8
            $sql = $sql -creplace '(?m)^(CREATE DATABASE IF NOT EXISTS |USE )workonnect\b', ('${1}' + $Banco)
            $sql | & $mysql @mysqlArgs
            if ($LASTEXITCODE -ne 0) {
                throw "Falha ao importar $arquivo. Escolha um novo nome com -Banco para tentar novamente."
            }
        }
        Write-Host "Dados ficticios preparados em $Banco."
    } else {
        $temDemo = & $mysql @mysqlArgs $Banco -e "SELECT COUNT(*) FROM usuarios WHERE email IN ('cliente.demo@workonnect.local','ana.martins@demo.workonnect.local');"
        if ($LASTEXITCODE -ne 0 -or $temDemo -ne '2') {
            throw 'O banco escolhido nao contem os dados esperados. Use -Banco com um nome novo para a feira.'
        }
    }
} finally {
    $env:MYSQL_PWD = $senhaMysqlAnterior
}

if ($SomentePreparar) { return }

$endereco = "127.0.0.1:$Porta"
if (Get-NetTCPConnection -LocalPort $Porta -State Listen -ErrorAction SilentlyContinue) {
    throw "A porta $Porta esta ocupada. Escolha outra com -Porta."
}

$parametrosPhp = @('-d', 'session.name=WORKONNECT_FEIRA', '-S', $endereco)
Write-Host "Workonnect: http://$endereco/"

if ($SegundoPlano) {
    Start-Process -FilePath $php -ArgumentList $parametrosPhp -WorkingDirectory $PSScriptRoot -WindowStyle Hidden
} else {
    Push-Location -LiteralPath $PSScriptRoot
    try {
        & $php @parametrosPhp
    } finally {
        Pop-Location
    }
}
