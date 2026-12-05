<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/islemler.php';

oturum_baslat();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

try {
    if (!db()->tablo_var_mi('kullanicilar')) {
        db()->sema_kur();
    }
} catch (Throwable $h) {
    http_response_code(500);
    sayfa('hata', ['baslik' => 'Veritabanına bağlanılamadı', 'mesaj' => 'config.php içindeki veritabanı ayarlarını kontrol edin. ' . (ayar('hata_goster') ? $h->getMessage() : '')]);
    exit;
}

$rota = is_string($_GET['r'] ?? null) ? $_GET['r'] : 'panel';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

// Hiç kullanıcı yoksa kurulum sihirbazı
if ((int) db()->deger('SELECT COUNT(*) FROM kullanicilar') === 0 && $rota !== 'kurulum') {
    yonlendir('kurulum');
}

if ($post) {
    csrf_dogrula();
}

$rotalar = [
    // rota => [GET işleyicisi, POST işleyicisi]
    'kurulum' => ['kurulum_sayfa', 'kurulum_kaydet'],
    'giris' => ['giris_sayfa', 'giris_yap'],
    'cikis' => [null, 'cikis_yap'],
    'panel' => ['panel_sayfa', null],
    'binalar' => ['binalar_sayfa', null],
    'bina' => ['bina_sayfa', null],
    'bina_form' => ['bina_form', 'bina_kaydet'],
    'bina_sil' => [null, 'bina_sil'],
    'daire' => ['daire_sayfa', null],
    'daire_form' => ['daire_form', 'daire_kaydet'],
    'daire_sil' => [null, 'daire_sil'],
    'kiraci_cikar' => [null, 'kiraci_cikar'],
    'abonelik_kaydet' => [null, 'abonelik_kaydet'],
    'odeme_ekle' => [null, 'odeme_ekle'],
    'odeme_sil' => [null, 'odeme_sil'],
    'makbuz' => ['makbuz_sayfa', null],
    'tahsilatlar' => ['tahsilatlar_sayfa', null],
    'giderler' => ['giderler_sayfa', 'gider_ekle'],
    'gider_sil' => [null, 'gider_sil'],
    'rapor' => ['rapor_sayfa', null],
    'kullanicilar' => ['kullanicilar_sayfa', 'kullanici_ekle'],
    'kullanici_sil' => [null, 'kullanici_sil'],
    'sifre_sifirla' => [null, 'sifre_sifirla'],
    'profil' => ['profil_sayfa', 'sifre_degistir'],
];

$isleyici = $rotalar[$rota][$post ? 1 : 0] ?? null;
if (!$isleyici) {
    http_response_code(404);
    giris_gerekli();
    sayfa('hata', ['baslik' => 'Sayfa bulunamadı', 'mesaj' => 'Aradığınız sayfa yok ya da taşınmış.']);
    exit;
}

try {
    $isleyici();
} catch (Throwable $h) {
    error_log((string) $h);
    http_response_code(500);
    sayfa('hata', ['baslik' => 'Beklenmeyen bir hata oluştu', 'mesaj' => ayar('hata_goster') ? $h->getMessage() : 'İşlem tamamlanamadı. Lütfen tekrar deneyin.']);
}
