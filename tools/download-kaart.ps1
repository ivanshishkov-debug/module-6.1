# Slaat de kaarttegels van de Oudegracht lokaal op, zodat de kaart ook zonder internet werkt
# en niet afhangt van de tegelserver van OpenStreetMap tijdens de presentatie.
# Uitvoeren in PowerShell vanuit de themamap:  powershell -ExecutionPolicy Bypass -File tools\download-kaart.ps1
# Kaartgegevens: (c) OpenStreetMap-bijdragers (openstreetmap.org/copyright). Alleen deze 12 tegels worden gedownload.
$zoom = 18
$headers = @{ 'User-Agent' = 'oudegracht-schoolproject/1.0 (Het Utrechts Archief opdracht)' }
foreach ($x in 134799..134801) {
  foreach ($y in 86481..86484) {
    $dir = "assets\img\kaart\$zoom\$x"
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $file = "$dir\$y.png"
    Invoke-WebRequest -Uri "https://tile.openstreetmap.org/$zoom/$x/$y.png" -Headers $headers -OutFile $file
    Write-Host "OK $zoom/$x/$y"
    Start-Sleep -Milliseconds 700
  }
}
Write-Host "Klaar. De kaart gebruikt deze bestanden nu automatisch."
