<?php
declare(strict_types=1);

/**
 * PDO sarmalayıcı. SQLite (varsayılan, kurulum gerektirmez) ve MySQL/MariaDB destekler.
 * Bütün sorgular hazırlanmış ifadelerle çalışır.
 */
final class Db
{
    public readonly PDO $pdo;
    public readonly string $surucu;

    public function __construct(array $ayar)
    {
        $this->surucu = $ayar['surucu'] ?? 'sqlite';
        $secenek = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($this->surucu === 'mysql') {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $ayar['sunucu'] ?? 'localhost', $ayar['port'] ?? 3306, $ayar['ad']);
            $this->pdo = new PDO($dsn, $ayar['kullanici'] ?? '', $ayar['sifre'] ?? '', $secenek);
        } else {
            $dosya = $ayar['dosya'] ?? KOK . '/data/ams.sqlite';
            if (!str_starts_with($dosya, '/') && !preg_match('/^[A-Za-z]:/', $dosya)) {
                $dosya = KOK . '/' . $dosya;
            }
            @mkdir(dirname($dosya), 0775, true);
            $this->pdo = new PDO('sqlite:' . $dosya, null, null, $secenek);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
        }
    }

    public function calistir(string $sql, array $p = []): PDOStatement
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($p);
        return $s;
    }

    public function satirlar(string $sql, array $p = []): array
    {
        return $this->calistir($sql, $p)->fetchAll();
    }

    public function satir(string $sql, array $p = []): ?array
    {
        $r = $this->calistir($sql, $p)->fetch();
        return $r === false ? null : $r;
    }

    public function deger(string $sql, array $p = []): mixed
    {
        $r = $this->calistir($sql, $p)->fetchColumn();
        return $r === false ? null : $r;
    }

    public function ekle(string $tablo, array $veri): int
    {
        $kolonlar = array_keys($veri);
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $tablo, implode(', ', $kolonlar),
            implode(', ', array_fill(0, count($kolonlar), '?')));
        $this->calistir($sql, array_values($veri));
        return (int) $this->pdo->lastInsertId();
    }

    public function guncelle(string $tablo, int $id, array $veri): void
    {
        $set = implode(', ', array_map(fn ($k) => "$k = ?", array_keys($veri)));
        $this->calistir("UPDATE $tablo SET $set WHERE id = ?", [...array_values($veri), $id]);
    }

    public function tablo_var_mi(string $tablo): bool
    {
        $sql = $this->surucu === 'mysql'
            ? 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
            : "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?";
        return (int) $this->deger($sql, [$tablo]) > 0;
    }

    /** Tabloları oluşturur (yoksa). */
    public function sema_kur(): void
    {
        $mysql = $this->surucu === 'mysql';
        $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $ref = $mysql ? 'INT UNSIGNED' : 'INTEGER';
        $para = 'DECIMAL(12,2)';
        $son = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci' : '';
        $simdi = $mysql ? 'DEFAULT CURRENT_TIMESTAMP' : "DEFAULT (datetime('now','localtime'))";

        $tablolar = [
            "CREATE TABLE IF NOT EXISTS kullanicilar (
                id $id,
                kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
                ad_soyad VARCHAR(120) NOT NULL,
                sifre_hash VARCHAR(255) NOT NULL,
                rol VARCHAR(20) NOT NULL DEFAULT 'yonetici',
                son_giris DATETIME NULL,
                olusturma DATETIME $simdi
            )$son",
            "CREATE TABLE IF NOT EXISTS binalar (
                id $id,
                ad VARCHAR(120) NOT NULL,
                adres VARCHAR(255) NULL,
                notlar TEXT NULL,
                olusturma DATETIME $simdi
            )$son",
            "CREATE TABLE IF NOT EXISTS daireler (
                id $id,
                bina_id $ref NOT NULL,
                no VARCHAR(20) NOT NULL,
                kat VARCHAR(20) NULL,
                tip VARCHAR(20) NULL,
                metrekare INT NULL,
                kiraci_ad VARCHAR(120) NULL,
                kiraci_tel VARCHAR(30) NULL,
                kiraci_eposta VARCHAR(120) NULL,
                kiraci_tc VARCHAR(20) NULL,
                sozlesme_baslangic DATE NULL,
                sozlesme_bitis DATE NULL,
                kira_tutari $para NOT NULL DEFAULT 0,
                aidat_tutari $para NOT NULL DEFAULT 0,
                depozito $para NOT NULL DEFAULT 0,
                odeme_gunu INT NOT NULL DEFAULT 5,
                notlar TEXT NULL,
                olusturma DATETIME $simdi,
                FOREIGN KEY (bina_id) REFERENCES binalar(id) ON DELETE CASCADE
            )$son",
            "CREATE TABLE IF NOT EXISTS abonelikler (
                id $id,
                daire_id $ref NOT NULL,
                tur VARCHAR(20) NOT NULL,
                abone_no VARCHAR(60) NOT NULL,
                UNIQUE (daire_id, tur),
                FOREIGN KEY (daire_id) REFERENCES daireler(id) ON DELETE CASCADE
            )$son",
            "CREATE TABLE IF NOT EXISTS odemeler (
                id $id,
                daire_id $ref NOT NULL,
                tur VARCHAR(20) NOT NULL DEFAULT 'kira',
                donem CHAR(7) NULL,
                tutar $para NOT NULL,
                tarih DATE NOT NULL,
                yontem VARCHAR(20) NOT NULL DEFAULT 'havale',
                aciklama VARCHAR(255) NULL,
                kaydeden_id $ref NULL,
                olusturma DATETIME $simdi,
                FOREIGN KEY (daire_id) REFERENCES daireler(id) ON DELETE CASCADE
            )$son",
            "CREATE TABLE IF NOT EXISTS giderler (
                id $id,
                bina_id $ref NOT NULL,
                kategori VARCHAR(30) NOT NULL,
                tutar $para NOT NULL,
                tarih DATE NOT NULL,
                aciklama VARCHAR(255) NULL,
                kaydeden_id $ref NULL,
                olusturma DATETIME $simdi,
                FOREIGN KEY (bina_id) REFERENCES binalar(id) ON DELETE CASCADE
            )$son",
            "CREATE TABLE IF NOT EXISTS hareketler (
                id $id,
                kullanici_id $ref NULL,
                islem VARCHAR(255) NOT NULL,
                tarih DATETIME $simdi
            )$son",
        ];
        foreach ($tablolar as $sql) {
            $this->pdo->exec($sql);
        }
        $indeksler = [
            'CREATE INDEX idx_daire_bina ON daireler (bina_id)',
            'CREATE INDEX idx_odeme_daire_donem ON odemeler (daire_id, donem)',
            'CREATE INDEX idx_odeme_tarih ON odemeler (tarih)',
            'CREATE INDEX idx_gider_bina_tarih ON giderler (bina_id, tarih)',
        ];
        foreach ($indeksler as $sql) {
            try {
                $this->pdo->exec($mysql ? $sql : str_replace('CREATE INDEX', 'CREATE INDEX IF NOT EXISTS', $sql));
            } catch (PDOException) {
                // MySQL'de indeks zaten varsa geç
            }
        }
    }
}

function hareket_kaydet(string $islem): void
{
    db()->ekle('hareketler', ['kullanici_id' => kullanici()['id'] ?? null, 'islem' => mb_substr($islem, 0, 255)]);
}
