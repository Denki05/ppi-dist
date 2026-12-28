' Launcher untuk menjalankan Crystal Excel dialog watcher secara hidden.
' Dipanggil oleh Scheduled Task "CrystalExcelWatcher".
CreateObject("Wscript.Shell").Run "powershell -ExecutionPolicy Bypass -WindowStyle Hidden -File C:\tools\crystal_excel_dialog_watcher.ps1", 0, False
