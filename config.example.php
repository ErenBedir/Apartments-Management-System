<?php
/**
 * Ayarlar. Bu dosyayı config.php adıyla kopyalayıp düzenleyin.
 * config.php yoksa bu varsayılanlar kullanılır (SQLite, kurulum gerektirmez).
 */
return [
    'site_adi' => 'Apartman Yönetim Sistemi',

    // Uygulama alt klasördeyse yolunu yazın, örn. '/apartman/public'. Kök dizindeyse boş bırakın.
    'taban_url' => '',

    'veritabani' => [
        // 'sqlite' (varsayılan, dosya tabanlı) ya da 'mysql' (MySQL/MariaDB)
        'surucu' => 'sqlite',
        'dosya' => 'data/ams.sqlite',

        // MySQL için:
        // 'surucu' => 'mysql',
        // 'sunucu' => 'localhost',
        // 'port' => 3306,
        // 'ad' => 'apartman',
        // 'kullanici' => 'kullanici_adi',
        // 'sifre' => 'sifre',
    ],

    'saat_dilimi' => 'Europe/Istanbul',

    // Geliştirme sırasında true yapın; canlıda false kalmalı.
    'hata_goster' => false,

    // Test/demo için sabit "bugün" tarihi (YYYY-AA-GG). Normalde null.
    'bugun' => null,
];
