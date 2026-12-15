@echo off
title Informacoes da memoria RAM
powershell.exe -NoProfile -Command "Get-CimInstance Win32_PhysicalMemory | Format-List Manufacturer, PartNumber, Capacity, Speed, ConfiguredClockSpeed, ConfiguredVoltage, FormFactor"
echo.
pause

Get-NetTCPConnection -State Listen | Where-Object { $_.OwningProcess -in (Get-Process httpd).Id } | Select-Object LocalAddress, LocalPort -Unique
