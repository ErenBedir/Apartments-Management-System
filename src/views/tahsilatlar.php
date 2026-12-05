<?php
$ust_sag = '<a class="dugme" href="' . e(url('tahsilatlar', array_filter($f) + ['csv' => '1'])) . '">' . ikon('indir', 16) . ' Excel (CSV)</a>';
?>
<?php if ($daire): ?><p class="yol"><a href="<?= url('daire', ['id' => $daire['id']]) ?>"><?= e($daire['bina_ad']) ?> · Daire <?= e($daire['no']) ?></a> ödemeleri</p><?php endif ?>
<form method="get" class="kart filtre">
  <input type="hidden" name="r" value="tahsilatlar">
  <?php if ($f['daire']): ?><input type="hidden" name="daire" value="<?= (int) $f['daire'] ?>"><?php endif ?>
  <label>Bina<select name="bina"><option value="">Tümü</option>
    <?php foreach ($binalar as $b): ?><option value="<?= $b['id'] ?>" <?= $f['bina'] == $b['id'] ? 'selected' : '' ?>><?= e($b['ad']) ?></option><?php endforeach ?></select></label>
  <label>Ay<input type="month" name="ay" value="<?= e($f['ay']) ?>"></label>
  <label>Tür<select name="tur"><option value="">Tümü</option>
    <?php foreach (ODEME_TURLERI as $k => $v): ?><option value="<?= $k ?>" <?= $f['tur'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></label>
  <button class="dugme" type="submit">Filtrele</button>
  <?php if (array_filter($f)): ?><a class="baglanti" href="<?= url('tahsilatlar') ?>">Temizle</a><?php endif ?>
  <span class="filtre-toplam"><?= count($odemeler) ?><?= count($odemeler) >= 300 ? '+ (son 300)' : '' ?> kayıt · <strong><?= tl($toplam, true) ?></strong></span>
</form>

<section class="kart">
  <?php if (!$odemeler): ?><p class="soluk">Bu filtreye uyan tahsilat yok.</p><?php else: ?>
  <div class="tablo-kap"><table class="tablo">
    <thead><tr><th>Tarih</th><th>Bina / daire</th><th>Kiracı</th><th>Tür</th><th>Dönem</th><th class="sag">Tutar</th><th>Yöntem</th><th>Kaydeden</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($odemeler as $o): ?>
      <tr>
        <td><?= tarih($o['tarih']) ?></td>
        <td><a href="<?= url('daire', ['id' => $o['daire_id']]) ?>"><?= e($o['bina_ad']) ?> · <?= e($o['daire_no']) ?></a></td>
        <td><?= e($o['kiraci_ad'] ?: '—') ?></td>
        <td><span class="etiket etiket-<?= e($o['tur']) ?>"><?= e(ODEME_TURLERI[$o['tur']] ?? $o['tur']) ?></span></td>
        <td><?= e(donem_adi($o['donem'])) ?></td>
        <td class="sag"><strong><?= tl($o['tutar'], true) ?></strong></td>
        <td><?= e(ODEME_YONTEMLERI[$o['yontem']] ?? $o['yontem']) ?></td>
        <td class="soluk"><?= e($o['kaydeden'] ?? '—') ?></td>
        <td class="sag"><a class="dugme kucuk hayalet" href="<?= url('makbuz', ['id' => $o['id']]) ?>" target="_blank" title="Makbuz"><?= ikon('yazdir', 15) ?></a></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</section>
