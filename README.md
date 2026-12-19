# Grup 24 · Kampüs Arıza ve Talep Bildirim Sistemi

Öğrenci kampüsteki bir arızayı veya talebi konum bilgisiyle gönderir. Görevli bildirimi alır, durumunu günceller ve öğrenciye not bırakabilir. Öğrenci son durumu kendi ekranından takip eder.

## Çalıştırma

Laravel 13, Livewire 4, Blade, Tailwind CSS 4 ve SQLite. PHP 8.5 ve Node.js 24 ile doğrulandı. SQLite için `pdo_sqlite`, görsel yükleme testleri için `gd` eklentisini etkinleştirin.

İlk kurulumda proje dizininde çalıştırın.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed --seeder=DemoSeeder
npm ci
npm run build
php artisan serve
```

Varsayılan adres [http://127.0.0.1:8000](http://127.0.0.1:8000). Aşağıdaki yerel demo hesaplarının parolası `KampusDemo24!`.

| Rol | E-posta |
| --- | --- |
| Öğrenci | `ogrenci@kampus.test` |
| Görevli | `gorevli@kampus.test` |

`DemoSeeder` yerel veya test ortamında iki hesap ve üç örnek bildirim oluşturur. `php artisan test` ile özellik testlerini çalıştırın.

Sunucudaki boş demo veritabanında aşağıdaki komut iki hesap için ortak bir parola üretir ve komut çıktısında gösterir.

```sh
php artisan migrate --seed --seeder=DemoSeeder --force
```

Mevcut demo hesaplarına yeni bir ortak parola vermek için şu komutu çalıştırın.

```sh
DEMO_ROTATE_PASSWORD=1 php artisan db:seed --class=DemoSeeder --force
```

Parolaları kendiniz belirlemek için `DEMO_STUDENT_PASSWORD` ve `DEMO_STAFF_PASSWORD` değişkenlerinin ikisini de girin. Her parola en az 16 karakter olmalıdır.

## Gereksinimler ve kabul ölçütleri

| Kimlik | Gereksinim | Kabul ölçütü |
| --- | --- | --- |
| G-01 | Öğrenci arıza veya talep kaydı oluşturur. | Tür, kategori, bina, oda veya alan, başlık ve açıklama ile kayıt açılır. İlk durum **Beklemede** olur. |
| G-02 | Öğrenci isteğe bağlı fotoğraf ekler. | JPEG, PNG veya WebP dosyası önizlenir ve kaydedilir. Yanlış dosya türü ve 10 MB üzeri dosya reddedilir. |
| G-03 | Öğrenci kendi bildirimini takip eder. | Öğrenci kendi kayıtlarını görür. Teslim alınmayı bekleyen kaydı düzenleyebilir veya geri çekebilir. |
| G-04 | Görevli bildirimi işler. | Panelde kayıtları tür ve duruma göre filtreler, sıradaki duruma geçirir ve isteğe bağlı not bırakır. |
| G-05 | Sistem erişimi rolle sınırlar. | Diğer öğrenciler kaydı ve fotoğrafı açamaz. Durumu yalnızca görevli değiştirebilir. |

Kullanılabilirlik ölçütü, formun telefonda yatay kayma olmadan çalışması ve doğrulama hatalarının ilgili alanın yanında görünmesidir. Fotoğraflar özel depoda tutulur ve yalnızca yetkili oturumdan görüntülenir.

**Kullanım senaryosu** Öğrenci oturum açar, tür ve konumu seçer, açıklama ile isteğe bağlı fotoğrafı ekler ve gönderir. Oda veya alan boşsa aynı formdaki hata mesajını görür. Görevli yeni kaydı açıp sıradaki duruma geçirir. Öğrenci güncel durumu kaydında görür.

**Durum geçişi** Beklemede → Teslim Alındı → Tamamlandı. Bekleyen bir bildirimi öğrenci geri çekebilir. Bu işlem `deleted_at` alanını doldurur ve bildirimi listelerden kaldırır.

**Veri modeli** Bir `User` birden çok `CampusReport` kaydına sahip olabilir. `campus_reports.user_id` kaydı gönderen öğrenciyi gösterir. `photo_path` özel depodaki dosyayı işaret eder, `status` alanı `ReportStatus` enum değerini tutar.

## Sunumda gösterilecek yöntemler

| Kavram | Koddaki örnek |
| --- | --- |
| MVC | [ReportController](app/Http/Controllers/ReportController.php) istekleri karşılar. [CampusReport](app/Models/CampusReport.php) veriyi ve durum kurallarını taşır. Blade görünümü üretir. Livewire, form ve durum etkileşimlerini yürütür. |
| CRUD | [ReportForm::save()](app/Livewire/ReportForm.php) oluşturur ve düzenler. [ReportController::show()](app/Http/Controllers/ReportController.php) ayrıntıyı açar, `destroy()` bekleyen kaydı geri çeker. |
| Sınıf ve nesne | `CampusReport` sınıfı ortak yapı ve davranışı tanımlar. B-204 projektör arızası bu sınıftan oluşturulan bir nesnedir. |
| Kapsülleme | `CampusReport::advanceTo()` geçiş kuralını model içinde uygular. `ReportPhotoStorage` dosya diski ve yol ayrıntısını arayüzden saklar. |
| Kalıtım | `ReportController` ve `AccountController`, [AuthenticatedPageController](app/Http/Controllers/AuthenticatedPageController.php) sınıfından `page()` metodunu devralır. |
| Arayüz uygulama (implements) | `ReportController`, Laravel'in `HasMiddleware` arayüzünü uygular. `middleware()` metodu `auth` döndürür ve rapor rotalarında oturum açılmasını zorunlu kılar. |
| Metot ezme (override) | `ReportController::viewData()`, üst sınıfın metodunu rapor ekranı için özelleştirir ve `isStaff` değerini döndürür. `#[Override]` üst sınıftaki eşleşen metodu PHP'ye doğrulatır. |
| Çok biçimlilik (polymorphism) | Aynı `page()` metodu, çalışan controller'a göre `viewName()` üzerinden bildirim listesini veya hesap ayarlarını açar. |
| Soyutlama ve görev devri | Soyut controller ortak sayfa akışını tanımlar ve görünüm adını alt sınıflara bırakır. `ReportForm` fotoğraf yükleme işini `ReportPhotoStorage` servisine devreder. |
| Constructor ve bağımlılık enjeksiyonu | Laravel, `ReportPhotoStorage` nesnesini `ReportController::__construct()` metoduna verir. Controller fotoğrafı sunarken bu nesnenin `response()` metodunu çağırır. |
| Singleton | [AppServiceProvider](app/Providers/AppServiceProvider.php) `ReportPhotoStorage` sınıfını `singleton()` ile kaydeder. Aynı Laravel container içinde çözülen çağrılar aynı nesneyi kullanır. |

