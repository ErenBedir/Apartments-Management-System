<?php
declare(strict_types=1);

/**
 * Kira durumu hesapları.
 *
 * Her dolu dairenin aylık kira tutarı ve ödeme günü vardır. Bir dönemin (YYYY-AA) kirası,
 * o döneme yazılmış "kira" türündeki ödemelerin toplamı kira tutarına ulaştığında ödenmiş sayılır.
 * Ödeme günü geçmiş ve tam ödenmemiş dönemler gecikmiştir. Sözleşme tarihleri dışındaki dönemler
 * hesaba girmez.
 */
final class Kira
{
    public const ODENDI = 'odendi';
    public const KISMI = 'kismi';
    public const GECIKTI = 'gecikti';
    public const BEKLIYOR = 'bekliyor';
    public const KAPSAM_DISI = 'kapsam_disi';

    public const ETIKET = [
        self::ODENDI => 'Ödendi',
        self::KISMI => 'Kısmi',
        self::GECIKTI => 'Gecikti',
        self::BEKLIYOR => 'Bekliyor',
        self::KAPSAM_DISI => 'Sözleşme dışı',
    ];

    public static function dolu_mu(array $daire): bool
    {
        return trim((string) ($daire['kiraci_ad'] ?? '')) !== '';
    }

    public static function vade(array $daire, string $donem): string
    {
        $gun = max(1, min(28, (int) $daire['odeme_gunu']));
        return sprintf('%s-%02d', $donem, $gun);
    }

    public static function kapsamda_mi(array $daire, string $donem): bool
    {
        if (!self::dolu_mu($daire) || (float) $daire['kira_tutari'] <= 0) {
            return false;
        }
        $bas = $daire['sozlesme_baslangic'] ? substr($daire['sozlesme_baslangic'], 0, 7) : null;
        $bit = $daire['sozlesme_bitis'] ? substr($daire['sozlesme_bitis'], 0, 7) : null;
        return (!$bas || $donem >= $bas) && (!$bit || $donem <= $bit);
    }

    /** @param float $odenen o döneme yazılmış kira ödemeleri toplamı */
    public static function durum(array $daire, string $donem, float $odenen, ?string $bugun = null): string
    {
        if (!self::kapsamda_mi($daire, $donem)) {
            return self::KAPSAM_DISI;
        }
        $bugun ??= bugun();
        $kira = (float) $daire['kira_tutari'];
        if ($odenen + 0.009 >= $kira) {
            return self::ODENDI;
        }
        if ($bugun > self::vade($daire, $donem)) {
            return $odenen > 0 ? self::KISMI : self::GECIKTI;
        }
        return $odenen > 0 ? self::KISMI : self::BEKLIYOR;
    }

    /** Dairenin son $ay dönemi için [donem => [durum, odenen]] */
    public static function zaman_cizelgesi(array $daire, int $ay = 12, ?string $bugun = null): array
    {
        $bugun ??= bugun();
        $donemler = self::son_donemler($ay, $bugun);
        $odemeler = [];
        foreach (db()->satirlar(
            "SELECT donem, SUM(tutar) AS toplam FROM odemeler WHERE daire_id = ? AND tur = 'kira' GROUP BY donem",
            [$daire['id']]
        ) as $r) {
            $odemeler[$r['donem']] = (float) $r['toplam'];
        }
        $sonuc = [];
        foreach ($donemler as $d) {
            $o = $odemeler[$d] ?? 0.0;
            $sonuc[$d] = ['durum' => self::durum($daire, $d, $o, $bugun), 'odenen' => $o];
        }
        return $sonuc;
    }

    /** Geçmiş dönemlerdeki toplam kira borcu (vadesi gelmiş, ödenmemiş kısım). */
    public static function borc(array $daire, ?string $bugun = null): float
    {
        $bugun ??= bugun();
        if (!self::dolu_mu($daire) || !$daire['sozlesme_baslangic']) {
            return 0.0;
        }
        $borc = 0.0;
        $odemeler = [];
        foreach (db()->satirlar(
            "SELECT donem, SUM(tutar) AS toplam FROM odemeler WHERE daire_id = ? AND tur = 'kira' GROUP BY donem",
            [$daire['id']]
        ) as $r) {
            $odemeler[$r['donem']] = (float) $r['toplam'];
        }
        $d = substr($daire['sozlesme_baslangic'], 0, 7);
        $son = substr($bugun, 0, 7);
        $guvenlik = 0;
        while ($d <= $son && $guvenlik++ < 600) {
            if (self::kapsamda_mi($daire, $d) && $bugun > self::vade($daire, $d)) {
                $borc += max(0, (float) $daire['kira_tutari'] - ($odemeler[$d] ?? 0));
            }
            $d = self::sonraki($d);
        }
        return $borc;
    }

    public static function son_donemler(int $ay, ?string $bugun = null): array
    {
        $bugun ??= bugun();
        $d = new DateTimeImmutable(substr($bugun, 0, 7) . '-01');
        $liste = [];
        for ($i = $ay - 1; $i >= 0; $i--) {
            $liste[] = $d->modify("-$i month")->format('Y-m');
        }
        return $liste;
    }

    public static function sonraki(string $donem): string
    {
        return (new DateTimeImmutable($donem . '-01'))->modify('+1 month')->format('Y-m');
    }
}
