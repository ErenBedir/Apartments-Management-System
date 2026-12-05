<?php
$dolu = Kira::dolu_mu($daire);
$ust_sag = '<a class="dugme" href="' . url('daire_form', ['id' => $daire['id']]) . '">' . ikon('kalem', 16) . ' Düzenle</a>';
$donemSecenek = array_reverse(Kira::son_donemler(14, (new DateTimeImmutable(bugun()))->modify('+2 month')->format('Y-m-d')));
?>
<p class="yol"><a href="<?= url('binalar') ?>">Binalar</a> / <a href="<?= url('bina', ['id' => $daire['bina_id']]) ?>"><?= e($daire['bina_ad']) ?></a> / Daire <?= e($daire['no']) ?></p>

<div class="izgara-daire">
  <section class="kart">
    <div class="kart-baslik"><h2>Kiracı</h2><?= $dolu ? ($borc > 0 ? '<span class="rozet rozet-gecikti">Borç ' . tl($borc) . '</span>' : '<span class="rozet rozet-odendi">Borcu yok</span>') : durum_rozeti('bos') ?></div>
    <?php if ($dolu): ?>
      <div class="kiraci">
        <span class="avatar buyuk"><?= e(mb_strtoupper(mb_substr($daire['kiraci_ad'], 0, 1))) ?></span>
        <div>
          <strong><?= e($daire['kiraci_ad']) ?></strong>
          <?php if ($daire['kiraci_tel']): ?><a href="tel:<?= e($daire['kiraci_tel']) ?>"><?= ikon('tel', 14) ?> <?= e($daire['kiraci_tel']) ?></a><?php endif ?>
          <?php if ($daire['kiraci_eposta']): ?><a href="mailto:<?= e($daire['kiraci_eposta']) ?>"><?= e($daire['kiraci_eposta']) ?></a><?php endif ?>
        </div>
      </div>
      <dl class="bilgi">
        <div><dt>Sözleşme</dt><dd><?= tarih($daire['sozlesme_baslangic']) ?> – <?= tarih($daire['sozlesme_bitis']) ?></dd></div>
        <div><dt>Aylık kira</dt><dd><strong><?= tl($daire['kira_tutari']) ?></strong> · her ayın <?= (int) $daire['odeme_gunu'] ?>'i</dd></div>
        <div><dt>Aidat</dt><dd><?= (float) $daire['aidat_tutari'] ? tl($daire['aidat_tutari']) : '—' ?></dd></div>
        <div><dt>Depozito</dt><dd><?= (float) $daire['depozito'] ? tl($daire['depozito']) : '—' ?></dd></div>
      </dl>
    <?php else: ?>
      <p class="soluk">Bu daire boş. Yeni kiracıyı <a href="<?= url('daire_form', ['id' => $daire['id']]) ?>">düzenle</a> sayfasından ekleyin.</p>
    <?php endif ?>
    <dl class="bilgi">
      <div><dt>Konum</dt><dd><?= $daire['kat'] !== null && $daire['kat'] !== '' ? e($daire['kat']) . '. kat' : '—' ?><?= $daire['tip'] ? ' · ' . e($daire['tip']) : '' ?><?= $daire['metrekare'] ? ' · ' . (int) $daire['metrekare'] . ' m²' : '' ?></dd></div>
      <?php if ($daire['notlar']): ?><div><dt>Not</dt><dd><?= nl2br(e($daire['notlar'])) ?></dd></div><?php endif ?>
    </dl>
  </section>

  <section class="kart" id="odeme">
    <div class="kart-baslik"><h2>Tahsilat ekle</h2></div>
    <form method="post" action="<?= url('odeme_ekle') ?>" class="form">
      <?= csrf_alani() ?>
      <input type="hidden" name="id" value="<?= (int) $daire['id'] ?>">
      <div class="satir">
        <label>Tür<select name="tur" data-tur>
          <?php foreach (ODEME_TURLERI as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach ?>
        </select></label>
        <label>Dönem<select name="donem" data-donem>
          <option value="">—</option>
          <?php foreach ($donemSecenek as $dn): ?><option value="<?= $dn ?>" <?= $dn === $oneri_donem ? 'selected' : '' ?>><?= donem_adi($dn) ?></option><?php endforeach ?>
        </select></label>
      </div>
      <div class="satir">
        <label>Tutar (₺)<input name="tutar" inputmode="decimal" value="<?= $oneri_tutar > 0 ? number_format($oneri_tutar, 2, ',', '') : '' ?>" required
          data-kira="<?= number_format((float) $daire['kira_tutari'], 2, ',', '') ?>" data-aidat="<?= number_format((float) $daire['aidat_tutari'], 2, ',', '') ?>" data-depozito="<?= number_format((float) $daire['depozito'], 2, ',', '') ?>"></label>
        <label>Tarih<input type="date" name="tarih" value="<?= e(bugun()) ?>" required></label>
      </div>
      <div class="satir">
        <label>Yöntem<select name="yontem"><?php foreach (ODEME_YONTEMLERI as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach ?></select></label>
        <label>Açıklama<input name="aciklama" placeholder="İsteğe bağlı"></label>
      </div>
      <button class="dugme birincil tam" type="submit"><?= ikon('para', 16) ?> Tahsilatı kaydet</button>
    </form>
  </section>
</div>

<section class="kart">
  <div class="kart-baslik"><h2>Son 12 ay kira durumu</h2><span class="soluk kucuk">Bir ayın kirası, o döneme yazılan kira ödemeleri kira tutarına ulaşınca ödenmiş sayılır.</span></div>
  <div class="cizelge">
    <?php foreach ($cizelge as $dn => $c): ?>
      <div class="ay durum-<?= e($c['durum']) ?>" title="<?= e(donem_adi($dn)) ?>: <?= e(Kira::ETIKET[$c['durum']]) ?><?= $c['odenen'] ? ' · ' . tl($c['odenen']) : '' ?>">
        <span><?= e(donem_adi($dn, true)) ?></span>
        <strong><?= $c['durum'] === Kira::KAPSAM_DISI ? '—' : e(Kira::ETIKET[$c['durum']]) ?></strong>
        <?php if ($c['durum'] === Kira::KISMI): ?><small><?= tl($c['odenen']) ?></small><?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
</section>

<div class="izgara-daire">
  <section class="kart">
    <div class="kart-baslik"><h2>Ödeme geçmişi</h2><span class="soluk kucuk">Toplam <?= tl($toplam_tahsilat) ?> (depozito hariç)</span></div>
    <?php if (!$odemeler): ?><p class="soluk">Henüz ödeme yok.</p><?php else: ?>
    <div class="tablo-kap"><table class="tablo">
      <thead><tr><th>Tarih</th><th>Tür</th><th>Dönem</th><th class="sag">Tutar</th><th>Yöntem</th><th></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($odemeler, 0, 12) as $o): ?>
        <tr>
          <td><?= tarih($o['tarih']) ?></td>
          <td class="sar"><?= e(ODEME_TURLERI[$o['tur']] ?? $o['tur']) ?><?php if ($o['aciklama']): ?><br><small class="soluk"><?= e($o['aciklama']) ?></small><?php endif ?></td>
          <td><?= e(donem_adi($o['donem'])) ?></td>
          <td class="sag"><strong><?= tl($o['tutar'], true) ?></strong></td>
          <td><?= e(ODEME_YONTEMLERI[$o['yontem']] ?? $o['yontem']) ?></td>
          <td class="sag islemler">
            <a class="dugme kucuk hayalet" href="<?= url('makbuz', ['id' => $o['id']]) ?>" target="_blank" title="Makbuz"><?= ikon('yazdir', 15) ?></a>
            <?php if (superadmin_mi()): ?>
            <form method="post" action="<?= url('odeme_sil') ?>" data-onay="Bu ödeme kaydı silinsin mi?"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
              <button class="dugme kucuk hayalet" title="Sil"><?= ikon('sil', 15) ?></button></form>
            <?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php if (count($odemeler) > 12): ?><p class="kucuk"><a class="baglanti" href="<?= url('tahsilatlar', ['daire' => $daire['id']]) ?>">Bütün ödemeler (<?= count($odemeler) ?>) →</a></p><?php endif ?>
    <?php endif ?>
  </section>

  <section class="kart">
    <div class="kart-baslik"><h2>Abonelikler</h2></div>
    <form method="post" action="<?= url('abonelik_kaydet') ?>" class="form">
      <?= csrf_alani() ?>
      <input type="hidden" name="id" value="<?= (int) $daire['id'] ?>">
      <?php foreach (ABONELIK_TURLERI as $k => $v): ?>
        <label><?= $v ?> abone no<input name="abone_<?= $k ?>" value="<?= e($abonelik[$k] ?? '') ?>" inputmode="numeric"></label>
      <?php endforeach ?>
      <button class="dugme tam" type="submit">Abonelikleri kaydet</button>
    </form>
    <?php if ($dolu): ?>
    <form method="post" action="<?= url('kiraci_cikar') ?>" class="form kiraci-cikis" data-onay="Kiracı çıkışı yapılsın mı? Kiracı bilgileri hareket kaydına yazılır, ödeme geçmişi korunur.">
      <?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $daire['id'] ?>">
      <label>Kiracı çıkış tarihi<input type="date" name="bitis" value="<?= e(bugun()) ?>"></label>
      <button class="dugme tam" type="submit">Kiracı çıkışı yap</button>
    </form>
    <?php endif ?>
  </section>
</div>
