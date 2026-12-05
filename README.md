# Apartman Yönetim Sistemi

Birden çok binayı tek panelden yönetmek için web uygulaması: binalar, daireler, kiracılar, sözleşmeler,
kira ve aidat tahsilatı, geciken ödemeler, bina giderleri, gelir-gider raporu ve yazdırılabilir makbuz.

PHP 8.1+ ile yazıldı, hiçbir kütüphane ya da framework gerektirmez. Varsayılan olarak **SQLite** ile kurulumsuz
çalışır, istenirse **MySQL/MariaDB** kullanır. Paylaşımlı hostinge (cPanel, Plesk) dosyaları yükleyip açmak yeterlidir.

![Panel](docs/ekran/02-panel.png)

## Özellikler

- **Panel:** bu ay tahsil edilen kira, geciken daireler ve toplam borç, doluluk, son 6 ayın tahsilat-gider grafiği,
  son tahsilatlar, 60 gün içinde biten sözleşmeler
- **Binalar ve daireler:** bina eklerken daireleri toplu oluşturma; her daire için kat, tip, m², kiracı, telefon,
  e-posta, sözleşme tarihleri, kira, aidat, depozito, ödeme günü
- **Kira takibi:** her ayın kirası, o döneme yazılan ödemeler kira tutarına ulaşınca ödenmiş sayılır. Durumlar:
  *Ödendi, Bekliyor, Kısmi, Gecikti*. Geçmiş aylardan kalan borç otomatik hesaplanır.
- **Daire sayfası:** son 12 ayın kira durumu, tahsilat formu (en eski ödenmemiş dönemi ve kalan tutarı önerir),
  ödeme geçmişi, elektrik/su/doğalgaz/internet abone numaraları, kiracı çıkışı
- **Tahsilatlar:** bina, ay ve türe göre filtre; Excel'de açılan CSV dışa aktarma
- **Makbuz:** tutar yazıyla, imza alanlı, tarayıcıdan yazdır ya da PDF olarak kaydet
- **Giderler:** bina bazında, kategorili (bakım, temizlik, asansör, ortak elektrik, sigorta...)
- **Rapor:** yıllık gelir-gider, aylara ve binalara göre net
- **Kullanıcılar ve roller:** *Süper yönetici* her şeyi yapar; *Yönetici* tahsilat ve gider girer, kiracı bilgisi
  günceller, ama bina/daire/kullanıcı silemez. Son hareketler kaydı tutulur.
- **Mobil uyumlu** arayüz

## Ekran görüntüleri

| | |
|---|---|
| ![Bina](docs/ekran/04-bina.png) Bina: dairelerin kira durumu | ![Daire](docs/ekran/05-daire.png) Daire: kiracı, 12 ay, tahsilat |
| ![Tahsilatlar](docs/ekran/06-tahsilatlar.png) Tahsilatlar ve CSV | ![Giderler](docs/ekran/07-giderler.png) Giderler |
| ![Rapor](docs/ekran/08-rapor.png) Gelir-gider raporu | ![Makbuz](docs/ekran/10-makbuz.png) Tahsilat makbuzu |
| ![Binalar](docs/ekran/03-binalar.png) Binalar | ![Kullanıcılar](docs/ekran/09-kullanicilar.png) Kullanıcılar ve hareketler |
| ![Daire formu](docs/ekran/11-daire-form.png) Daire ve kiracı formu | ![Giriş](docs/ekran/01-giris.png) Giriş |

<p>
  <img src="docs/ekran/12-mobil-panel.png" width="250" alt="Mobil panel">
  <img src="docs/ekran/13-mobil-daire.png" width="250" alt="Mobil daire">
  <img src="docs/ekran/14-mobil-menu.png" width="250" alt="Mobil menü">
</p>

## Kurulum

### Paylaşımlı hosting (cPanel vb.)

1. Dosyaları yükleyin. En iyisi alan adının kök dizinini `public/` klasörüne yönlendirmektir. Bunu yapamıyorsanız
   bütün klasörü `public_html` içine koyun; kökteki `index.php` ziyaretçiyi `public/`'e yönlendirir, `.htaccess`
   de `src/`, `data/` ve ayar dosyasını dışarıya kapatır.
2. `data/` klasörüne yazma izni verin (SQLite kullanacaksanız).
3. Siteyi açın. Kurulum ekranı süper yönetici hesabını oluşturmanızı ister; tablolar kendiliğinden kurulur.

MySQL kullanmak için `config.example.php` dosyasını `config.php` adıyla kopyalayıp veritabanı bilgilerini girin.

### Yerelde denemek (demo verisiyle)

```bash
git clone https://github.com/ErenBedir/Apartments-Management-System
cd Apartments-Management-System
php bin/demo.php          # 3 bina, 22 daire, 14 aylık örnek tahsilat ve gider
php -S localhost:8000 -t public
```

Tarayıcıda `http://localhost:8000` adresini açın. Giriş: **admin / demo1234** (süper yönetici) ya da
**yonetici / demo1234**. Demo verisindeki kişiler ve numaralar uydurmadır.

## Güvenlik

- Bütün sorgular PDO hazırlanmış ifadeleriyle çalışır (SQL enjeksiyonuna kapalı)
- Şifreler `password_hash` ile saklanır; eski MD5 yapısı tamamen kaldırıldı
- Her formda CSRF jetonu, bütün çıktılar HTML kaçışlı
- Oturum çerezleri `HttpOnly` ve `SameSite=Lax`; girişte oturum kimliği yenilenir
- Art arda hatalı girişte yavaşlatma; rol tabanlı yetki kontrolü
- `config.php` ve veritabanı dosyası Git'e girmez (`.gitignore`)

## Klasör yapısı

```
public/          web kökü: index.php (yönlendirici), assets/ (css, js)
src/             bootstrap.php, Db.php, Kira.php (kira durumu hesabı), islemler.php, views/
bin/demo.php     örnek veri yükleyici
data/            SQLite veritabanı (web'e kapalı)
config.example.php
```

## Sürüm geçmişi

- **2.0.0** — Sıfırdan yeniden yazıldı: güvenli giriş ve roller, kira dönemi takibi, gecikme ve borç hesabı,
  aidat ve depozito, giderler, raporlar, CSV, yazdırılabilir makbuz (dompdf gerekmez), SQLite/MySQL desteği,
  yeni arayüz.
- **0.1** — İlk iskelet sürüm.
