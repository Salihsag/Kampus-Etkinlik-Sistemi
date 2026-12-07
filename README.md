# Kampüs Etkinlik & Kulüp Yönetim Sistemi

Üniversite öğrencilerinin kulüpleri ve etkinlikleri keşfedip tek tıkla başvurabildiği, yöneticilerin de kulüp/etkinlik/başvuru yönetimini yaptığı **PHP + MySQL** web uygulaması. (Web Programlama dersi proje ödevi)

## Özellikler

**Öğrenci**
- Kayıt olma / giriş / çıkış (şifreler `password_hash` ile saklanır)
- Kulüp listesi ve kulüp detayı (kulübün yaklaşan etkinlikleri)
- Etkinlik listesi: arama, kulüp, zaman, **tarih aralığı**, kontenjan filtresi ve 4 farklı sıralama
- Etkinliğe başvuru (kontenjan kontrollü); kontenjan doluysa **bekleme listesine** katılma, yer açılınca otomatik onay
- Etkinlik **kategorileri** ve kategoriye göre filtreleme
- **Aylık takvim görünümü** ve **.ics** ile takvime ekleme (Google/Outlook/Apple)
- Profilde başvuru iptali, **şifre değiştirme** ve etkinlik girişi için **QR kod**
- Katıldığı geçmiş etkinlikleri **puanlama ve yorumlama** (ortalama puan etkinlik sayfasında)
- İletişim formu

**Kulüp başkanı** (yönetici tarafından kulübe atanır)
- Yalnızca kendi kulübünün etkinliklerini ekler/düzenler, başvuranları görür
- **QR ile yoklama** (kodu okutunca açılan bağlantı) veya listeden elle "katıldı" işaretleme

**Yönetici**
- Özet paneli: sayaçlar, katılım oranı, aylık başvuru / en popüler kulüp / doluluk grafikleri
- Kulüp başkanı atama ve kaldırma
- Kulüp ekle / düzenle (logo dahil) / sil
- Etkinlik ekle / düzenle / sil (afiş yükleme)
- Etkinliğe başvuranları listeleme ve **CSV** olarak indirme (Excel'de Türkçe karakter uyumlu)
- Gelen iletişim mesajları

**Güvenlik**
- PDO + hazırlanmış sorgular (SQL Injection'a karşı), çıktılarda `htmlspecialchars` (XSS'e karşı)
- Tüm değiştirici işlemlerde (başvuru, iptal, silme, formlar) **CSRF** korumalı POST
- Girişte `session_regenerate_id`, çıkışta oturum çerezi temizliği
- Güvenli dosya yükleme: gerçek MIME kontrolü, 2 MB sınır, rastgele dosya adı, `uploads/` içinde PHP çalıştırma kapalı
- Kontenjan işlemi transaction + `SELECT … FOR UPDATE` ile (aynı anda gelen başvurular kontenjanı aşamaz); `UNIQUE(event_id, user_id)` ile çift başvuru engellenir
- Geçmiş etkinliğe başvuru / iptal yapılamaz

**Arayüz:** duyarlı (mobil uyumlu), açık/koyu tema (sistem ayarına göre), erişilebilirlik odaklı (klavye odağı, "içeriğe geç" bağlantısı).

## Kurulum

Gereksinimler: PHP 8.0+ (PDO MySQL, fileinfo, mbstring) ve MySQL / MariaDB. XAMPP / WAMP / Laragon ile çalışır.

1. Projeyi web sunucusunun klasörüne kopyalayın (örn. `htdocs/kampus-etkinlik-sistemi`). Klasör adı önemli değildir; adresler otomatik hesaplanır.
2. `kampus_etkinlik_db.sql` dosyasını phpMyAdmin ile içe aktarın (veritabanı otomatik oluşur).
3. `config/config.example.php` dosyasını **`config/config.local.php`** olarak kopyalayıp veritabanı şifrenizi yazın. (XAMPP varsayılanı: kullanıcı `root`, şifre boş.)
4. Tarayıcıda `http://localhost/kampus-etkinlik-sistemi/` adresini açın.

Alternatif olarak bağlantı bilgileri `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` ortam değişkenleriyle de verilebilir.

Hızlı deneme (Apache gerekmeden): `php -S localhost:8000` komutunu proje klasöründe çalıştırın.

### Demo hesaplar

| Rol | E-posta | Şifre |
|---|---|---|
| Yönetici | admin@kmu.edu.tr | admin123 |
| Öğrenci | ogrenci@kmu.edu.tr | demo123 |
| Kulüp başkanı (Siber Güvenlik) | baskan@kmu.edu.tr | demo123 |

> QR kodun telefonla okunabilmesi için siteye telefondan erişilebilen adresle (örn. `http://192.168.x.x/...`) girilmelidir; `localhost` adresi telefonda çalışmaz.
> Laragon'da MySQL 3306 yerine başka portta çalışıyorsa `config.local.php` içine `'port' => 3307` ekleyin.

> Gerçek bir ortamda bu şifreleri mutlaka değiştirin.

## Klasör yapısı

```
├── index.php                 Ana sayfa
├── admin/                    Yönetim paneli (yalnızca admin rolü)
├── assets/
│   ├── css/style.css         Tasarım sistemi
│   ├── js/main.js            Form doğrulama, mobil menü, onay pencereleri
│   ├── img/                  Görseller
│   └── php/                  Öğrenci sayfaları (giriş, kayıt, etkinlik, kulüp, profil, iletişim)
├── config/                   db.php + config.example.php (config.local.php git'e girmez)
├── includes/                 bootstrap, header, footer, ortak bileşenler
├── uploads/                  Yüklenen afiş/logolar
└── kampus_etkinlik_db.sql    Şema + demo veri
```

## Veritabanı

`users`, `clubs`, `events`, `registrations`, `messages`, `announcements` tabloları. `events → clubs` ve `registrations → events/users` ilişkileri `ON DELETE CASCADE` ile tanımlıdır.
