<?php
$topGelir = array_sum(array_column($ay_toplam, 'gelir'));
$topGider = array_sum(array_column($ay_toplam, 'gider'));
$seri = [];
foreach ($ay_toplam as $m => $v) {
    $seri[] = ['donem' => sprintf('%d-%02d', $yil, $m), 'gelir' => $v['gelir'], 'gider' => $v['gider']];
}
ob_start(); ?>
<form method="get" class="satir-ic"><input type="hidden" name="r" value="rapor">
  <select name="yil" onchange="this.form.submit()"><?php foreach ($yillar as $y): ?><option <?= (int) $y === $yil ? 'selected' : '' ?>><?= e($y) ?></option><?php endforeach ?></select>
  <button class="dugme" type="button" onclick="window.print()"><?= ikon('yazdir', 16) ?> Yazdır</button></form>
<?php $ust_sag = ob_get_clean(); ?>

<section class="olcutler">
  <div class="olcut"><span class="olcut-ad"><?= $yil ?> tahsilat</span><strong class="yesil"><?= tl($topGelir) ?></strong><small>depozito hariç</small></div>
  <div class="olcut"><span class="olcut-ad"><?= $yil ?> gider</span><strong class="kirmizi"><?= tl($topGider) ?></strong><small>bina giderleri</small></div>
  <div class="olcut"><span class="olcut-ad">Net</span><strong><?= tl($topGelir - $topGider) ?></strong><small><?= $topGelir > 0 ? '%' . round(100 * ($topGelir - $topGider) / $topGelir) . ' marj' : '' ?></small></div>
</section>

<section class="kart">
  <div class="kart-baslik"><h2>Aylara göre</h2><span class="lejant"><i class="l-gelir"></i>Tahsilat <i class="l-gider"></i>Gider</span></div>
  <?= cubuk_grafik($seri, 240) ?>
</section>

<section class="kart">
  <div class="kart-baslik"><h2>Bina bazında</h2></div>
  <div class="tablo-kap"><table class="tablo rapor-tablo">
    <thead><tr><th>Bina</th><?php foreach (AYLAR_KISA as $a): ?><th class="sag"><?= $a ?></th><?php endforeach ?><th class="sag">Tahsilat</th><th class="sag">Gider</th><th class="sag">Net</th></tr></thead>
    <tbody>
    <?php foreach ($satirlar as $s): ?>
      <tr>
        <td><a href="<?= url('bina', ['id' => $s['id']]) ?>"><strong><?= e($s['ad']) ?></strong></a></td>
        <?php foreach ($s['aylar'] as $v): $n = $v['gelir'] - $v['gider']; ?>
          <td class="sag <?= $n < 0 ? 'kirmizi' : '' ?>"><?= $v['gelir'] || $v['gider'] ? number_format($n / 1000, 1, ',', '.') : '<span class="soluk">·</span>' ?></td>
        <?php endforeach ?>
        <td class="sag yesil"><?= tl($s['gelir']) ?></td>
        <td class="sag kirmizi"><?= tl($s['gider']) ?></td>
        <td class="sag"><strong><?= tl($s['gelir'] - $s['gider']) ?></strong></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <p class="soluk kucuk">Ay sütunları net tutarı bin ₺ cinsinden gösterir. Tahsilatlar ödeme tarihine göre sayılır.</p>
</section>
