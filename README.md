# Ders Calisma Plani

PHP + MySQL tabanli takvim, planlama ve cok kullanicili giris sistemi.

## Gereksinimler

- PHP 8.1 veya uzeri
- MySQL 8 / MariaDB
- PHP PDO MySQL uzantisi

## Kurulum

1. MySQL'de `schema.sql` dosyasini calistirin.
2. Proje dosyalarini XAMPP ortaminda `htdocs/workplan` klasorune koyun.
3. Gerekirse veritabani ayarlariniz icin ortam degiskenlerini kullanin:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
4. `http://localhost/workplan/setup.php` adresinden ilk yonetici hesabini olusturun.
5. Ilk kurulumdan sonra hesaplar sayfasindan kullanicilar ekleyebilirsiniz.
