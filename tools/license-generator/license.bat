@echo off
REM MediPOS license generator (owner only). Example:
REM   license.bat issue --machine=XXXXX-XXXXX-XXXXX-XXXXX --customer-name="Shop" --customer-code=SHOP01
php "%~dp0license.php" %*
