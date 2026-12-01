#Requires -Version 5.1
[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [string] $Backend,

    [string] $PhpExecutavel
)

$ErrorActionPreference = 'Stop'
$pastaBackend = (Resolve-Path -LiteralPath $Backend).ProviderPath
if (-not (Test-Path -LiteralPath (Join-Path $pastaBackend 'spark') -PathType Leaf)) {
    throw 'Informe o caminho da pasta backend do BargainCar.'
}

$php = if ($PhpExecutavel) {
    (Resolve-Path -LiteralPath $PhpExecutavel).ProviderPath
} else {
    (Get-Command php.exe -CommandType Application).Source
}

Push-Location -LiteralPath $pastaBackend
try {
    & $php spark anuncios:processar-renovacoes --somente-status
    if ($LASTEXITCODE -ne 0) {
        throw 'Falha ao atualizar os prazos. Verifique as migrations e o banco.'
    }
} finally {
    Pop-Location
}

$nomeTarefa = 'BargainCar - Renovacao de anuncios'
$conta = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$acao = New-ScheduledTaskAction -Execute $php -Argument 'spark anuncios:processar-renovacoes' -WorkingDirectory $pastaBackend
$gatilho = New-ScheduledTaskTrigger -Once -At ([datetime]::Now.AddMinutes(1)) -RepetitionInterval (New-TimeSpan -Minutes 15)
$configuracao = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$principal = New-ScheduledTaskPrincipal -UserId $conta -LogonType S4U -RunLevel Limited

Register-ScheduledTask -TaskName $nomeTarefa -Action $acao -Trigger $gatilho -Settings $configuracao -Principal $principal -Force | Out-Null
Write-Host "Tarefa registrada para executar a cada 15 minutos: $nomeTarefa"
