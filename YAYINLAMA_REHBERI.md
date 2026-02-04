# Stok ve Müşteri Takip Sistemi – XAMPP ile Yayınlama Rehberi

Bu rehber, projeyi bilgisayarınızda XAMPP ile çalıştırmanız ve (isteğe bağlı) internette yayınlamanız için adım adım anlatır.

---

## 1. XAMPP’i Hazırlama

1. **XAMPP’i indirip kurun** (yoksa): [https://www.apachefriends.org](https://www.apachefriends.org)
2. **XAMPP Control Panel**’i açın.
3. **Apache** ve **MySQL** servislerini **Start** ile başlatın (yeşil olmaları gerekir).

---

## 2. Veritabanını Oluşturma

### Yöntem A: phpMyAdmin ile (Kolay)

1. Tarayıcıda açın: **http://localhost/phpmyadmin**
2. Üstten **SQL** sekmesine tıklayın.
3. `database/schema.sql` dosyasını bir metin editörüyle açın, **içeriğinin tamamını** kopyalayın.
4. phpMyAdmin’deki büyük metin kutusuna yapıştırın ve **Git** (Çalıştır) butonuna basın.
5. Hata yoksa `stok_takip` veritabanı ve tablolar (products, customers, transactions, payments) oluşmuş olacaktır.

### Yöntem B: MySQL konsolu ile

1. XAMPP’te **Shell** açın veya Windows’ta **cmd** açıp şunu yazın:
   ```bash
   C:\xampp\mysql\bin\mysql -u root -p
   ```
   (XAMPP kurulum yolunuz farklıysa o yolu yazın; şifre varsayılan boşsa Enter’a basın.)
2. Şu komutu çalıştırın:
   ```bash
   source C:/Users/EMİR/Desktop/cemilabi2/database/schema.sql
   ```
   (Kendi masaüstü yolunuza göre `schema.sql` yolunu düzenleyin. Windows’ta yol için `/` kullanabilirsiniz.)

---

## 3. Projeyi XAMPP’in htdocs Klasörüne Kopyalama

1. XAMPP genelde **C:\xampp\htdocs** klasörüne kurulur.
2. **cemilabi2** klasörünü (içinde `index.html`, `api.php`, `config.php`, `database` vb. olan) **htdocs** içine kopyalayın veya taşıyın.
   - Örnek yol: **C:\xampp\htdocs\cemilabi2**
3. Klasör içinde şunlar olmalı:
   - `index.html`
   - `api.php`
   - `config.php`
   - `database/schema.sql`

---

## 4. Veritabanı Ayarlarını Kontrol Etme

1. **config.php** dosyasını açın.
2. XAMPP varsayılan ayarları genelde şöyledir:
   - **host:** `localhost`
   - **dbname:** `stok_takip`
   - **username:** `root`
   - **password:** `` (boş)
3. MySQL’e şifre verdiyseniz `password` kısmına yazın; veritabanı adını değiştirdiyseniz `dbname`’i güncelleyin.

---

## 5. Siteyi Yerelde Açma

1. Tarayıcıda şu adresi açın:
   - **http://localhost/cemilabi2/**
   veya
   - **http://localhost/cemilabi2/index.html**
2. Sayfa açılıyor ve “Veritabanı bağlantısı kurulamadı” uyarısı yoksa sistem çalışıyordur.
3. Ürün ekleyip, müşteri ekleyip, işlem yaparak test edin.

---

## 6. Hata Alırsanız

- **“Veritabanı bağlantısı kurulamadı”**
  - MySQL’in XAMPP’te çalıştığından emin olun.
  - `config.php` içindeki veritabanı adı, kullanıcı ve şifrenin doğru olduğunu kontrol edin.
  - `schema.sql`’i çalıştırdığınızdan ve `stok_takip` veritabanının oluştuğundan emin olun (phpMyAdmin’den bakabilirsiniz).

- **Sayfa açılmıyor / 404**
  - Dosyaların **C:\xampp\htdocs\cemilabi2** altında olduğunu kontrol edin.
  - Apache’nin XAMPP’te çalıştığından emin olun.

- **API hatası (kayıt yapılamıyor vb.)**
  - Tarayıcıda **F12** > **Console** sekmesine bakın; kırmızı hata varsa tam metnini not alın.
  - Doğrudan test için: **http://localhost/cemilabi2/api.php/api/products** adresini açın; JSON listesi (boş `[]` bile olsa) dönüyorsa API çalışıyordur.

---

## 7. İnternette Yayınlama (Hosting)

Siteyi dışarıdan erişilebilir yapmak isterseniz:

1. **PHP + MySQL destekleyen bir hosting** seçin (çoğu web hosting bunu sunar).
2. Hosting panelinden:
   - Yeni bir **MySQL veritabanı** oluşturun.
   - Veritabanı **kullanıcı adı** ve **şifresini** alın.
3. **config.php** dosyasında:
   - `host`: hosting firmasının verdiği DB sunucu adı (genelde `localhost` veya farklı bir host)
   - `dbname`: oluşturduğunuz veritabanı adı
   - `username` ve `password`: veritabanı kullanıcısı ve şifresi
4. **schema.sql** içeriğini hosting panelindeki “phpMyAdmin” veya “MySQL / SQL” bölümünde çalıştırın; böylece tablolar oluşur.
5. Proje dosyalarını (**index.html**, **api.php**, **config.php**, gerekirse **database** klasörü) FTP veya hosting panelinin “Dosya Yöneticisi” ile sunucuya yükleyin (genelde `public_html` veya `www` klasörüne).
6. Tarayıcıda **https://siteniz.com** (veya size verilen adres) ile açıp test edin.

---

## Özet Kontrol Listesi

- [ ] XAMPP’te Apache ve MySQL çalışıyor
- [ ] `database/schema.sql` çalıştırıldı, `stok_takip` veritabanı var
- [ ] Proje **htdocs\cemilabi2** içinde
- [ ] **config.php** içinde veritabanı adı, kullanıcı ve şifre doğru
- [ ] Tarayıcıda **http://localhost/cemilabi2/** açılıyor ve veri geliyor

Bu adımları tamamladığınızda sistem XAMPP üzerinde yayında olur. İnternete açmak için 7. adımdaki hosting adımlarını uygulamanız yeterlidir.
