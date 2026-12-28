# ============================================================
# Crystal Reports "Excel Format Options" Auto-Dismisser
# ------------------------------------------------------------
# Dialog export Excel dari Crystal COM muncul di window station
# proses Apache/PHP. Script ini polling judul window dan otomatis
# menekan Enter (tombol default) begitu dialog muncul.
#
# Deploy di server production:
#   1. Simpan file ini misal di C:\tools\crystal_excel_watcher.ps1
#   2. Jalankan background via Scheduled Task "At startup":
#        powershell -ExecutionPolicy Bypass -WindowStyle Hidden `
#          -File C:\tools\crystal_excel_watcher.ps1
#   3. Test: export Excel dari MIS — dialog hilang sendiri.
# ============================================================

$patterns = @('Excel Format Options', 'Crystal Reports')
$wshell   = New-Object -ComObject WScript.Shell

Write-Host "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] Watcher started."

while ($true) {
    try {
        foreach ($pat in $patterns) {
            # AppActivate mengembalikan $true bila window dengan judul
            # yang cocok ditemukan lalu diaktifkan.
            if ($wshell.AppActivate($pat)) {
                Start-Sleep -Milliseconds 300
                $wshell.SendKeys('{ENTER}')
                Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Dialog '$pat' di-dismiss otomatis."
            }
        }
    } catch {
        # abaikan error sesaat, loop tetap jalan
    }
    Start-Sleep -Milliseconds 700
}
