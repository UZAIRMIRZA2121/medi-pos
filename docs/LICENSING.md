# MediPOS Licensing (Offline Clients)

Yeh guide offline clients (jin ke PC par XAMPP ke saath MediPOS install hota hai) ke license system ke baare mein hai. Sab kuch **free** hai: koi ionCube ya paid encoder nahi.

---

## 1. Yeh system kya karta hai (short mein)

- Har client PC ki ek **Machine ID** hoti hai (motherboard UUID + C: drive ka volume serial). Yeh reboot aur XAMPP reinstall par nahi badalti.
- Aap (owner) apni **private key** se us Machine ID ke liye ek **license file (`.lic`)** sign karte hain. App ke andar sirf **public key** hai, is liye koi aur license nahi bana sakta.
- License ke baghair app sirf **activation page** dikhati hai (`/license`). Saari API `403` deti hai.
- License doosre computer par copy karein to kaam nahi karta (**wrong machine**).
- License mein ek **runtime key** hai jo sirf usi machine par khulti hai. Is key se store/print settings (store ka naam, address, footer, FBR token, WhatsApp token) encrypt hoti hain. Agar koi checks code se nikaal de, tab bhi doosri machine par yeh settings nahi khultin aur app toot jati hai.
- Checks kayi jagah hain: service provider boot check, middleware, sale save, invoice/sales page, reports (dashboard), shift close aur staff login. Ek check delete karne se app unlock nahi hoti.
- **Integrity check:** release build mein license se related files ke SHA-256 hashes ek signed `manifest.json` mein hain. Koi file badli to app lock.
- **Clock guard:** computer ki date peeche ki to app lock (aakhri dekhe gaye waqt aur aakhri sale ke waqt se compare hota hai).
- **Online check:** internet ho to app har kuch ghanton baad live server se poochti hai ke license revoke to nahi hua. Default: **30 din** tak online check na ho saka to lock (aap is ko license mein badal sakte hain, ya `0` kar ke band kar sakte hain).
- **Watermark:** license ka `customer_code` invoice/receipt ke neeche aur screen ke kone mein chhota sa likha hota hai, taa ke leak hui copy pehchani ja sake.

> Note: source code (git repo) mein license check **band** hai (`Edition::CLIENT = false`). Yeh sirf **release build** (`tools/build-release.ps1`) mein ON hota hai. Is liye cloud server aur aap ka development PC lock nahi hote. **Client ko hamesha release build (dist) hi dein, kabhi source folder copy na karein.**

---

## 1A. Asaan tareeqa: Online request + Admin Panel (live server par)

Ab license dene ka asaan tareeqa yeh hai. Command line ya WhatsApp par file bhejne ki zaroorat nahi:

1. Client MediPOS install karta hai. Activation page par **"Online license mangwayein"**
   mein dukaan ka naam aur phone likh kar **Request bhejein** dabata hai.
   Request Machine ID ke saath live server par chali jati hai.
2. Aap live par admin account se login karein: **Admin -> Licenses**.
   Sidebar mein pending requests ki ginti dikhti hai.
3. Request ke neeche customer name, customer code, store account (sync ke liye),
   muddat (1 saal waghera) aur "Offline days" bhar kar **Approve** dabayein.
   Mana karna ho to wajah likh kar **Reject**.
4. Client ka activation page har 30 second khud check karta hai, ya woh **Check karein**
   dabaye. License khud download ho kar lag jata hai.
5. Baad mein **Issued licenses** mein kisi bhi license ko **Deactivate** ya dobara
   **Activate** kar sakte hain. Client agle online check par (internet ho to kuch
   ghanton mein, ya "Check online now" dabane par foran) band ya chalu ho jata hai.
6. Jis client ke paas internet nahi: us ki Machine ID WhatsApp par lein,
   **Issue a license by Machine ID** se license banayein, **.lic** download kar ke bhejein.

