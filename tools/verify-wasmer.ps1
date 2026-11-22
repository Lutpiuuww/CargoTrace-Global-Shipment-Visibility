$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$auditRoot = Join-Path $projectRoot 'build/wasmer'
$auditManifest = Get-Content (Join-Path $auditRoot 'checksums.json') -Raw | ConvertFrom-Json
$auditZip = [IO.Compression.ZipFile]::OpenRead((Join-Path $projectRoot 'build/cargotrace-wasmer.zip'))
$auditSha = [Security.Cryptography.SHA256]::Create()
try {
    if (@($auditZip.Entries | Where-Object { $_.FullName.Contains('\') }).Count) { throw 'Non-portable ZIP paths' }
    if (@($auditZip.Entries | Where-Object { $_.FullName -match '(^|/)\.env($|\.)|\.(sqlite|sql|log|key)$|(^|/)auth\.json$|(^|/)\.git/' }).Count) { throw 'Forbidden files in ZIP' }
    if ($auditZip.Entries.Count -ne $auditManifest.Count + 1) { throw 'Unexpected archive file count' }
    foreach ($row in $auditManifest) {
        $diskPath = [IO.Path]::GetFullPath((Join-Path $auditRoot $row.path))
        if (-not $diskPath.StartsWith($auditRoot + [IO.Path]::DirectorySeparatorChar)) { throw 'Unsafe manifest path' }
        $disk = [IO.File]::OpenRead($diskPath)
        try { $diskHash = [BitConverter]::ToString($auditSha.ComputeHash($disk)).Replace('-','').ToLowerInvariant() } finally { $disk.Dispose() }
        if ($diskHash -ne $row.sha256) { throw "Staged hash mismatch: $($row.path)" }
        $entry = $auditZip.GetEntry($row.path)
        if (-not $entry) { throw "Missing ZIP entry: $($row.path)" }
        $entryStream = $entry.Open()
        try { $entryHash = [BitConverter]::ToString($auditSha.ComputeHash($entryStream)).Replace('-','').ToLowerInvariant() } finally { $entryStream.Dispose() }
        if ($entryHash -ne $row.sha256) { throw "ZIP hash mismatch: $($row.path)" }
    }
    $manifestReader = [IO.StreamReader]::new($auditZip.GetEntry('checksums.json').Open())
    try { $archiveManifest = $manifestReader.ReadToEnd() } finally { $manifestReader.Dispose() }
    if ($archiveManifest -ne [IO.File]::ReadAllText((Join-Path $auditRoot 'checksums.json'))) { throw 'Archive manifest mismatch' }
    foreach ($sourceRelative in @('app/Services/BookingService.php','app/Models/ShipmentOrder.php','resources/views/bookings/show.blade.php','app/Console/Commands/CheckDeployment.php')) {
        $sourceHash = (Get-FileHash (Join-Path $projectRoot $sourceRelative)).Hash
        $stageHash = (Get-FileHash (Join-Path $auditRoot ('app/'+$sourceRelative))).Hash
        if ($sourceHash -ne $stageHash) { throw 'Stale staged source' }
    }
    Write-Output "PASS $($auditManifest.Count) staged/ZIP SHA-256 checks; portable paths; required source freshness; no env, DB, logs or private key files."
} finally { $auditZip.Dispose(); $auditSha.Dispose() }
