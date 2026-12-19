# Main domain par Finora

Yeh package PHP 8.1+ wali hosting ke liye hai. Server par supported PHP release, PDO MySQL, fileinfo, session storage aur MySQL/MariaDB chahiye. Backup ke liye sodium enable karein. Is folder ko seedha public_html mein upload na karein.

## 1. Pehle staging

- Domain par existing website hai to uska backup aur rollback plan rakhein. Pehle staging par test karein. Existing site ko hataane ki permission ke bina index files replace na karein. Same main domain par /crm/ chahiye to neeche path note dekhein.
- Hosting panel mein domain ka document root confirm karein. SSL certificate aur HTTPS redirect enable karein. PHP ko HTTPS flag milna chahiye. Agar proxy SSL terminate karti hai to hosting admin se trusted HTTPS mapping karayein.
- PHP settings mein display_errors Off, log_errors On, upload_max_filesize 2M ya zyada aur post_max_size 4M ya zyada rakhein. Session save path writable ho. Database max_allowed_packet uploaded file aur backup restore ke liye sufficient rakhein.
- Staging aur production ke database, session directory aur access alag rakhein. Real customer files testing mein use na karein.

## 2. Naya empty database

Hosting panel se utf8mb4 database aur dedicated user banayein. Hosting account ka prefix bhi naam mein include karein. Web user ko sirf apne database ke SELECT, INSERT, UPDATE aur DELETE rights dein. Schema import ke liye alag authorized database account use karein. Password chat mein share na karein.

Ek installation method chunein.

### Hosting panel / phpMyAdmin

1. Apne Windows PC par hosting folder mein Create-Import.bat chalayein. Ye unique password aur first-install-xxxx.sql file banata hai. Password private save karein. SQL file mein password hash hota hai.
2. Hosting phpMyAdmin mein naya empty database select karke isi generated SQL ko Import karein. SQL file public folder mein upload na karein. Existing staff wale DB par naya password set nahi hoga.
3. Admin login admin@finora.local hai. Pehli login par My account mein password badlein. Employees se client ka named Admin banakar uski login verify karein. Phir named Admin se default account disable kar sakte hain.

### Server terminal alternative

Private folder mein database.php configure karein. Schema install ke waqt schema-owner credentials chahiye. Private folder se php install.php chalayein. Printed password safe rakhein. Setup ke baad database.php ko limited web user par switch karein. php tests/check.php chala kar totals verify karein.

## 3. Files kahan rakhein

Example for a fresh domain on a hosting account named account.

- /home/account/finora-private/ has config.php, settings.php, database.php, install.php, tests and other private files.
- /home/account/public_html/ has index.html, style.css, app.js, api.php, favicon.ico, manrope.woff2 and .htaccess.
- Copy finora-private/database.example.php to finora-private/database.php and fill the real DB host, port, database name, user and password. PHP single quoted strings mein apostrophe aur backslash ko escape karein. Is file ko sirf authorized PHP user read kar sake.
- Only hosting/public_html ke contents ko domain document root mein upload karein. Private folder ka naam finora-private hi rakhein. Sibling folder structure ke liye api.php pehle se configured hai.
- Agar root /home/account/public_html/crm/ hai aur private folder /home/account/finora-private/ hai, api.php mein dono dirname(__DIR__) ko dirname(__DIR__, 2) karein. URL https://yourdomain.example/crm/ hoga. Custom nested hosting mein private path verify karein.
- Apache .htaccess headers included hain. Nginx ya managed proxy mein matching headers hosting configuration se lagayein. .htaccess restrictions se 500 aaye to host se DirectoryIndex aur headers configuration check karayein.
- Main domain mein root par fresh deployment ka URL https://yourdomain.example/ hoga. XAMPP launcher, Preview.html, SQL dumps, guides, ZIP, backups ya admin tools public directory mein nahi hone chahiye.

## 4. Acceptance aur switchover

- settings.php mein company name, product suggestions aur mandatory document labels confirm karein. Default approval rule ek verified file aur zero pending files hai.
- Staging mein sign in, roles, assignments, PDF upload, download, verification, EMI, payment, reversal, CSV aur closure ka test karein. Test ke liye local Practice DB export ko live DB mein import na karein.
- Production par SSL, no public database/config files, session expiry, restricted employee access, error logs aur backups verify karein. Sensitive data se pehle file malware scanning, privacy controls, encrypted storage, access review, lender policy aur independent security review complete karein.
- Browser se demo records live DB mein na banayein. Genuine existing records migrate karne hain to pehle write freeze, verified backup, separate restore drill aur row/receipt reconciliation karein. First-install SQL data migration nahi karta.
- Rollback ke liye previous document root aur backup preserve karein. Agar launch ke baad payments aaye hain to restore se pehle unki reconciliation karein.
- CLI backups ke liye docs/Finora-Client-Guide.pdf page 7 dekhein. Private config restore par CRM_DSN se naya empty target select karta hai. Iske liye separately authorized credentials aur new DB par create rights chahiye. Live database aur recovery target same nahi hone chahiye.
