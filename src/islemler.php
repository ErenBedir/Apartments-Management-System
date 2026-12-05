<?php
declare(strict_types=1);

/* ================================================================ kurulum & giriş */

function kurulum_sayfa(): void
{
    if ((int) db()->deger('SELECT COUNT(*) FROM kullanicilar') > 0) {
        yonlendir('giris');
    }
    sayfa('kurulum', ['hata' => null], false);
}

function kurulum_kaydet(): void
{
    if ((int) db()->deger('SELECT COUNT(*) FROM kullanicilar') > 0) {
        yonlendir('giris');
    }
    $ad = girdi('ad_soyad');
    $kadi = mb_strtolower(girdi('kullanici_adi'));
    $sifre = (string) ($_POST['sifre'] ?? '');
    $hata = kullanici_dogrula($kadi, $ad, $sifre, (string) ($_POST['sifre2'] ?? ''));
    if ($hata) {
        sayfa('kurulum', ['hata' => $hata], false);
        return;
    }
    $id = db()->ekle('kullanicilar', [
        'kullanici_adi' => $kadi, 'ad_soyad' => $ad,
        'sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT), 'rol' => 'superadmin',
    ]);
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = $id;
    bildir('Kurulum tamamlandı. İlk binanızı ekleyerek başlayabilirsiniz.');
    yonlendir('panel');
}

function kullanici_dogrula(string $kadi, string $ad, string $sifre, string $sifre2): ?string
{
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $kadi)) {
        return 'Kullanıcı adı 3-30 karakter olmalı; küçük harf, rakam, nokta, tire ve alt çizgi kullanılabilir.';
    }
    if ($ad === '') {
        return 'Ad soyad boş olamaz.';
    }
    if (mb_strlen($sifre) < 8) {
        return 'Şifre en az 8 karakter olmalı.';
    }
    if ($sifre !== $sifre2) {
        return 'Şifreler eşleşmiyor.';
    }
    if (db()->deger('SELECT id FROM kullanicilar WHERE kullanici_adi = ?', [$kadi])) {
        return 'Bu kullanıcı adı alınmış.';
    }
    return null;
}

function giris_sayfa(): void
{
    if (kullanici()) {
        yonlendir('panel');
    }
    sayfa('giris', ['hata' => null, 'kadi' => ''], false);
}

