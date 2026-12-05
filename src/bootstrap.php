<?php
declare(strict_types=1);

/**
 * Apartman Yönetim Sistemi — çekirdek: ayarlar, veritabanı, oturum, CSRF, yetki, yardımcılar.
 */

const UYGULAMA_ADI = 'Apartman Yönetim Sistemi';
const SURUM = '2.0.0';

define('KOK', dirname(__DIR__));

$ayarDosyasi = KOK . '/config.php';
$GLOBALS['ayar'] = file_exists($ayarDosyasi)
    ? require $ayarDosyasi
    : require KOK . '/config.example.php';

date_default_timezone_set(ayar('saat_dilimi', 'Europe/Istanbul'));

if (ayar('hata_goster', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require __DIR__ . '/Db.php';
require __DIR__ . '/Kira.php';

function ayar(string $anahtar, mixed $varsayilan = null): mixed
{
    return $GLOBALS['ayar'][$anahtar] ?? $varsayilan;
}

function db(): Db
{
    static $db = null;
    return $db ??= new Db(ayar('veritabani'));
}

// ------------------------------------------------------------------ oturum
function oturum_baslat(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('ams_oturum');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function kullanici(): ?array
{
    static $k = false;
    if ($k === false) {
        $id = $_SESSION['kullanici_id'] ?? null;
        $k = $id ? db()->satir('SELECT * FROM kullanicilar WHERE id = ?', [$id]) : null;
    }
    return $k ?: null;
}

function superadmin_mi(): bool
{
    return (kullanici()['rol'] ?? '') === 'superadmin';
}

function giris_gerekli(): array
{
    $k = kullanici();
    if (!$k) {
        yonlendir('giris');
    }
    return $k;
}

function superadmin_gerekli(): void
{
    giris_gerekli();
    if (!superadmin_mi()) {
        http_response_code(403);
        sayfa('hata', ['baslik' => 'Yetkisiz işlem', 'mesaj' => 'Bu işlem yalnızca süper yönetici tarafından yapılabilir.']);
        exit;
    }
}

// ------------------------------------------------------------------ CSRF
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_alani(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_dogrula(): void
{
    $gelen = $_POST['_csrf'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrf_token(), $gelen)) {
        http_response_code(419);
        sayfa('hata', ['baslik' => 'Oturum süresi doldu', 'mesaj' => 'Form zaman aşımına uğradı. Sayfayı yenileyip tekrar deneyin.']);
        exit;
    }
}

// ------------------------------------------------------------------ yardımcılar
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $rota = '', array $parametre = []): string
{
    $taban = rtrim(ayar('taban_url', ''), '/');
    $q = $rota === '' ? $parametre : ['r' => $rota] + $parametre;
    return $taban . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function varlik(string $yol): string
{
    $taban = rtrim(ayar('taban_url', ''), '/');
    $dosya = KOK . '/public/' . $yol;
    $v = file_exists($dosya) ? filemtime($dosya) : SURUM;
    return $taban . '/' . $yol . '?v=' . $v;
}

function yonlendir(string $rota, array $parametre = []): never
{
    header('Location: ' . url($rota, $parametre));
    exit;
}

function bildir(string $mesaj, string $tur = 'basari'): void
{
    $_SESSION['bildirim'][] = ['mesaj' => $mesaj, 'tur' => $tur];
}

function bildirimler(): array
{
    $b = $_SESSION['bildirim'] ?? [];
    unset($_SESSION['bildirim']);
    return $b;
}

function tl(float|int|string|null $tutar, bool $kurus = false): string
{
    return number_format((float) $tutar, $kurus ? 2 : 0, ',', '.') . ' ₺';
}

function tarih(?string $t): string
{
    if (!$t) {
        return '—';
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($t, 0, 10));
    return $d ? $d->format('d.m.Y') : e($t);
}

const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const AYLAR_KISA = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

function donem_adi(?string $donem, bool $kisa = false): string
{
    if (!$donem || !preg_match('/^(\d{4})-(\d{2})$/', $donem, $m)) {
        return '—';
    }
    $ad = ($kisa ? AYLAR_KISA : AYLAR)[(int) $m[2] - 1];
    return $kisa ? $ad . ' ' . substr($m[1], 2) : $ad . ' ' . $m[1];
}

function bugun(): string
{
    return ayar('bugun') ?: date('Y-m-d');
}

function girdi(string $ad, string $varsayilan = ''): string
{
    $v = $_POST[$ad] ?? $_GET[$ad] ?? $varsayilan;
    return is_string($v) ? trim($v) : $varsayilan;
}

function sayi_girdi(string $ad, float $varsayilan = 0): float
{
    $v = str_replace(['.', ' ', '₺'], '', girdi($ad));
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float) $v : $varsayilan;
}

function tarih_girdi(string $ad): ?string
{
    $v = girdi($ad);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
}

const ODEME_TURLERI = ['kira' => 'Kira', 'aidat' => 'Aidat', 'depozito' => 'Depozito', 'diger' => 'Diğer'];
const ODEME_YONTEMLERI = ['havale' => 'Havale/EFT', 'nakit' => 'Nakit', 'kart' => 'Kredi kartı'];
const ABONELIK_TURLERI = ['elektrik' => 'Elektrik', 'su' => 'Su', 'dogalgaz' => 'Doğalgaz', 'internet' => 'İnternet'];
const GIDER_KATEGORILERI = ['bakim' => 'Bakım-onarım', 'temizlik' => 'Temizlik', 'elektrik' => 'Ortak elektrik',
    'su' => 'Ortak su', 'asansor' => 'Asansör', 'vergi' => 'Vergi-harç', 'sigorta' => 'Sigorta', 'diger' => 'Diğer'];

// ------------------------------------------------------------------ görünüm
function sayfa(string $gorunum, array $veri = [], bool $duzen = true): void
{
    extract($veri, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $gorunum . '.php';
    $icerik = ob_get_clean();
    if ($duzen) {
        require __DIR__ . '/views/_duzen.php';
    } else {
        echo $icerik;
    }
}

function ikon(string $ad, int $boyut = 18): string
{
    $yollar = [
        'panel' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'bina' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h4M8 11h4M8 15h4M3 21h18"/>',
        'para' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>',
        'gider' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'rapor' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'kullanici' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 11a3 3 0 1 0 0-6M22 21a6 6 0 0 0-4-5.6"/>',
        'cikis' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'arti' => '<path d="M12 5v14M5 12h14"/>',
        'yazdir' => '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'sil' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'kalem' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'uyari' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'tel' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z"/>',
        'indir' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'anahtar' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'ev' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M9 22V12h6v10"/>',
    ];
    return '<svg class="ikon" width="' . $boyut . '" height="' . $boyut . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($yollar[$ad] ?? '') . '</svg>';
}

/** Gelir/gider çubuk grafiği (sunucu tarafında SVG; dış kütüphane yok). */
function cubuk_grafik(array $seri, int $yukseklik = 220): string
{
    $n = count($seri);
    if ($n === 0) {
        return '';
    }
    $enb = max(1, ...array_map(fn ($s) => max($s['gelir'], $s['gider']), $seri));
    $kademe = 10 ** floor(log10($enb));
    $ust = ceil($enb / $kademe) * $kademe;
    $W = 640; $H = $yukseklik; $sol = 56; $alt = 28; $ustBos = 12;
    $gw = ($W - $sol - 8) / $n;
    $ch = $H - $alt - $ustBos;
    $s = '<svg class="grafik" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Aylık gelir ve gider">';
    for ($i = 0; $i <= 4; $i++) {
        $y = $ustBos + $ch - $ch * $i / 4;
        $deger = $ust * $i / 4;
        $etiket = $deger >= 1000 ? number_format($deger / 1000, $deger % 1000 ? 1 : 0, ',', '.') . 'B' : (string) (int) $deger;
        $s .= sprintf('<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" class="izgara"/><text x="%d" y="%.1f" class="eksen" text-anchor="end">%s</text>',
            $sol, $W - 8, $y, $y, $sol - 8, $y + 4, $etiket);
    }
    foreach ($seri as $i => $v) {
        $x = $sol + $i * $gw;
        $bw = min(22, $gw * 0.3);
        foreach ([['gelir', $x + $gw / 2 - $bw - 2], ['gider', $x + $gw / 2 + 2]] as [$tur, $bx]) {
            $h = $ch * $v[$tur] / $ust;
            $s .= sprintf('<rect class="cubuk-%s" x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3"><title>%s %s: %s</title></rect>',
                $tur, $bx, $ustBos + $ch - $h, $bw, max($h, 0.5), donem_adi($v['donem']), $tur === 'gelir' ? 'tahsilat' : 'gider', tl($v[$tur]));
        }
        $s .= sprintf('<text x="%.1f" y="%d" class="eksen" text-anchor="middle">%s</text>', $x + $gw / 2, $H - 8, donem_adi($v['donem'], true));
    }
    return $s . '</svg>';
}

function durum_rozeti(string $durum): string
{
    $etiket = Kira::ETIKET[$durum] ?? ($durum === 'bos' ? 'Boş' : $durum);
    return '<span class="rozet rozet-' . e($durum) . '">' . e($etiket) . '</span>';
}

/** Tutarı Türkçe yazıyla yazar: 12.500,50 → "on iki bin beş yüz Türk lirası elli kuruş" */
function yaziyla(float $tutar): string
{
    $birler = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
    $onlar = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
    $basamak = ['', 'bin', 'milyon', 'milyar'];
    $ucl = function (int $n) use ($birler, $onlar): string {
        $y = intdiv($n, 100); $o = intdiv($n % 100, 10); $b = $n % 10;
        return trim(($y ? ($y > 1 ? $birler[$y] . ' ' : '') . 'yüz ' : '') . ($onlar[$o] ? $onlar[$o] . ' ' : '') . $birler[$b]);
    };
    $sayi = function (int $n) use ($ucl, $basamak): string {
        if ($n === 0) {
            return 'sıfır';
        }
        $parca = []; $i = 0;
        while ($n > 0 && $i < 4) {
            $g = $n % 1000;
            if ($g) {
                $parca[] = ($i === 1 && $g === 1 ? '' : $ucl($g) . ' ') . $basamak[$i];
            }
            $n = intdiv($n, 1000); $i++;
        }
        return trim(preg_replace('/\s+/', ' ', implode(' ', array_reverse($parca))));
    };
    $lira = (int) floor($tutar + 1e-9);
    $kurus = (int) round(($tutar - $lira) * 100);
    return $sayi($lira) . ' Türk lirası' . ($kurus ? ' ' . $sayi($kurus) . ' kuruş' : '');
}
