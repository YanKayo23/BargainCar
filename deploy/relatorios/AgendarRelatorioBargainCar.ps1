#Requires -Version 5.1
[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [string] $Backend,

    [string] $PhpExecutavel
)

$ErrorActionPreference = 'Stop'
$backendResolvido = (Resolve-Path -LiteralPath $Backend).ProviderPath
if (-not (Test-Path -LiteralPath (Join-Path $backendResolvido 'spark') -PathType Leaf)) {
    throw 'Informe o caminho da pasta backend do BargainCar.'
}

if ($PhpExecutavel) {
    $php = (Resolve-Path -LiteralPath $PhpExecutavel).ProviderPath
} else {
    $php = (Get-Command php.exe -CommandType Application).Source
}

Push-Location -LiteralPath $backendResolvido
try {
    & $php spark negociacoes:exportar
    if ($LASTEXITCODE -ne 0) {
        throw 'A primeira exportacao falhou. Verifique as migrations e a conexao com o banco.'
    }
} finally {
    Pop-Location
}

$nomeTarefa = 'BargainCar - Relatorio diario de negociacoes'
$conta = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$acao = New-ScheduledTaskAction -Execute $php -Argument 'spark negociacoes:exportar' -WorkingDirectory $backendResolvido
$gatilho = New-ScheduledTaskTrigger -Daily -At ([datetime]::Today.AddMinutes(15))
$configuracao = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 15) -ExecutionTimeLimit (New-TimeSpan -Minutes 20) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$principal = New-ScheduledTaskPrincipal -UserId $conta -LogonType S4U -RunLevel Limited

Register-ScheduledTask -TaskName $nomeTarefa -Action $acao -Trigger $gatilho -Settings $configuracao -Principal $principal -Force | Out-Null
Write-Host "Tarefa registrada para 00:15 no horario local: $nomeTarefa"
