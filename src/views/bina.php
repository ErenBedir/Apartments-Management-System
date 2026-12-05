<?php
$ust_sag = '';
if (superadmin_mi()) {
    $ust_sag = '<a class="dugme" href="' . url('bina_form', ['id' => $bina['id']]) . '">' . ikon('kalem', 16) . ' Düzenle</a>'
        . ' <a class="dugme birincil" href="' . url('daire_form', ['bina_id' => $bina['id']]) . '">' . ikon('arti', 16) . ' Daire ekle</a>';
}
$sayac = array_count_values(array_column($daireler, 'durum'));
$aylik = array_sum(array_map(fn ($d) => $d['durum'] !== 'bos' ? (float) $d['kira_tutari'] : 0, $daireler));
?>
<p class="yol"><a href="<?= url('binalar') ?>">Binalar</a> / <?= e($bina['ad']) ?><?php if ($bina['adres']): ?> · <span class="soluk"><?= e($bina['adres']) ?></span><?php endif ?></p>

<section class="olcutler">
  <div class="olcut"><span class="olcut-ad">Daire</span><strong><?= count($daireler) ?></strong><small><?= $sayac['bos'] ?? 0 ?> boş</small></div>
  <div class="olcut"><span class="olcut-ad">Aylık kira geliri</span><strong><?= tl($aylik) ?></strong><small>dolu daireler</small></div>
  <div class="olcut <?= ($sayac['gecikti'] ?? 0) ? 'olcut-uyari' : '' ?>"><span class="olcut-ad"><?= e(donem_adi($donem)) ?> kirası</span>
    <strong><?= $sayac['odendi'] ?? 0 ?> / <?= count($daireler) - ($sayac['bos'] ?? 0) ?> ödendi</strong><small><?= $sayac['gecikti'] ?? 0 ?> gecikti · <?= $sayac['kismi'] ?? 0 ?> kısmi · <?= $sayac['bekliyor'] ?? 0 ?> bekliyor</small></div>
  <div class="olcut"><span class="olcut-ad">Bu ay gider</span><strong><?= tl($gider_bu_ay) ?></strong><small><a href="<?= url('giderler', ['bina' => $bina['id']]) ?>">giderler →</a></small></div>
</section>

<section class="kart">
  <div class="kart-baslik"><h2>Daireler</h2>
    <span class="lejant"><?= durum_rozeti('odendi') ?> <?= durum_rozeti('bekliyor') ?> <?= durum_rozeti('kismi') ?> <?= durum_rozeti('gecikti') ?> <?= durum_rozeti('bos') ?></span></div>
  <?php if (!$daireler): ?>
    <p class="soluk">Bu binada daire yok.</p>
  <?php else: ?>
  <div class="daire-izgara">
    <?php foreach ($daireler as $d): ?>
      <a class="daire-kart durum-<?= e($d['durum']) ?>" href="<?= url('daire', ['id' => $d['id']]) ?>">
        <div class="daire-ust"><strong>Daire <?= e($d['no']) ?></strong><?= durum_rozeti($d['durum']) ?></div>
        <small class="soluk"><?= $d['kat'] !== null && $d['kat'] !== '' ? e($d['kat']) . '. kat' : '' ?><?= $d['tip'] ? ' · ' . e($d['tip']) : '' ?><?= $d['metrekare'] ? ' · ' . (int) $d['metrekare'] . ' m²' : '' ?></small>
        <?php if ($d['durum'] === 'bos'): ?>
          <span class="daire-kiraci soluk">Kiracı yok</span>
        <?php else: ?>
          <span class="daire-kiraci"><?= e($d['kiraci_ad']) ?></span>
          <span class="daire-alt"><span><?= tl($d['kira_tutari']) ?>/ay</span><?php if ($d['borc'] > 0): ?><span class="kirmizi">borç <?= tl($d['borc']) ?></span><?php endif ?></span>
        <?php endif ?>
      </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<section class="kart">
  <div class="kart-baslik"><h2>Son 6 ay</h2><span class="lejant"><i class="l-gelir"></i>Tahsilat <i class="l-gider"></i>Gider</span></div>
  <?= cubuk_grafik($grafik) ?>
</section>
