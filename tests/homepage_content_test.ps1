$ErrorActionPreference = 'Stop'

function Read-Bytes([string]$Path) {
    return [System.IO.File]::ReadAllBytes($Path)
}

function Utf8Bytes([string]$Text) {
    return [System.Text.Encoding]::UTF8.GetBytes($Text)
}

function Contains-Bytes([byte[]]$Haystack, [byte[]]$Needle) {
    if ($Needle.Length -eq 0 -or $Haystack.Length -lt $Needle.Length) {
        return $false
    }

    for ($i = 0; $i -le $Haystack.Length - $Needle.Length; $i++) {
        $matched = $true
        for ($j = 0; $j -lt $Needle.Length; $j++) {
            if ($Haystack[$i + $j] -ne $Needle[$j]) {
                $matched = $false
                break
            }
        }
        if ($matched) {
            return $true
        }
    }

    return $false
}

$root = Split-Path -Parent $PSScriptRoot
$files = @(
    (Join-Path $root 'index.php'),
    (Join-Path $root 'cart.php'),
    (Join-Path $root 'data.php'),
    (Join-Path $root 'assets/css/style.css'),
    (Join-Path $root 'assets/js/cart.js'),
    (Join-Path $root 'assets/js/cart-page.js')
)

$combinedList = New-Object System.Collections.Generic.List[byte]
foreach ($file in $files) {
    $combinedList.AddRange([byte[]](Read-Bytes $file))
    $combinedList.Add(10)
}
$combined = $combinedList.ToArray()

$required = @(
    @{ Name = 'site name'; Bytes = [byte[]](0xE5,0x8D,0x83,0xE8,0x89,0xB2,0xE5,0xAE,0xB6,0xE7,0xA7,0x81) },
    @{ Name = 'custom process'; Bytes = [byte[]](0xE5,0xAE,0x9A,0xE5,0x88,0xB6,0xE6,0xB5,0x81,0xE7,0xA8,0x8B) },
    @{ Name = 'space solutions'; Bytes = [byte[]](0xE7,0xA9,0xBA,0xE9,0x97,0xB4,0xE6,0x90,0xAD,0xE9,0x85,0x8D) },
    @{ Name = 'materials'; Bytes = [byte[]](0xE6,0x9D,0x90,0xE8,0xB4,0xA8,0xE4,0xB8,0x8E,0xE5,0xB7,0xA5,0xE8,0x89,0xBA) },
    @{ Name = 'installations'; Bytes = [byte[]](0xE5,0xAE,0xA2,0xE6,0x88,0xB7,0xE5,0xAE,0x9E,0xE6,0x99,0xAF) },
    @{ Name = 'store service'; Bytes = [byte[]](0xE5,0x88,0xB0,0xE5,0xBA,0x97,0xE6,0x9C,0x8D,0xE5,0x8A,0xA1) },
    @{ Name = 'custom-process id'; Bytes = Utf8Bytes 'id="custom-process"' },
    @{ Name = 'space-solutions id'; Bytes = Utf8Bytes 'id="space-solutions"' },
    @{ Name = 'materials id'; Bytes = Utf8Bytes 'id="materials"' },
    @{ Name = 'services id'; Bytes = Utf8Bytes 'id="services"' },
    @{ Name = 'installations id'; Bytes = Utf8Bytes 'id="installations"' },
    @{ Name = 'store id'; Bytes = Utf8Bytes 'id="store"' },
    @{ Name = 'cart button label'; Bytes = [byte[]](0xE5,0x8A,0xA0,0xE5,0x85,0xA5,0xE6,0xB8,0x85,0xE5,0x8D,0x95) },
    @{ Name = 'shopping list page'; Bytes = [byte[]](0xE8,0xB4,0xAD,0xE7,0x89,0xA9,0xE6,0xB8,0x85,0xE5,0x8D,0x95) }
)

$missing = @()
foreach ($item in $required) {
    if (-not (Contains-Bytes $combined $item.Bytes)) {
        $missing += $item.Name
    }
}

$mojibakePatterns = @(
    @{ Name = 'mojibake U+9357'; Bytes = [byte[]](0xE9,0x8D,0x97) },
    @{ Name = 'mojibake U+7039'; Bytes = [byte[]](0xE7,0x80,0xB9) },
    @{ Name = 'mojibake U+5A0C'; Bytes = [byte[]](0xE5,0xA8,0x8C) },
    @{ Name = 'mojibake U+7490'; Bytes = [byte[]](0xE7,0x92,0x90) },
    @{ Name = 'mojibake U+9225'; Bytes = [byte[]](0xE9,0x88,0xA5) }
)

$mojibakeHits = @()
foreach ($pattern in $mojibakePatterns) {
    if (Contains-Bytes $combined $pattern.Bytes) {
        $mojibakeHits += $pattern.Name
    }
}

if ($missing.Count -gt 0 -or $mojibakeHits.Count -gt 0) {
    Write-Host 'Homepage content test failed.'
    if ($missing.Count -gt 0) {
        Write-Host ('Missing required content: ' + ($missing -join ', '))
    }
    if ($mojibakeHits.Count -gt 0) {
        Write-Host ('Mojibake markers found: ' + ($mojibakeHits -join ', '))
    }
    exit 1
}

Write-Host 'Homepage content test passed.'
