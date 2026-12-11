param(
    [Parameter(Mandatory)]
    [string]$Carpeta
)

$ErrorActionPreference = 'Stop'
$directorio = Resolve-Path -LiteralPath $Carpeta
$word = New-Object -ComObject Word.Application
try {
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $word.AutomationSecurity = 3
    foreach ($nombre in @('Manual_02_Mi_Perfil_CDPERU', 'Guia_Rapida_02_Mi_Perfil_CDPERU')) {
        $archivo = Join-Path $directorio "$nombre.docx"
        $pdf = Join-Path $directorio "$nombre.pdf"
        $documento = $word.Documents.Open($archivo, $false, $true, $false)
        try {
            $documento.Repaginate()
            $documento.ExportAsFixedFormat($pdf, 17, $false, 0, 0, 1, 1, 0, $true, $true, 1, $true, $true, $false)
            Write-Output "$nombre`: $($documento.ComputeStatistics(2)) páginas"
        } finally {
            $documento.Close(0)
        }
    }
} finally {
    $word.Quit(0)
}
