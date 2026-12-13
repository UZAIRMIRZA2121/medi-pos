# MediPOS Desktop Installer (XAMPP ke baghair)

Client ko ab sirf **ek file** deni hai: `MediPOS-Setup-<version>.exe`.
Is mein PHP, app, database ka intezam aur launcher sab kuch hai. Client ke PC par
XAMPP, MySQL, Composer ya koi aur cheez install nahi karni.

## Client ke PC par kya hota hai

1. Client `MediPOS-Setup-x.y.z.exe` chalata hai (admin permission maangega).
2. App `C:\MediPOS` mein install hoti hai. Desktop aur Start Menu par **MediPOS**
   ka shortcut banta hai, aur Start Menu mein **Stop MediPOS** bhi.
3. Install ke aakhir mein "MediPOS tayyar ho raha hai (1-2 minute)" aata hai.
   Is dauran database (`C:\MediPOS\database\database.sqlite`) banta hai aur
   migrations chalti hain. Antivirus nayi files pehli dafa scan karta hai, is
   liye yeh kaam install ke waqt hi kar liya jata hai.
4. MediPOS shortcut kholne par app Edge ki window mein khulti hai (address bar
   ke baghair, bilkul desktop app ki tarah). Edge na ho to Chrome, aur woh bhi na
   ho to default browser.
5. Pehli dafa license activation page aata hai. Client Machine ID bhejta hai, aap
   `.lic` file bana kar dete ho (dekhein `docs/LICENSING.md`).
6. **Window band karne par server khud band ho jata hai.** Sync aur backup
   (scheduler) sirf tab chalte hain jab app khuli ho.

Client ka data (database, `.env`, license, backups) uninstall karne par bhi
`C:\MediPOS` mein rehta hai. Dobara install karne par wahi data mil jata hai.

## Installer kaise banayein (sirf aap ke PC par)

Ek dafa ke liye zaroori cheezein:

- XAMPP (PHP 8.2+, jo abhi hai, wahi PHP installer mein pack hoti hai)
- **Inno Setup 6**, free: https://jrsoftware.org/isdl.php
- License ki private key: `%USERPROFILE%\.medipos-license\private.key`

Phir project folder mein:

```powershell
powershell -ExecutionPolicy Bypass -File tools\installer\build-installer.ps1 -Version 1.0.0
```

Nateeja: `dist\MediPOS-Setup-1.0.0.exe`. Sirf yahi file client ko dein.

Kuch options:

| Option | Kaam |
|---|---|
| `-Version 1.2.0` | Installer aur client ke `APP_VERSION` ka version |
| `-SkipRelease` | `dist\medi-pos` dobara build kiye baghair sirf installer banaye |
| `-NoDev` | Dev packages nikaal kar chhota build (internet chahiye) |
| `-Publisher "Naam"` | "Apps & features" mein publisher ka naam |
| `-ClientEnv path` | Client ke `.env` ka template |

### Client `.env` mein secrets

`tools\installer\client.env` repo mein hai, is liye us mein koi secret **na** daalein.
Agar clients ko `UPDATE_SECRET_KEY`, `BUNNY_*` jaisi keys chahiye to us file ki
copy `%USERPROFILE%\.medipos-license\client.env` par bana kar wahan likhein.
Build khud wahi file utha leta hai. `APP_KEY` hamesha khali rakhein, har client
ki apni key pehli dafa khud banti hai.

## Update

Naya version: build script naye `-Version` ke saath chalayein aur naya Setup.exe
client ko dein. Woh purane ke upar install karega:

- chalti hui MediPOS pehle khud band hoti hai,
- client ka `.env`, database aur license waise hi rehte hain,
- migrations khud chalti hain.

## Masle aur hal

| Masla | Hal |
|---|---|
| Pehli dafa khulne mein dair | Normal hai (antivirus scan). Baad mein ~8 second. |
| "Port busy" | Launcher khud agla port (8001, 8002...) le leta hai. Chahein to `C:\MediPOS\.env` mein `MEDIPOS_PORT` badlen. |
| Doosre PC se (network par) kholna hai | `.env` mein `MEDIPOS_HOST=0.0.0.0` karein. Windows Firewall ek dafa poochega. |
| App start nahi hoti | `C:\MediPOS\storage\logs\launcher.log` aur `laravel-*.log` dekhein. |
| Server band karna hai | Start Menu se **Stop MediPOS**. |

## Purane XAMPP clients

Purane clients ka data MySQL mein hai, jab ke installer wala version SQLite
istemal karta hai. Un ka data abhi khud-ba-khud SQLite mein nahi jata, is ke liye
MySQL se SQLite mein data le jaane ka alag tool banana hoga. Tab tak purane
clients XAMPP par hi rahein aur installer sirf naye clients ko dein. MySQL ka
`.sql` backup SQLite wale version mein restore nahi hota (app aisi file rok deti hai).
