param([Parameter(Mandatory)][string]$Carpeta)

$ErrorActionPreference = 'Stop'
$directorio = Resolve-Path -LiteralPath $Carpeta
$word = New-Object -ComObject Word.Application
try {
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $word.AutomationSecurity = 3
    $docx = Join-Path $directorio 'Manual_Integral_Proserge_CDPERU.docx'
    $pdf = Join-Path $directorio 'Manual_Integral_Proserge_CDPERU.pdf'
    $documento = $word.Documents.Open($docx, $false, $true, $false)
    try {
        $documento.Repaginate()
        $documento.ExportAsFixedFormat($pdf, 17, $false, 0, 0, 1, 1, 0, $true, $true, 1, $true, $true, $false)
        Write-Output "$($documento.ComputeStatistics(2)) páginas exportadas"
    } finally {
        $documento.Close(0)
    }
} finally {
    $word.Quit(0)
}