```mermaid
classDiagram
    User "1" --> "0..*" CampusReport : gönderir
    Model <|-- CampusReport
    Controller <|-- AuthenticatedPageController
    AuthenticatedPageController <|-- ReportController
    AuthenticatedPageController <|-- AccountController
    HasMiddleware <|.. ReportController
    Component <|-- ReportForm
    Component <|-- ReportIndex
    Component <|-- ReportProgress
    ReportForm --> ReportPhotoStorage : store
    ReportController --> ReportPhotoStorage : response
    ReportProgress --> CampusReport : advanceTo
```

## Canlı demo

1. Bilgisayarda görevli panelini açın. Öğrenciyi telefonda veya ayrı bir tarayıcı oturumunda açın.
2. Öğrenci ekranında bina ve oda bilgisini girin. **Fotoğraf çek** ile örnek bir fotoğraf çektikten sonra bildirimi gönderin.
3. Görevli panelinde yeni bildirimi açın. Fotoğrafı gösterin ve **Teslim al** seçeneğine basın.
4. Öğrenci ekranında **Teslim Alındı** durumunu gösterin. Görevli olarak kısa bir çözüm notu ekleyip **Tamamlandı olarak işaretle** seçeneğine basın. Öğrenci ayrıntısı ve açık görevli listesi birkaç saniye içinde güncellenir.

Telefon ve bilgisayar aynı ağdaysa yerel demoyu `APP_DEBUG=false php artisan serve --host=0.0.0.0 --port=8000` ile başlatın. Telefonda `http://BILGISAYARIN_YEREL_IP_ADRESI:8000` adresini açın. Telefonun gerçekten fotoğraf çekip yüklediğini sunumdan önce deneyin. Kamera seçeneği tarayıcıya bağlıdır, hazır JPEG ile **Dosya seç** de kullanılabilir.

## PDF için ekran görüntüleri

[Öğrencinin Bildirimlerim ekranı](docs/ekran-goruntuleri/00-ogrenci-bildirimlerim.png)

1. [Öğrenci formu ve fotoğraf önizlemesi](docs/ekran-goruntuleri/01-ogrenci-bildirim-formu.png)
2. [Gönderilen bildirim ve Beklemede durumu](docs/ekran-goruntuleri/02-gonderilen-bildirim.png)
3. [Görevli paneline düşen kayıt](docs/ekran-goruntuleri/03-gorevli-paneli.png)
4. [Görevlinin bildirimi teslim alma ekranı](docs/ekran-goruntuleri/04-gorevli-durum-guncelleme.png)
5. [Öğrenciye görünen tamamlanmış bildirim ve çözüm notu](docs/ekran-goruntuleri/05-ogrenci-tamamlanan-bildirim.png)
6. [Telefonda bildirim formu](docs/ekran-goruntuleri/06-mobil-bildirim-formu.png)
7. [Kod örneği · Kapsülleme](docs/ekran-goruntuleri/07-kod-kapsulleme.png)
8. [Kod örneği · Kalıtım ve çok biçimlilik](docs/ekran-goruntuleri/08-kod-kalitim-ve-cok-bicimlilik.png)
9. [Kod örneği · Singleton](docs/ekran-goruntuleri/09-kod-singleton.png)

Görseller bir örnek projektör kaydını ve demo için hazırlanmış bir test görselini kullanır.
