<?php
declare(strict_types=1);

/**
 * Demo verisi yükler: 3 bina, 22 daire, kiracılar, 14 aylık tahsilat ve gider geçmişi.
 * Kullanım:  php bin/demo.php            (mevcut veritabanı BOŞSA)
 *            php bin/demo.php --sifirla  (bütün veriyi silip yeniden yükler)
 * Giriş:     admin / demo1234 (süper yönetici), yonetici / demo1234
 */
if (PHP_SAPI !== 'cli') {
    exit("Yalnızca komut satırından çalışır.\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

$db = db();
$db->sema_kur();
$sifirla = in_array('--sifirla', $argv, true);
if ((int) $db->deger('SELECT COUNT(*) FROM kullanicilar') > 0 && !$sifirla) {
    exit("Veritabanında kayıt var. Hepsini silip demo yüklemek için: php bin/demo.php --sifirla\n");
}
foreach (['hareketler', 'odemeler', 'giderler', 'abonelikler', 'daireler', 'binalar', 'kullanicilar'] as $t) {
    $db->calistir("DELETE FROM $t");
}
if ($db->surucu === 'sqlite') {
    $db->calistir('DELETE FROM sqlite_sequence');
}
mt_srand(20261205);

$admin = $db->ekle('kullanicilar', ['kullanici_adi' => 'admin', 'ad_soyad' => 'Eren Bedir', 'rol' => 'superadmin',
    'sifre_hash' => password_hash('demo1234', PASSWORD_DEFAULT), 'son_giris' => date('Y-m-d H:i:s')]);
$yon = $db->ekle('kullanicilar', ['kullanici_adi' => 'yonetici', 'ad_soyad' => 'Ayşe Kaya', 'rol' => 'yonetici',
    'sifre_hash' => password_hash('demo1234', PASSWORD_DEFAULT)]);

$binalar = [
    ['Bedir Apartmanı', 'Atakum Mah. Lale Sk. No: 12, Atakum / Samsun', 8, 2, 14500],
    ['Güneş Sitesi B Blok', 'Kurupelit Mah. Deniz Cd. No: 48, Atakum / Samsun', 10, 2, 17500],
    ['Çarşı İşhanı', 'Kale Mah. Bankalar Cd. No: 5, İlkadım / Samsun', 4, 1, 22000],
];
$adlar = ['Mehmet Yılmaz', 'Zeynep Demir', 'Ahmet Şahin', 'Elif Çelik', 'Mustafa Arslan', 'Fatma Aydın', 'Can Öztürk',
    'Selin Koç', 'Burak Kurt', 'Esra Polat', 'Emre Doğan', 'Merve Aslan', 'Oğuz Kılıç', 'Deniz Erdem', 'Hakan Yıldız',
    'Büşra Özdemir', 'Serkan Aktaş', 'Gizem Yalçın', 'Kemal Uçar', 'Ece Tekin'];
$tipler = ['2+1', '3+1', '2+1', '1+1', '3+1'];
$bugun = new DateTimeImmutable(bugun());
$ad_i = 0;

foreach ($binalar as $bi => [$ad, $adres, $adet, $katBasi, $kiraTaban]) {
    $bina = $db->ekle('binalar', ['ad' => $ad, 'adres' => $adres]);
    for ($i = 1; $i <= $adet; $i++) {
        $isyeri = $bi === 2;
        $bos = ($bi === 0 && $i === 6) || ($bi === 1 && in_array($i, [3, 9], true));
        $kira = $kiraTaban + mt_rand(-4, 6) * 500;
        $basAy = mt_rand(9, 30);
        $bas = $bugun->modify("first day of -$basAy month")->modify('+' . mt_rand(0, 20) . ' day');
        $bit = $bas->modify('+1 year -1 day');
        while ($bit < $bugun->modify('-20 day')) {
            $bit = $bit->modify('+1 year');
        }
        $d = [
            'bina_id' => $bina, 'no' => (string) $i, 'kat' => (string) intdiv($i - 1, $katBasi),
            'tip' => $isyeri ? 'Dükkân' : $tipler[($i + $bi) % 5], 'metrekare' => $isyeri ? mt_rand(45, 120) : mt_rand(75, 150),
            'kira_tutari' => $kira, 'aidat_tutari' => $isyeri ? 0 : 750, 'depozito' => $kira * 2, 'odeme_gunu' => [1, 5, 5, 10, 15][($i + $bi) % 5],
        ];
        if (!$bos) {
            $kisi = $adlar[$ad_i++ % count($adlar)];
            $d += ['kiraci_ad' => $kisi, 'kiraci_tel' => sprintf('05%02d %03d %02d %02d', mt_rand(30, 55), mt_rand(100, 999), mt_rand(10, 99), mt_rand(10, 99)),
                'kiraci_eposta' => strtolower(str_replace(['ş', 'ı', 'ğ', 'ü', 'ö', 'ç', 'Ş', 'İ', 'Ç', 'Ö', 'Ü', ' '], ['s', 'i', 'g', 'u', 'o', 'c', 's', 'i', 'c', 'o', 'u', '.'], $kisi)) . '@ornek.com',
                'sozlesme_baslangic' => $bas->format('Y-m-d'), 'sozlesme_bitis' => $bit->format('Y-m-d')];
        }
        $daire = $db->ekle('daireler', $d);
        $db->ekle('abonelikler', ['daire_id' => $daire, 'tur' => 'elektrik', 'abone_no' => (string) mt_rand(40000000, 49999999)]);
        $db->ekle('abonelikler', ['daire_id' => $daire, 'tur' => 'su', 'abone_no' => (string) mt_rand(100000, 999999)]);
        if (!$isyeri) {
            $db->ekle('abonelikler', ['daire_id' => $daire, 'tur' => 'dogalgaz', 'abone_no' => (string) mt_rand(1000000000, 1999999999)]);
        }
        if ($bos) {
            continue;
        }
        // depozito
        $db->ekle('odemeler', ['daire_id' => $daire, 'tur' => 'depozito', 'tutar' => $d['depozito'], 'tarih' => $bas->format('Y-m-d'),
            'yontem' => 'havale', 'kaydeden_id' => $admin, 'aciklama' => 'Sözleşme başında']);
        // aylık kira: çoğu zamanında, bazıları geç, birkaç kiracı son aylarda ödemiyor
        $sorunlu = in_array($ad_i, [3, 8, 15], true);
        $kismi = $ad_i === 11;
        $donem = $bas->format('Y-m');
        while ($donem <= $bugun->format('Y-m')) {
            $vade = new DateTimeImmutable(Kira::vade($d, $donem));
            $sonAy = $donem === $bugun->format('Y-m');
            $kalan = (int) $bugun->diff(new DateTimeImmutable($donem . '-01'))->format('%m') + 12 * (int) $bugun->diff(new DateTimeImmutable($donem . '-01'))->format('%y');
            if ($sorunlu && $kalan <= ($ad_i === 8 ? 2 : 1)) { $donem = Kira::sonraki($donem); continue; }
            $odemeTarihi = $vade->modify(mt_rand(0, 9) < 8 ? '-' . mt_rand(0, 3) . ' day' : '+' . mt_rand(2, 12) . ' day');
            if ($odemeTarihi > $bugun) {
                if ($sonAy && mt_rand(0, 2) === 0) { $odemeTarihi = $bugun->modify('-1 day'); } else { $donem = Kira::sonraki($donem); continue; }
            }
            $tutar = ($kismi && $sonAy) ? round($kira * 0.5) : $kira;
            $db->ekle('odemeler', ['daire_id' => $daire, 'tur' => 'kira', 'donem' => $donem, 'tutar' => $tutar,
                'tarih' => $odemeTarihi->format('Y-m-d'), 'yontem' => mt_rand(0, 5) ? 'havale' : 'nakit', 'kaydeden_id' => mt_rand(0, 1) ? $admin : $yon]);
            if ($d['aidat_tutari'] > 0) {
                $db->ekle('odemeler', ['daire_id' => $daire, 'tur' => 'aidat', 'donem' => $donem, 'tutar' => $d['aidat_tutari'],
                    'tarih' => $odemeTarihi->format('Y-m-d'), 'yontem' => 'havale', 'kaydeden_id' => $yon]);
            }
            $donem = Kira::sonraki($donem);
        }
    }
    // giderler: son 14 ay
    for ($m = 13; $m >= 0; $m--) {
        $ay = $bugun->modify("first day of -$m month");
        $kalemler = [['temizlik', 2500, 'Ortak alan temizliği'], ['elektrik', mt_rand(900, 1800), 'Merdiven ve otopark aydınlatma']];
        if ($bi !== 2) { $kalemler[] = ['asansor', 1800, 'Asansör aylık bakım']; }
        if (mt_rand(0, 3) === 0) { $kalemler[] = ['bakim', mt_rand(2500, 12000), ['Çatı aktarma', 'Su tesisatı tamiri', 'Kapı otomatiği', 'Boya badana'][mt_rand(0, 3)]]; }
        if ($ay->format('m') === '01') { $kalemler[] = ['sigorta', 6500, 'DASK ve bina sigortası']; }
        foreach ($kalemler as [$kat, $tutar, $acik]) {
            $t = $ay->modify('+' . mt_rand(2, 25) . ' day');
            if ($t > $bugun) { continue; }
            $db->ekle('giderler', ['bina_id' => $bina, 'kategori' => $kat, 'tutar' => $tutar * (1 + $bi * 0.2),
                'tarih' => $t->format('Y-m-d'), 'aciklama' => $acik, 'kaydeden_id' => $yon]);
        }
    }
}
$db->ekle('hareketler', ['kullanici_id' => $admin, 'islem' => 'Demo verisi yüklendi']);
echo "Demo verisi yüklendi.\nGiriş: admin / demo1234 (süper yönetici) · yonetici / demo1234\n";