function giris_yap(): void
{
    $kadi = mb_strtolower(girdi('kullanici_adi'));
    $sifre = (string) ($_POST['sifre'] ?? '');
    $deneme = &$_SESSION['giris_deneme'];
    $deneme = ($deneme ?? 0);
    if ($deneme >= 5) {
        sleep(min(10, $deneme - 3)); // kaba kuvvete karşı yavaşlatma
    }
    $k = db()->satir('SELECT * FROM kullanicilar WHERE kullanici_adi = ?', [$kadi]);
    if (!$k || !password_verify($sifre, $k['sifre_hash'])) {
        $deneme++;
        sayfa('giris', ['hata' => 'Kullanıcı adı ya da şifre hatalı.', 'kadi' => $kadi], false);
        return;
    }
    if (password_needs_rehash($k['sifre_hash'], PASSWORD_DEFAULT)) {
        db()->guncelle('kullanicilar', (int) $k['id'], ['sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT)]);
    }
    $deneme = 0;
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = (int) $k['id'];
    db()->guncelle('kullanicilar', (int) $k['id'], ['son_giris' => date('Y-m-d H:i:s')]);
    yonlendir('panel');
}

function cikis_yap(): void
{
    $_SESSION = [];
    session_destroy();
    yonlendir('giris');
}

/* ================================================================ panel */

function panel_sayfa(): void
{
    giris_gerekli();
    $bugun = bugun();
    $donem = substr($bugun, 0, 7);
    $daireler = db()->satirlar('SELECT d.*, b.ad AS bina_ad FROM daireler d JOIN binalar b ON b.id = d.bina_id ORDER BY b.ad, d.id');
    $odenen = odenen_haritasi($donem);

    $dolu = 0; $beklenen = 0.0; $tahsil = 0.0; $geciken = []; $bekleyen = 0;
    foreach ($daireler as $d) {
        if (!Kira::dolu_mu($d)) {
            continue;
        }
        $dolu++;
        if (!Kira::kapsamda_mi($d, $donem)) {
            continue;
        }
        $o = $odenen[$d['id']] ?? 0.0;
        $beklenen += (float) $d['kira_tutari'];
        $tahsil += min($o, (float) $d['kira_tutari']);
        $durum = Kira::durum($d, $donem, $o, $bugun);
        $borc = Kira::borc($d, $bugun);
        if ($borc > 0) {
            $geciken[] = $d + ['odenen' => $o, 'borc' => $borc];
        } elseif ($durum !== Kira::ODENDI) {
            $bekleyen++;
        }
    }
    usort($geciken, fn ($a, $b) => $b['borc'] <=> $a['borc']);

    $binalar = db()->satirlar('SELECT b.*, (SELECT COUNT(*) FROM daireler d WHERE d.bina_id = b.id) AS daire_sayisi,
        (SELECT COUNT(*) FROM daireler d WHERE d.bina_id = b.id AND d.kiraci_ad IS NOT NULL AND d.kiraci_ad <> \'\') AS dolu_sayisi
        FROM binalar b ORDER BY b.ad');

    $sonOdemeler = db()->satirlar('SELECT o.*, d.no AS daire_no, d.kiraci_ad, b.ad AS bina_ad FROM odemeler o
        JOIN daireler d ON d.id = o.daire_id JOIN binalar b ON b.id = d.bina_id ORDER BY o.tarih DESC, o.id DESC LIMIT 6');

    $biten = db()->satirlar("SELECT d.*, b.ad AS bina_ad FROM daireler d JOIN binalar b ON b.id = d.bina_id
        WHERE d.kiraci_ad IS NOT NULL AND d.kiraci_ad <> '' AND d.sozlesme_bitis IS NOT NULL
        AND d.sozlesme_bitis >= ? AND d.sozlesme_bitis <= ? ORDER BY d.sozlesme_bitis",
        [$bugun, (new DateTimeImmutable($bugun))->modify('+60 days')->format('Y-m-d')]);

    sayfa('panel', [
        'baslik' => 'Panel',
        'donem' => $donem,
        'toplam_daire' => count($daireler),
        'dolu' => $dolu,
        'beklenen' => $beklenen,
        'tahsil' => $tahsil,
        'geciken' => $geciken,
        'bekleyen' => $bekleyen,
        'binalar' => $binalar,
        'son_odemeler' => $sonOdemeler,
        'biten' => $biten,
        'grafik' => aylik_seri(6),
    ]);
}

/** [daire_id => o döneme yazılmış kira toplamı] */
function odenen_haritasi(string $donem): array
{
    $h = [];
    foreach (db()->satirlar("SELECT daire_id, SUM(tutar) t FROM odemeler WHERE tur = 'kira' AND donem = ? GROUP BY daire_id", [$donem]) as $r) {
        $h[(int) $r['daire_id']] = (float) $r['t'];
    }
    return $h;
}

/** Son $ay ay için tahsilat ve gider toplamları (tarih bazlı). */
function aylik_seri(int $ay, ?int $bina_id = null): array
{
    $donemler = Kira::son_donemler($ay);
    $bas = $donemler[0] . '-01';
    $kosul = $bina_id ? ' AND d.bina_id = ' . (int) $bina_id : '';
    $kosulG = $bina_id ? ' AND bina_id = ' . (int) $bina_id : '';
    $gelir = []; $gider = [];
    foreach (db()->satirlar("SELECT o.tarih, o.tutar FROM odemeler o JOIN daireler d ON d.id = o.daire_id WHERE o.tarih >= ? AND o.tur <> 'depozito' $kosul", [$bas]) as $r) {
        $gelir[substr($r['tarih'], 0, 7)] = ($gelir[substr($r['tarih'], 0, 7)] ?? 0) + (float) $r['tutar'];
    }
    foreach (db()->satirlar("SELECT tarih, tutar FROM giderler WHERE tarih >= ? $kosulG", [$bas]) as $r) {
        $gider[substr($r['tarih'], 0, 7)] = ($gider[substr($r['tarih'], 0, 7)] ?? 0) + (float) $r['tutar'];
    }
    return array_map(fn ($d) => ['donem' => $d, 'gelir' => $gelir[$d] ?? 0.0, 'gider' => $gider[$d] ?? 0.0], $donemler);
}

/* ================================================================ binalar */

function binalar_sayfa(): void
{
    giris_gerekli();
    $donem = substr(bugun(), 0, 7);
    $binalar = db()->satirlar('SELECT * FROM binalar ORDER BY ad');
    $odenen = odenen_haritasi($donem);
    foreach ($binalar as &$b) {
        $daireler = db()->satirlar('SELECT * FROM daireler WHERE bina_id = ?', [$b['id']]);
        $b['daire_sayisi'] = count($daireler);
        $b['dolu'] = count(array_filter($daireler, [Kira::class, 'dolu_mu']));
        $b['aylik_kira'] = array_sum(array_map(fn ($d) => Kira::dolu_mu($d) ? (float) $d['kira_tutari'] : 0, $daireler));
        $b['geciken'] = count(array_filter($daireler, fn ($d) => Kira::durum($d, $donem, $odenen[$d['id']] ?? 0) === Kira::GECIKTI));
    }
    sayfa('binalar', ['baslik' => 'Binalar', 'binalar' => $binalar]);
}

function bina_bul(int $id): array
{
    $b = db()->satir('SELECT * FROM binalar WHERE id = ?', [$id]);
    if (!$b) {
        http_response_code(404);
        sayfa('hata', ['baslik' => 'Bina bulunamadı', 'mesaj' => 'Bu bina silinmiş olabilir.']);
        exit;
    }
    return $b;
}

function bina_sayfa(): void
{
    giris_gerekli();
    $b = bina_bul((int) girdi('id'));
    $bugun = bugun();
    $donem = substr($bugun, 0, 7);
    $odenen = odenen_haritasi($donem);
    $daireler = db()->satirlar('SELECT * FROM daireler WHERE bina_id = ? ORDER BY (kat + 0), id', [$b['id']]);
    foreach ($daireler as &$d) {
        $d['durum'] = Kira::dolu_mu($d) ? Kira::durum($d, $donem, $odenen[$d['id']] ?? 0, $bugun) : 'bos';
        $d['borc'] = Kira::borc($d, $bugun);
        if ($d['borc'] > 0) {
            $d['durum'] = Kira::GECIKTI; // geçmiş aylardan borcu olan daire gecikmiş sayılır
        }
    }
    $giderBuAy = (float) db()->deger('SELECT COALESCE(SUM(tutar),0) FROM giderler WHERE bina_id = ? AND tarih LIKE ?', [$b['id'], $donem . '%']);
    sayfa('bina', ['baslik' => $b['ad'], 'bina' => $b, 'daireler' => $daireler, 'donem' => $donem,
        'gider_bu_ay' => $giderBuAy, 'grafik' => aylik_seri(6, (int) $b['id'])]);
}

function bina_form(): void
{
    superadmin_gerekli();
    $id = (int) girdi('id');
    $b = $id ? bina_bul($id) : ['id' => 0, 'ad' => '', 'adres' => '', 'notlar' => ''];
    sayfa('bina_form', ['baslik' => $id ? 'Binayı düzenle' : 'Yeni bina', 'bina' => $b, 'hata' => null]);
}

function bina_kaydet(): void
{
    superadmin_gerekli();
    $id = (int) girdi('id');
    $veri = ['ad' => girdi('ad'), 'adres' => girdi('adres') ?: null, 'notlar' => girdi('notlar') ?: null];
    if ($veri['ad'] === '') {
        sayfa('bina_form', ['baslik' => 'Bina', 'bina' => ['id' => $id] + $veri, 'hata' => 'Bina adı boş olamaz.']);
        return;
    }
    if ($id) {
        bina_bul($id);
        db()->guncelle('binalar', $id, $veri);
        hareket_kaydet("Bina güncellendi: {$veri['ad']}");
        bildir('Bina güncellendi.');
    } else {
        $id = db()->ekle('binalar', $veri);
        $adet = max(0, min(200, (int) girdi('daire_adedi')));
        $katBasi = max(1, (int) girdi('kat_basina', '2'));
        for ($i = 1; $i <= $adet; $i++) {
            db()->ekle('daireler', ['bina_id' => $id, 'no' => (string) $i, 'kat' => (string) intdiv($i - 1, $katBasi)]);
        }
        hareket_kaydet("Bina eklendi: {$veri['ad']} ($adet daire)");
        bildir($adet ? "Bina ve $adet daire oluşturuldu." : 'Bina eklendi.');
    }
    yonlendir('bina', ['id' => $id]);
}

function bina_sil(): void
{
    superadmin_gerekli();
    $b = bina_bul((int) girdi('id'));
    if (girdi('onay') !== $b['ad']) {
        bildir('Silmek için bina adını aynen yazmalısınız.', 'hata');
        yonlendir('bina_form', ['id' => $b['id']]);
    }
    db()->calistir('DELETE FROM binalar WHERE id = ?', [$b['id']]);
    hareket_kaydet("Bina silindi: {$b['ad']}");
    bildir('Bina ve bütün kayıtları silindi.');
    yonlendir('binalar');
}

/* ================================================================ daireler */

function daire_bul(int $id): array
{
    $d = db()->satir('SELECT d.*, b.ad AS bina_ad, b.adres AS bina_adres FROM daireler d JOIN binalar b ON b.id = d.bina_id WHERE d.id = ?', [$id]);
    if (!$d) {
        http_response_code(404);
        sayfa('hata', ['baslik' => 'Daire bulunamadı', 'mesaj' => 'Bu daire silinmiş olabilir.']);
        exit;
    }
    return $d;
}

function daire_sayfa(): void
{
    giris_gerekli();
    $d = daire_bul((int) girdi('id'));
    $abonelik = [];
    foreach (db()->satirlar('SELECT * FROM abonelikler WHERE daire_id = ?', [$d['id']]) as $a) {
        $abonelik[$a['tur']] = $a['abone_no'];
    }
    $odemeler = db()->satirlar('SELECT o.*, k.ad_soyad AS kaydeden FROM odemeler o LEFT JOIN kullanicilar k ON k.id = o.kaydeden_id
        WHERE o.daire_id = ? ORDER BY o.tarih DESC, o.id DESC', [$d['id']]);
    $cizelge = Kira::zaman_cizelgesi($d, 12);
    // ödeme formunda önerilecek dönem: en eski ödenmemiş dönem, yoksa bu ay
    $oneri = substr(bugun(), 0, 7);
    foreach ($cizelge as $donem => $c) {
        if (in_array($c['durum'], [Kira::GECIKTI, Kira::KISMI], true)) {
            $oneri = $donem;
            break;
        }
    }
    $odenenOneri = $cizelge[$oneri]['odenen'] ?? 0;
    sayfa('daire', [
        'baslik' => $d['bina_ad'] . ' · Daire ' . $d['no'],
        'daire' => $d,
        'abonelik' => $abonelik,
        'odemeler' => $odemeler,
        'cizelge' => $cizelge,
        'borc' => Kira::borc($d),
        'oneri_donem' => $oneri,
        'oneri_tutar' => max(0, (float) $d['kira_tutari'] - $odenenOneri),
        'toplam_tahsilat' => array_sum(array_map(fn ($o) => $o['tur'] !== 'depozito' ? (float) $o['tutar'] : 0, $odemeler)),
    ]);
}

const DAIRE_ALANLARI = ['no', 'kat', 'tip', 'metrekare', 'kiraci_ad', 'kiraci_tel', 'kiraci_eposta', 'kiraci_tc',
    'sozlesme_baslangic', 'sozlesme_bitis', 'kira_tutari', 'aidat_tutari', 'depozito', 'odeme_gunu', 'notlar'];

function daire_form(): void
{
    giris_gerekli();
    $id = (int) girdi('id');
    if ($id) {
        $d = daire_bul($id);
    } else {
        superadmin_gerekli();
        $b = bina_bul((int) girdi('bina_id'));
        $d = array_fill_keys(DAIRE_ALANLARI, '') + ['id' => 0, 'bina_id' => $b['id'], 'bina_ad' => $b['ad'], 'odeme_gunu' => 5];
    }
    sayfa('daire_form', ['baslik' => $id ? 'Daireyi düzenle' : 'Yeni daire', 'daire' => $d, 'hata' => null]);
}

function daire_kaydet(): void
{
    giris_gerekli();
    $id = (int) girdi('id');
    $veri = [
        'no' => girdi('no'),
        'kat' => girdi('kat') ?: null,
        'tip' => girdi('tip') ?: null,
        'metrekare' => girdi('metrekare') !== '' ? (int) girdi('metrekare') : null,
        'kiraci_ad' => girdi('kiraci_ad') ?: null,
        'kiraci_tel' => girdi('kiraci_tel') ?: null,
        'kiraci_eposta' => girdi('kiraci_eposta') ?: null,
        'kiraci_tc' => girdi('kiraci_tc') ?: null,
        'sozlesme_baslangic' => tarih_girdi('sozlesme_baslangic'),
        'sozlesme_bitis' => tarih_girdi('sozlesme_bitis'),
        'kira_tutari' => sayi_girdi('kira_tutari'),
        'aidat_tutari' => sayi_girdi('aidat_tutari'),
        'depozito' => sayi_girdi('depozito'),
        'odeme_gunu' => max(1, min(28, (int) girdi('odeme_gunu', '5'))),
        'notlar' => girdi('notlar') ?: null,
    ];
    $hata = null;
    if ($veri['no'] === '') {
        $hata = 'Daire numarası boş olamaz.';
    } elseif ($veri['kiraci_eposta'] && !filter_var($veri['kiraci_eposta'], FILTER_VALIDATE_EMAIL)) {
        $hata = 'E-posta adresi geçersiz.';
    } elseif ($veri['sozlesme_baslangic'] && $veri['sozlesme_bitis'] && $veri['sozlesme_bitis'] < $veri['sozlesme_baslangic']) {
        $hata = 'Sözleşme bitişi başlangıçtan önce olamaz.';
    } elseif ($veri['kiraci_ad'] && $veri['kira_tutari'] <= 0) {
        $hata = 'Kiracı varsa aylık kira tutarı girilmeli.';
    }
    if ($id) {
        $eski = daire_bul($id);
        $bina_id = (int) $eski['bina_id'];
    } else {
        superadmin_gerekli();
        $bina_id = (int) bina_bul((int) girdi('bina_id'))['id'];
    }
    if (!$hata && db()->deger('SELECT id FROM daireler WHERE bina_id = ? AND no = ? AND id <> ?', [$bina_id, $veri['no'], $id])) {
        $hata = 'Bu binada aynı numaralı bir daire zaten var.';
    }
    if ($hata) {
        $bina = db()->satir('SELECT ad FROM binalar WHERE id = ?', [$bina_id]);
        sayfa('daire_form', ['baslik' => 'Daire', 'daire' => ['id' => $id, 'bina_id' => $bina_id, 'bina_ad' => $bina['ad'] ?? ''] + $veri, 'hata' => $hata]);
        return;
    }
    if ($id) {
        db()->guncelle('daireler', $id, $veri);
        hareket_kaydet("Daire güncellendi: #$id");
        bildir('Daire bilgileri kaydedildi.');
    } else {
        $id = db()->ekle('daireler', ['bina_id' => $bina_id] + $veri);
        hareket_kaydet("Daire eklendi: #$id");
        bildir('Daire eklendi.');
    }
    yonlendir('daire', ['id' => $id]);
}

function daire_sil(): void
{
    superadmin_gerekli();
    $d = daire_bul((int) girdi('id'));
    db()->calistir('DELETE FROM daireler WHERE id = ?', [$d['id']]);
    hareket_kaydet("Daire silindi: {$d['bina_ad']} {$d['no']}");
    bildir('Daire ve ödeme geçmişi silindi.');
    yonlendir('bina', ['id' => $d['bina_id']]);
}

function kiraci_cikar(): void
{
    giris_gerekli();
    $d = daire_bul((int) girdi('id'));
    $bitis = tarih_girdi('bitis') ?? bugun();
    db()->ekle('hareketler', ['kullanici_id' => kullanici()['id'],
        'islem' => "Kiracı çıkışı: {$d['bina_ad']} {$d['no']} — {$d['kiraci_ad']} ({$d['kiraci_tel']}), sözleşme {$d['sozlesme_baslangic']} / $bitis"]);
    db()->guncelle('daireler', (int) $d['id'], ['kiraci_ad' => null, 'kiraci_tel' => null, 'kiraci_eposta' => null,
        'kiraci_tc' => null, 'sozlesme_baslangic' => null, 'sozlesme_bitis' => null]);
    bildir('Kiracı çıkışı yapıldı; daire boş olarak işaretlendi. Ödeme geçmişi korunur.');
    yonlendir('daire', ['id' => $d['id']]);
}

function abonelik_kaydet(): void
{
    giris_gerekli();
    $d = daire_bul((int) girdi('id'));
    foreach (array_keys(ABONELIK_TURLERI) as $tur) {
        $no = girdi('abone_' . $tur);
        db()->calistir('DELETE FROM abonelikler WHERE daire_id = ? AND tur = ?', [$d['id'], $tur]);
        if ($no !== '') {
            db()->ekle('abonelikler', ['daire_id' => $d['id'], 'tur' => $tur, 'abone_no' => $no]);
        }
    }
    bildir('Abonelik numaraları kaydedildi.');
    yonlendir('daire', ['id' => $d['id']]);
}

/* ================================================================ ödemeler */

function odeme_ekle(): void
{
    giris_gerekli();
    $d = daire_bul((int) girdi('id'));
    $tur = array_key_exists(girdi('tur'), ODEME_TURLERI) ? girdi('tur') : 'kira';
    $donem = preg_match('/^\d{4}-\d{2}$/', girdi('donem')) ? girdi('donem') : null;
    $tutar = sayi_girdi('tutar');
    $tarih = tarih_girdi('tarih') ?? bugun();
    if ($tutar <= 0) {
        bildir('Tutar sıfırdan büyük olmalı.', 'hata');
        yonlendir('daire', ['id' => $d['id']]);
    }
    if (in_array($tur, ['kira', 'aidat'], true) && !$donem) {
        bildir('Kira ve aidat ödemeleri için dönem seçilmeli.', 'hata');
        yonlendir('daire', ['id' => $d['id']]);
    }
    $id = db()->ekle('odemeler', [
        'daire_id' => $d['id'], 'tur' => $tur, 'donem' => $donem, 'tutar' => $tutar, 'tarih' => $tarih,
        'yontem' => array_key_exists(girdi('yontem'), ODEME_YONTEMLERI) ? girdi('yontem') : 'havale',
        'aciklama' => girdi('aciklama') ?: null, 'kaydeden_id' => kullanici()['id'],
    ]);
    hareket_kaydet(sprintf('Tahsilat: %s %s, %s %s', $d['bina_ad'], $d['no'], ODEME_TURLERI[$tur], tl($tutar)));
    bildir(sprintf('%s tahsilatı kaydedildi (%s). <a href="%s" target="_blank">Makbuzu yazdır</a>', ODEME_TURLERI[$tur], tl($tutar, true), e(url('makbuz', ['id' => $id]))));
    yonlendir('daire', ['id' => $d['id']]);
}

function odeme_sil(): void
{
    superadmin_gerekli();
    $o = db()->satir('SELECT * FROM odemeler WHERE id = ?', [(int) girdi('id')]);
    if ($o) {
        db()->calistir('DELETE FROM odemeler WHERE id = ?', [$o['id']]);
        hareket_kaydet("Ödeme silindi: #{$o['id']} " . tl($o['tutar']));
        bildir('Ödeme kaydı silindi.');
        yonlendir('daire', ['id' => $o['daire_id']]);
    }
    yonlendir('panel');
}

function makbuz_sayfa(): void
{
    giris_gerekli();
    $o = db()->satir('SELECT o.*, d.no AS daire_no, d.kat, d.kiraci_ad, d.kiraci_tc, b.ad AS bina_ad, b.adres AS bina_adres, k.ad_soyad AS kaydeden
        FROM odemeler o JOIN daireler d ON d.id = o.daire_id JOIN binalar b ON b.id = d.bina_id
        LEFT JOIN kullanicilar k ON k.id = o.kaydeden_id WHERE o.id = ?', [(int) girdi('id')]);
    if (!$o) {
        sayfa('hata', ['baslik' => 'Makbuz bulunamadı', 'mesaj' => 'Ödeme kaydı silinmiş olabilir.']);
        return;
    }
    sayfa('makbuz', ['o' => $o], false);
}

function tahsilatlar_sayfa(): void
{
    giris_gerekli();
    $bina = (int) girdi('bina');
    $ay = preg_match('/^\d{4}-\d{2}$/', girdi('ay')) ? girdi('ay') : '';
    $tur = array_key_exists(girdi('tur'), ODEME_TURLERI) ? girdi('tur') : '';
    $daire = (int) girdi('daire');
    $kosul = []; $p = [];
    if ($daire) { $kosul[] = 'o.daire_id = ?'; $p[] = $daire; }
    if ($bina) { $kosul[] = 'd.bina_id = ?'; $p[] = $bina; }
    if ($ay) { $kosul[] = 'o.tarih LIKE ?'; $p[] = $ay . '%'; }
    if ($tur) { $kosul[] = 'o.tur = ?'; $p[] = $tur; }
    $where = $kosul ? 'WHERE ' . implode(' AND ', $kosul) : '';
    $odemeler = db()->satirlar("SELECT o.*, d.no AS daire_no, d.kiraci_ad, b.ad AS bina_ad, k.ad_soyad AS kaydeden
        FROM odemeler o JOIN daireler d ON d.id = o.daire_id JOIN binalar b ON b.id = d.bina_id
        LEFT JOIN kullanicilar k ON k.id = o.kaydeden_id $where ORDER BY o.tarih DESC, o.id DESC LIMIT " . (girdi('csv') === '1' ? 100000 : 300), $p);

    if (girdi('csv') === '1') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tahsilatlar-' . ($ay ?: 'tumu') . '.csv"');
        $f = fopen('php://output', 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Tarih', 'Bina', 'Daire', 'Kiracı', 'Tür', 'Dönem', 'Tutar', 'Yöntem', 'Açıklama', 'Kaydeden'], ';');
        foreach ($odemeler as $o) {
            fputcsv($f, [$o['tarih'], $o['bina_ad'], $o['daire_no'], $o['kiraci_ad'], ODEME_TURLERI[$o['tur']] ?? $o['tur'],
                $o['donem'], number_format((float) $o['tutar'], 2, ',', ''), ODEME_YONTEMLERI[$o['yontem']] ?? $o['yontem'],
                $o['aciklama'], $o['kaydeden']], ';');
        }
        exit;
    }
    sayfa('tahsilatlar', [
        'baslik' => 'Tahsilatlar', 'odemeler' => $odemeler, 'binalar' => db()->satirlar('SELECT id, ad FROM binalar ORDER BY ad'),
        'f' => ['bina' => $bina, 'ay' => $ay, 'tur' => $tur, 'daire' => $daire],
        'daire' => $daire ? daire_bul($daire) : null,
        'toplam' => array_sum(array_column($odemeler, 'tutar')),
    ]);
}

/* ================================================================ giderler */

function giderler_sayfa(?string $hata = null): void
{
    giris_gerekli();
    $bina = (int) girdi('bina');
    $ay = preg_match('/^\d{4}-\d{2}$/', girdi('ay')) ? girdi('ay') : '';
    $kosul = []; $p = [];
    if ($bina) { $kosul[] = 'g.bina_id = ?'; $p[] = $bina; }
    if ($ay) { $kosul[] = 'g.tarih LIKE ?'; $p[] = $ay . '%'; }
    $where = $kosul ? 'WHERE ' . implode(' AND ', $kosul) : '';
    $giderler = db()->satirlar("SELECT g.*, b.ad AS bina_ad, k.ad_soyad AS kaydeden FROM giderler g
        JOIN binalar b ON b.id = g.bina_id LEFT JOIN kullanicilar k ON k.id = g.kaydeden_id $where ORDER BY g.tarih DESC, g.id DESC LIMIT 500", $p);
    $kategori = [];
    foreach ($giderler as $g) {
        $kategori[$g['kategori']] = ($kategori[$g['kategori']] ?? 0) + (float) $g['tutar'];
    }
    arsort($kategori);
    sayfa('giderler', ['baslik' => 'Giderler', 'giderler' => $giderler, 'kategori' => $kategori, 'hata' => $hata,
        'binalar' => db()->satirlar('SELECT id, ad FROM binalar ORDER BY ad'), 'f' => ['bina' => $bina, 'ay' => $ay],
        'toplam' => array_sum(array_column($giderler, 'tutar'))]);
}

function gider_ekle(): void
{
    giris_gerekli();
    $bina = db()->satir('SELECT * FROM binalar WHERE id = ?', [(int) girdi('bina_id')]);
    $tutar = sayi_girdi('tutar');
    $kat = array_key_exists(girdi('kategori'), GIDER_KATEGORILERI) ? girdi('kategori') : 'diger';
    if (!$bina || $tutar <= 0) {
        giderler_sayfa('Bina seçin ve sıfırdan büyük bir tutar girin.');
        return;
    }
    db()->ekle('giderler', ['bina_id' => $bina['id'], 'kategori' => $kat, 'tutar' => $tutar,
        'tarih' => tarih_girdi('tarih') ?? bugun(), 'aciklama' => girdi('aciklama') ?: null, 'kaydeden_id' => kullanici()['id']]);
    hareket_kaydet("Gider: {$bina['ad']} " . GIDER_KATEGORILERI[$kat] . ' ' . tl($tutar));
    bildir('Gider kaydedildi.');
    yonlendir('giderler');
}

function gider_sil(): void
{
    superadmin_gerekli();
    db()->calistir('DELETE FROM giderler WHERE id = ?', [(int) girdi('id')]);
    bildir('Gider silindi.');
    yonlendir('giderler');
}

/* ================================================================ rapor */

function rapor_sayfa(): void
{
    giris_gerekli();
    $yil = (int) (girdi('yil') ?: substr(bugun(), 0, 4));
    $binalar = db()->satirlar('SELECT id, ad FROM binalar ORDER BY ad');
    $satirlar = [];
    $ayToplam = array_fill(1, 12, ['gelir' => 0.0, 'gider' => 0.0]);
    foreach ($binalar as $b) {
        $s = ['ad' => $b['ad'], 'id' => $b['id'], 'aylar' => array_fill(1, 12, ['gelir' => 0.0, 'gider' => 0.0])];
        foreach (db()->satirlar("SELECT o.tarih, o.tutar FROM odemeler o JOIN daireler d ON d.id = o.daire_id
            WHERE d.bina_id = ? AND o.tarih LIKE ? AND o.tur <> 'depozito'", [$b['id'], $yil . '%']) as $r) {
            $m = (int) substr($r['tarih'], 5, 2);
            $s['aylar'][$m]['gelir'] += (float) $r['tutar'];
            $ayToplam[$m]['gelir'] += (float) $r['tutar'];
        }
        foreach (db()->satirlar('SELECT tarih, tutar FROM giderler WHERE bina_id = ? AND tarih LIKE ?', [$b['id'], $yil . '%']) as $r) {
            $m = (int) substr($r['tarih'], 5, 2);
            $s['aylar'][$m]['gider'] += (float) $r['tutar'];
            $ayToplam[$m]['gider'] += (float) $r['tutar'];
        }
        $s['gelir'] = array_sum(array_column($s['aylar'], 'gelir'));
        $s['gider'] = array_sum(array_column($s['aylar'], 'gider'));
        $satirlar[] = $s;
    }
    $yillar = db()->satirlar("SELECT DISTINCT substr(tarih,1,4) AS y FROM odemeler UNION SELECT DISTINCT substr(tarih,1,4) FROM giderler ORDER BY 1 DESC");
    sayfa('rapor', ['baslik' => 'Gelir-gider raporu', 'yil' => $yil, 'satirlar' => $satirlar, 'ay_toplam' => $ayToplam,
        'yillar' => array_unique(array_merge([substr(bugun(), 0, 4)], array_column($yillar, 'y')))]);
}

/* ================================================================ kullanıcılar */

function kullanicilar_sayfa(?string $hata = null): void
{
    superadmin_gerekli();
    sayfa('kullanicilar', ['baslik' => 'Kullanıcılar', 'hata' => $hata,
        'kullanicilar' => db()->satirlar('SELECT * FROM kullanicilar ORDER BY rol DESC, ad_soyad'),
        'hareketler' => db()->satirlar('SELECT h.*, k.ad_soyad FROM hareketler h LEFT JOIN kullanicilar k ON k.id = h.kullanici_id ORDER BY h.id DESC LIMIT 25')]);
}

function kullanici_ekle(): void
{
    superadmin_gerekli();
    $kadi = mb_strtolower(girdi('kullanici_adi'));
    $ad = girdi('ad_soyad');
    $sifre = (string) ($_POST['sifre'] ?? '');
    $hata = kullanici_dogrula($kadi, $ad, $sifre, $sifre);
    if ($hata) {
        kullanicilar_sayfa($hata);
        return;
    }
    db()->ekle('kullanicilar', ['kullanici_adi' => $kadi, 'ad_soyad' => $ad,
        'sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT), 'rol' => girdi('rol') === 'superadmin' ? 'superadmin' : 'yonetici']);
    hareket_kaydet("Kullanıcı eklendi: $kadi");
    bildir("$ad eklendi.");
    yonlendir('kullanicilar');
}

function kullanici_sil(): void
{
    superadmin_gerekli();
    $id = (int) girdi('id');
    if ($id === (int) kullanici()['id']) {
        bildir('Kendi hesabınızı silemezsiniz.', 'hata');
    } else {
        db()->calistir('DELETE FROM kullanicilar WHERE id = ?', [$id]);
        hareket_kaydet("Kullanıcı silindi: #$id");
        bildir('Kullanıcı silindi.');
    }
    yonlendir('kullanicilar');
}

function sifre_sifirla(): void
{
    superadmin_gerekli();
    $id = (int) girdi('id');
    $yeni = substr(strtr(base64_encode(random_bytes(9)), '+/', 'kx'), 0, 12);
    db()->guncelle('kullanicilar', $id, ['sifre_hash' => password_hash($yeni, PASSWORD_DEFAULT)]);
    hareket_kaydet("Şifre sıfırlandı: #$id");
    bildir('Yeni geçici şifre: <code>' . e($yeni) . '</code> — kullanıcıya iletin, girişten sonra değiştirsin.');
    yonlendir('kullanicilar');
}

function profil_sayfa(?string $hata = null): void
{
    giris_gerekli();
    sayfa('profil', ['baslik' => 'Profil', 'hata' => $hata]);
}

function sifre_degistir(): void
{
    $k = giris_gerekli();
    $yeni = (string) ($_POST['yeni'] ?? '');
    if (!password_verify((string) ($_POST['mevcut'] ?? ''), $k['sifre_hash'])) {
        profil_sayfa('Mevcut şifre hatalı.');
        return;
    }
    if (mb_strlen($yeni) < 8 || $yeni !== ($_POST['yeni2'] ?? '')) {
        profil_sayfa('Yeni şifre en az 8 karakter olmalı ve iki alan eşleşmeli.');
        return;
    }
    db()->guncelle('kullanicilar', (int) $k['id'], ['sifre_hash' => password_hash($yeni, PASSWORD_DEFAULT)]);
    session_regenerate_id(true);
    bildir('Şifreniz değiştirildi.');
    yonlendir('profil');
}
