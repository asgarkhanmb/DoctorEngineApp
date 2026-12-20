# Exports every table of the local DoctorEngine SQL Server database to JSON (one file per table)
# for `php artisan de:import`. Dates → "yyyy-MM-dd HH:mm:ss", bit → 0/1.
# Run: pwsh tools/export-mssql.ps1 [-Out storage/import]
param(
    [string]$Server = 'DESKTOP-9DDEKNH\SQLEXPRESS',
    [string]$Database = 'DoctorEngineDb',
    [string]$Out = (Join-Path $PSScriptRoot '..\storage\import')
)
$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force $Out | Out-Null
$cn = New-Object System.Data.SqlClient.SqlConnection "Server=$Server;Database=$Database;Integrated Security=True;TrustServerCertificate=True"
$cn.Open()
$cmd = $cn.CreateCommand()
$cmd.CommandText = "SELECT name FROM sys.tables WHERE name NOT LIKE 'Messages[_]%' AND name NOT IN ('Schema','__EFMigrationsHistory') ORDER BY name"
$tables = @(); $r = $cmd.ExecuteReader(); while ($r.Read()) { $tables += $r.GetString(0) }; $r.Close()
foreach ($t in $tables) {
    $cmd.CommandText = "SELECT * FROM [$t]"
    $r = $cmd.ExecuteReader()
    $rows = New-Object System.Collections.Generic.List[object]
    while ($r.Read()) {
        $row = [ordered]@{}
        for ($i = 0; $i -lt $r.FieldCount; $i++) {
            $v = $r.GetValue($i)
            if ($v -is [System.DBNull]) { $v = $null }
            elseif ($v -is [datetime]) { $v = $v.ToString('yyyy-MM-dd HH:mm:ss', [Globalization.CultureInfo]::InvariantCulture) }
            elseif ($v -is [datetimeoffset]) { $v = $v.UtcDateTime.ToString('yyyy-MM-dd HH:mm:ss', [Globalization.CultureInfo]::InvariantCulture) }
            elseif ($v -is [bool]) { $v = [int]$v }
            elseif ($v -is [decimal]) { $v = [double]$v }
            elseif ($v -is [guid]) { $v = $v.ToString() }
            $row[$r.GetName($i)] = $v
        }
        $rows.Add($row)
    }
    $r.Close()
    $json = if ($rows.Count -eq 0) { '[]' } else { ConvertTo-Json -InputObject ([object[]]$rows.ToArray()) -Depth 3 -Compress }
    [IO.File]::WriteAllText((Join-Path $Out "$t.json"), $json, (New-Object Text.UTF8Encoding $false))
    "{0,-28} {1}" -f $t, $rows.Count
}
$cn.Close()
