$ErrorActionPreference = 'Stop'

$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$websiteRoot = Join-Path $repositoryRoot 'scr'
$vendorRoot = Join-Path $repositoryRoot 'vendor'
$migrationRoot = Join-Path $repositoryRoot 'setup\database\migrations'
$maintenanceRoot = Join-Path $repositoryRoot 'setup\database\maintenance'

if (!(Test-Path -LiteralPath $websiteRoot -PathType Container)) {
    throw 'Source directory scr was not found.'
}
if (!(Test-Path -LiteralPath (Join-Path $vendorRoot 'autoload.php') -PathType Leaf)) {
    throw 'vendor/autoload.php is missing; install production dependencies before packaging.'
}

$releaseParent = Join-Path $PSScriptRoot 'releases'
[System.IO.Directory]::CreateDirectory($releaseParent) | Out-Null
$releaseName = (Get-Date -Format 'yyyyMMdd-HHmmss') + '-' + [Guid]::NewGuid().ToString('N').Substring(0, 6)
$releaseRoot = Join-Path $releaseParent $releaseName
[System.IO.Directory]::CreateDirectory($releaseRoot) | Out-Null

Add-Type -AssemblyName System.IO.Compression

function Add-ArchiveEntries {
    param(
        [System.IO.Compression.ZipArchive] $Archive,
        [object[]] $Entries
    )

    foreach ($entry in $Entries) {
        $zipEntry = $Archive.CreateEntry($entry.Name, [System.IO.Compression.CompressionLevel]::Optimal)
        $source = [System.IO.File]::OpenRead($entry.Path)
        $target = $zipEntry.Open()
        try {
            $source.CopyTo($target)
        } finally {
            $target.Dispose()
            $source.Dispose()
        }
    }
}

function New-Archive {
    param(
        [string] $Path,
        [object[]] $Entries
    )

    $stream = [System.IO.File]::Open(
        $Path,
        [System.IO.FileMode]::CreateNew,
        [System.IO.FileAccess]::ReadWrite,
        [System.IO.FileShare]::None
    )
    $archive = [System.IO.Compression.ZipArchive]::new(
        $stream,
        [System.IO.Compression.ZipArchiveMode]::Create,
        $true
    )
    try {
        Add-ArchiveEntries -Archive $archive -Entries $Entries
    } finally {
        $archive.Dispose()
        $stream.Dispose()
    }
}

$websiteEntries = New-Object System.Collections.Generic.List[object]
foreach ($file in Get-ChildItem -LiteralPath $websiteRoot -File -Recurse -Force) {
    $relative = $file.FullName.Substring($websiteRoot.Length).TrimStart('\', '/')
    $normalized = $relative.Replace('\', '/')
    $name = $file.Name.ToLowerInvariant()

    if ($normalized -match '(^|/)\.env(?:\..*)?$' -or
        $normalized -match '(^|/)config(?:\.sample)?\.php$' -or
        $normalized -match '\.(?:log|sql|bak|backup|dump|zip|pem|key|p12|pfx|sqlite|db)$') {
        continue
    }
    if ($normalized -match '^uploads/' -and $name -notin @('.htaccess', '.gitkeep')) {
        continue
    }
    if ($normalized -match '^backend/storage/' -and $name -notin @('.htaccess', '.gitkeep')) {
        continue
    }

    $websiteEntries.Add([pscustomobject]@{ Path = $file.FullName; Name = $normalized })
}

foreach ($file in Get-ChildItem -LiteralPath $vendorRoot -File -Recurse -Force) {
    $relative = $file.FullName.Substring($vendorRoot.Length).TrimStart('\', '/')
    $normalized = ('vendor/' + $relative.Replace('\', '/'))
    if ($normalized -match '(^|/)\.env(?:\..*)?$' -or
        $normalized -match '\.(?:log|sql|bak|backup|dump|zip|pem|key|p12|pfx|sqlite|db)$') {
        continue
    }
    $websiteEntries.Add([pscustomobject]@{ Path = $file.FullName; Name = $normalized })
}

foreach ($requiredPath in @('index.php', '.htaccess', 'backend/config/permissions.php', 'vendor/autoload.php')) {
    if ($websiteEntries.Name -notcontains $requiredPath) {
        throw "Required website runtime file is missing: $requiredPath"
    }
}

$databaseEntries = New-Object System.Collections.Generic.List[object]
foreach ($file in Get-ChildItem -LiteralPath $migrationRoot -Filter '*.sql' -File | Sort-Object Name) {
    if ($file.Name -eq '20261101_flash_sale_sample_campaigns.sql') {
        continue
    }
    $databaseEntries.Add([pscustomobject]@{ Path = $file.FullName; Name = 'migrations/' + $file.Name })
}
foreach ($file in Get-ChildItem -LiteralPath $maintenanceRoot -Filter '*.sql' -File | Sort-Object Name) {
    $databaseEntries.Add([pscustomobject]@{ Path = $file.FullName; Name = 'maintenance/' + $file.Name })
}

$databaseReadmePath = Join-Path $releaseRoot 'DATABASE_IMPORT.txt'
$databaseReadme = @'
HOSTING DATABASE UPDATE PACKAGE

This package contains migrations and collation diagnostics only. It does not
contain a database dump, credentials, demo accounts, destructive schema, or
customer data.

Before importing:
1. Back up the database in phpMyAdmin.
2. Identify which migrations have already run; apply only missing files in name order.
3. Test on staging first where possible. Do not rerun a migration unless its file
   explicitly says it is safe to repeat.
4. Run maintenance/diagnose_collations.sql to inspect. Run
   maintenance/normalize_collations.sql only after a backup and confirmation.

Do not import setup/database/schema.sql into an existing database; it drops
existing tables. Do not import setup/database/seed.sql into production; it
contains demo accounts, users, and transactions. The migration
20261101_flash_sale_sample_campaigns is excluded because it creates demo campaigns.
'@
[System.IO.File]::WriteAllText($databaseReadmePath, $databaseReadme, [System.Text.UTF8Encoding]::new($false))
$databaseEntries.Add([pscustomobject]@{ Path = $databaseReadmePath; Name = 'DATABASE_IMPORT.txt' })

$websiteArchive = Join-Path $releaseRoot 'hosting-website.zip'
$databaseArchive = Join-Path $releaseRoot 'hosting-database-update.zip'
New-Archive -Path $websiteArchive -Entries $websiteEntries.ToArray()
New-Archive -Path $databaseArchive -Entries $databaseEntries.ToArray()

Write-Output ('WEBSITE=' + $websiteArchive)
Write-Output ('DATABASE=' + $databaseArchive)
Write-Output ('WEBSITE_FILES=' + $websiteEntries.Count)
Write-Output ('DATABASE_FILES=' + $databaseEntries.Count)