### Do keys
| Key | Kahan | Kya karti hai |
|---|---|---|
| Master `private.key` | Sirf aap ka PC (`%USERPROFILE%\.medipos-license\`) | Har qisam ka license (offline bhi) aur release build ka integrity manifest sign karti hai |
| Online `issuer.key` | Live server, `public_html` se **bahar** | Admin panel ke Approve se license sign karti hai |

Online key se bane license par app khud sakht shartein lagati hai, chahe license mein kuch bhi likha ho:
- online check **sirf** MediPOS ke apne server se hota hai (`.env` badal kar koi naqli server nahi laga sakta);
- zyada se zyada **14 din** offline chal sakta hai;
- live server sirf unhi licenses ko "active" kehta hai jo us ke **Issued licenses** mein hain.

Is liye agar kabhi cPanel hack ho kar `issuer.key` chori ho jaye, tab bhi us se bane naqli
license zyada se zyada 14 din chalenge, phir lock. Aisa ho to: nayi online key banayein
(neeche), live par lagayein aur naya installer dein. Master key is se mehfooz rehti hai.

### Live server par ek dafa ka setup
Online key is PC par ban chuki hai: `%USERPROFILE%\.medipos-license\issuer.key`,
aur us ki public key `app/Services/License/PublicKey.php` (`ISSUER_PARTS`) mein lag chuki hai.

1. cPanel **File Manager** mein home folder (jaise `/home/<user>/`) ke andar, `public_html` se
   **bahar**, folder `medipos-license` banayein aur `issuer.key` us mein upload karein.
   Permissions `600`.
2. Live `.env` mein:
   ```
   LICENSE_ISSUER_KEY=/home/<user>/medipos-license/issuer.key
   ```
3. cPanel -> **Select PHP Version** -> Extensions mein `sodium` on ho.
4. Code deploy kar ke `php artisan migrate --force` aur `php artisan optimize:clear`.
5. **Admin -> Licenses** kholein. Upar koi peeli warning na ho to sab theek hai.
   Warning ho to wahi batati hai ke kya kami hai.

`issuer.key` ka backup bhi `private.key` ke saath USB par rakhein. Nayi online key sirf leak ki
soorat mein banayein (is se panel se diye gaye saare license band ho jayenge):

```powershell
php tools\license-generator\license.php keygen-issuer --patch --force
```

### Purane tareeqe wale license
Aap ke PC par `license.php issue` se bane license (master key) pehle jaise chalte hain.
Agar un mein online check ho to woh panel mein **"Seen online, not issued here"** mein
nazar aate hain, aur wahan se bhi Deactivate ho sakte hain.

---

## 2. Pehli dafa: keys banana (sirf ek baar)

Private key ban chuki hai aur yahan hai:

```
C:\Users\<aap ka user>\.medipos-license\private.key
```

Iski public key `app/Services/License/PublicKey.php` mein lagi hui hai.

**Zaroori:**
- `private.key` ka **backup** USB ya kisi safe jagah rakhein. Yeh gum ho gayi to naye license nahi ban sakenge (purane clients chalte rahenge, lekin renew nahi ho sakenge).
- Yeh file kabhi git mein, email mein, ya client PC par **na** dalein.
- Nayi key sirf tab banayein jab purani leak ho jaye (is se **saare** purane license invalid ho jate hain):

```powershell
php tools\license-generator\license.php keygen --patch --force
```

Key kisi aur jagah rakhni ho to `--key=D:\keys\private.key` dein ya environment variable `MEDIPOS_LICENSE_KEY` set karein.

---

## 3. Naye client ke liye license banana

### Step 1: Client ki Machine ID lein
Client PC par release build install karne ke baad browser mein MediPOS kholein. Activation page par **Machine ID** dikhegi (jaise `A7C28-AC69D-B33D7-6703B`). Copy button se copy kar ke WhatsApp par mangwa lein.

Ya client PC par MediPOS folder mein:

```powershell
php artisan license machine-id
```

### Step 2: License banayein (apne PC par, project folder mein)

```powershell
php tools\license-generator\license.php issue --machine=A7C28-AC69D-B33D7-6703B --customer-name="Al Shifa Pharmacy" --customer-code=ALSHIFA01 --store-user-id=12 --days=365 --max-staff=5
```

Options:

| Option | Matlab |
|---|---|
| `--machine` | Client ki Machine ID (zaroori) |
| `--customer-name` | Client / pharmacy ka naam (zaroori) |
| `--customer-code` | Chhota unique code, invoice par watermark banta hai (zaroori) |
| `--store-user-id` | Cloud par store user ki ID (optional) |
| `--days=365` ya `--expires=2027-12-31` ya `--expires=never` | Muddat |
| `--max-staff=5` | Kitne staff members ban sakte hain (khali = koi limit nahi) |
| `--features=*` | Features (abhi `*` = sab) |
| `--grace-days=30` | Kitne din internet ke baghair chal sakta hai. `0` = kabhi online check zaroori nahi (bilkul offline client) |
| `--check-url=...` | Online check ka URL (default: `https://medipos.pk.mutech-studio.com/api/sync/license-check`) |
| `--out=file.lic` | File kahan save ho (default: `tools/license-generator/issued/`) |

File `tools\license-generator\issued\ALSHIFA01-....lic` mein ban jati hai (yeh folder git mein nahi jata).

### Step 3: Client par activate karein
Activation page par `.lic` file **upload** karein ya uska text **paste** kar ke **Activate** dabayein. Ya:

```powershell
php artisan license install C:\path\ALSHIFA01.lic
```

License check karne ke liye: `php tools\license-generator\license.php inspect file.lic`

---

## 4. License renew karna

Same command dobara chalayein, **same `--customer-code` aur same `--machine`** ke saath, nayi muddat ke saath:

```powershell
php tools\license-generator\license.php issue --machine=A7C28-AC69D-B33D7-6703B --customer-name="Al Shifa Pharmacy" --customer-code=ALSHIFA01 --days=365
```

Client activation page (`/license`) par nayi file laga de. Purani settings safe rehti hain, kyun ke same customer + same machine ki runtime key wahi rehti hai.

> **Customer code mat badlein.** Code badla to runtime key badal jayegi aur purani encrypted settings (store naam, address, footer, tokens) nahi khulengi. Ghalti ho jaye to purana code wala license dobara laga dein.

---

## 5. Client ka computer badal gaya / Windows dobara install hui

Windows format ya nayi hard disk se Machine ID badal jati hai. Nayi Machine ID mangwa kar license is tarah banayein:

```powershell
php tools\license-generator\license.php issue --machine=NAYI-MACHINE-ID --customer-name="Al Shifa Pharmacy" --customer-code=ALSHIFA01 --days=365 --carry-from-machine=PURANI-MACHINE-ID
```

`--carry-from-machine` se purani machine ki key bhi license mein aa jati hai, is liye purane PC ka database (backup) naye PC par chal jata hai. Activate karte hi settings nayi key se dobara encrypt ho jati hain.

---

## 6. License revoke (band) karna

Yeh kaam **live (cloud) server** par hota hai. Pehle cloud par yeh code deploy kar ke migration chalayein (sirf ek baar):

```powershell
php artisan migrate
```

Phir:

```powershell
# Client ke saare license band (jo ab tak issue hue)
php artisan license:cloud revoke ALSHIFA01 --reason="Payment pending"

# Sirf ek license (license_id `inspect` se milta hai)
php artisan license:cloud revoke ALSHIFA01 --license=3f2a9c... --reason="Copied"

# Wapas chalu karna
php artisan license:cloud restore ALSHIFA01

# Kaun kaun se PC check-in kar rahe hain
php artisan license:cloud list ALSHIFA01
```

- Client ka PC agli online check par (internet hone par, kuch ghanton mein) lock ho jata hai aur message dikhata hai.
- Revoke ke **baad** issue kiya gaya naya license band nahi hota (to aap payment ke baad naya license de sakte hain), ya `restore` kar dein.
- `list` mein ek hi customer code **do alag Machine IDs** se dikhe to samajh jayein ke install copy hua hai.
- SSH na ho to phpMyAdmin se `license_revocations` table mein row daal dein: `customer_code`, `reason`, `created_at = NOW()`.

Agar client internet par kabhi nahi aata to revoke wahan tak nahi pohnchega; is liye aise clients ko chhoti muddat (`--days`) ka license dein.

---

## 7. Release build banana (`tools/build-release.ps1`)

Zaroorat: PHP (XAMPP wala theek hai, sodium extension ON), git (pehli dafa YAK Pro download karne ke liye), aur aap ki private key.

Project folder mein:

```powershell
powershell -ExecutionPolicy Bypass -File tools\build-release.ps1
```

Yeh script:
1. App ko `dist\medi-pos` mein copy karti hai, **baghair** `.env`, `tools\`, `tests\`, `.git`, private keys, license files, logs, sessions aur client data ke.
2. Build ko **CLIENT edition** banati hai (license check hamesha ON).
3. **Sirf license wali files** ko free obfuscator **YAK Pro** se obfuscate karti hai (class/method ke naam wahi rehte hain taa ke Laravel chale). Source code waisa hi rehta hai.
4. Aap ki private key se **integrity manifest** sign karti hai.
5. Check karti hai ke obfuscated build chal rahi hai aur activation page dikha rahi hai.
6. `dist\medi-pos-<version>-<date>.zip` bana deti hai.

Options: `-NoZip`, `-SkipVerify`, `-KeyPath D:\keys\private.key`, `-NoDev` (composer `--no-dev`, internet chahiye, debug packages nikal deta hai).

YAK Pro pehli dafa khud `tools\yakpro-po` mein download ho jata hai (GitHub `pk-fr/yakpro-po` + `nikic/PHP-Parser` v5). Internet na ho to yeh dono manually wahan rakh dein.

**Updates (auto-updater):** client ko update bhi isi build se banayein. Integrity list wali files (license files, `routes`, `bootstrap`, `config/license.php`, POS/Sale/Shift/Dashboard/Staff controllers, settings models, `SyncDatabase`) aur `app/Services/License/manifest.json` **hamesha saath** bhejein, warna client "files modified" par lock ho jayega.

---

## 8. Client PC setup checklist

- [ ] Sirf **release zip** install karein (`dist`), source folder ya `tools\` kabhi nahi.
- [ ] `.env` naya banayein (apne PC wala copy na karein), `php artisan key:generate`, `php artisan migrate --force`.
- [ ] `APP_DEBUG=false` aur `APP_ENV=production` rakhein.
- [ ] **MySQL root ka password** lagayein (XAMPP mein default khali hota hai) aur `.env` mein `DB_PASSWORD` update karein. phpMyAdmin ka bhi password ho.
- [ ] phpMyAdmin client ke liye band kar dein ya sirf password ke saath rakhein.
- [ ] Apache ko sirf `127.0.0.1` par sunne dein (`httpd.conf` mein `Listen 127.0.0.1:80`) agar network par doosre PC nahi chahiye.
- [ ] XAMPP folder aam nazar se door rakhein (jaise `C:\xampp` ki jagah kisi aur drive/folder mein), aur client ka Windows user **Administrator na ho**, taa ke files aasani se copy/edit na hon.
- [ ] Windows mein **date/time automatic** (internet time) ON rakhein, warna clock guard lock kar sakta hai.
- [ ] Activation ke baad apne PC se laaye hue `.lic` ki extra copies client PC se hata dein.
- [ ] Client ko batayein ke Windows format / hard disk badalne se pehle aap se baat kare (nayi Machine ID ka license chahiye hoga).

---

## 9. Messages aur hal

| Message | Matlab | Hal |
|---|---|---|
| Yeh MediPOS activate nahi hai | License file nahi | License lagayein |
| Yeh license kisi aur computer ke liye bana tha | Machine ID match nahi | Sahi Machine ID ka license banayein |
| License file badli gayi hai | Signature ghalat | Asli file dobara bhejein |
| License ki muddat khatam | Expired | Renew (section 4) |
| Date/time peeche ki gayi hai | Clock rollback | Sahi date/time lagayein, app khud khul jayegi |
| Software ki files badli gayi hain | Integrity fail | Release build dobara install karein |
| License revoke | Aap ne band kiya | `license:cloud restore` ya naya license |
| Kaafi dino se online verify nahi hua | Grace khatam | Internet connect kar ke "Check online" dabayein |

Client PC par poori detail: `php artisan license status`

---

## 10. Imandari se: free protection kya rok sakti hai, kya nahi

**Rok sakti hai:**
- Folder copy kar ke doosre PC par chalana (license, encrypted settings, Machine ID).
- License file mein muddat ya machine badalna (signature).
- Date peeche kar ke expiry se bachna.
- Aam technical banda jo `.env`, database ya ek do lines badal kar unlock karna chahe.
- Leak hui copy ka pata lagana (watermark + cloud check-ins).

**Nahi rok sakti:**
- PHP aakhir mein readable code hai. YAK Pro sirf code ko mushkil banata hai, encrypt nahi karta. Ek mahir aur mehnati programmer waqt laga kar saare checks aur public key badal kar crack kar sakta hai.
- Jo client kabhi internet par nahi aata, us par revoke nahi pohnchta (sirf expiry kaam karti hai).
- Asal hifazat: contract/agreement, client se achha rishta, chhoti muddat ke license aur updates/support sirf licensed clients ko.

**Baad mein:** zaroorat ho to **ionCube** (ya SourceGuardian) se license files ko encode kiya ja sakta hai. Yeh system usi ke saath chal jayega: build script mein YAK Pro step ki jagah ionCube encoder lagana hoga, aur client PC par ionCube loader install karna hoga.

---

## 11. Developers ke liye

- Source checkout mein license test karna ho to `.env` mein `LICENSE_ENFORCE=true` lagayein (yeh sirf ON kar sakta hai, release build mein OFF nahi hota).
- Tests: `php artisan test tests/Feature/License` (Machine ID mock hoti hai, alag test key pair use hota hai).
- Main files: `app/Services/License/*`, `app/Http/Middleware/EnsureLicensed.php`, `app/Providers/LicenseServiceProvider.php`, `app/Http/Controllers/LicenseController.php`, `tools/license-generator/license.php`, `tools/build-release.ps1`.
