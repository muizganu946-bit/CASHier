$dbPath = Join-Path $PSScriptRoot "night_market_booth.accdb"

if (Test-Path -LiteralPath $dbPath) {
    Write-Host "Database already exists at $dbPath"
    exit 0
}

try {
    $catalog = New-Object -ComObject ADOX.Catalog
    $catalog.Create("Provider=Microsoft.ACE.OLEDB.12.0;Data Source=$dbPath;")
    Write-Host "Created blank Access database at $dbPath"
} catch {
    Write-Error "Unable to create the Access database automatically. Create a blank .accdb file manually in the database folder."
    throw
}
