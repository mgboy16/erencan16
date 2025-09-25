XAMPP/CPANEL KURULUM KILAVUZU (Admin Girişli PHP Sürümü)

1) Bu klasörün içindekileri doğrudan web köküne kopyalayın:
   - XAMPP: C:\xampp\htdocs\takip\
   - cPanel: public_html/

   DİKKAT: 'inc' klasörü, 'index.php' ile AYNI seviyede olmalı:
   C:\xampp\htdocs\takip\
      index.php
      login.php
      logout.php
      form.php
      sil.php
      create_admin.php
      inc\
        db.php, auth.php, config.php ...

2) MySQL veritabanı oluşturun (XAMPP'ta phpMyAdmin ile).
   - Veritabanı adı: arac_takip (örnek)
   - 'database.sql' dosyasını Import edin.

3) inc\config.sample.php dosyasını 'config.php' olarak kopyalayın ve içerikte
   db_host, db_name, db_user, db_pass değerlerini doldurun.
   XAMPP varsayılanı: user = root, pass = (boş).

4) İlk admin kurulum:
   Tarayıcıda http://localhost/takip/create_admin.php açın,
   kullanıcı adı/şifre belirleyin. Sonra create_admin.php dosyasını silin.

5) Giriş:
   http://localhost/takip/login.php → giriş yapın.
   Ana sayfa (giriş gerekli): http://localhost/takip/index.php

Notlar:
- CSRF koruması ve prepared statements aktif.
- Uyarı eşiği 'warn_days' config.php içinden değiştirilebilir.
