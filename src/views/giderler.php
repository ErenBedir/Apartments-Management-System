<div class="izgara-gider">
  <section class="kart">
    <div class="kart-baslik"><h2>Gider ekle</h2></div>
    <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
    <?php if (!$binalar): ?><p class="soluk">Önce bir bina eklenmeli.</p><?php else: ?>
    <form method="post" action="<?= url('giderler') ?>" class="form">
      <?= csrf_alani() ?>
      <label>Bina<select name="bina_id" required><?php foreach ($binalar as $b): ?><option value="<?= $b['id'] ?>" <?= $f['bina'] == $b['id'] ? 'selected' : '' ?>><?= e($b['ad']) ?></option><?php endforeach ?></select></label>
      <div class="satir">
        <label>Kategori<select name="kategori"><?php foreach (GIDER_KATEGORILERI as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach ?></select></label>
        <label>Tutar (₺)<input name="tutar" inputmode="decimal" required></label>
      </div>
      <label>Tarih<input type="date" name="tarih" value="<?= e(bugun()) ?>" required></label>
      <label>Açıklama<input name="aciklama" placeholder="Örn. Asansör yıllık bakım"></label>
      <button class="dugme birincil tam" type="submit"><?= ikon('arti', 16) ?> Gideri kaydet</button>
    </form>
    <?php endif ?>
    <?php if ($kategori): ?>
      <h3 class="ara-baslik">Kategoriye göre</h3>
      <?php $enb = max($kategori); foreach ($kategori as $k => $t): ?>
        <div class="yatay-cubuk"><span><?= e(GIDER_KATEGORILERI[$k] ?? $k) ?></span><div><i style="width: <?= round(100 * $t / $enb) ?>%"></i></div><strong><?= tl($t) ?></strong></div>
      <?php endforeach ?>
    <?php endif ?>
  </section>

  <section class="kart">
    <form method="get" class="filtre ic">
      <input type="hidden" name="r" value="giderler">
      <label>Bina<select name="bina"><option value="">Tümü</option>
        <?php foreach ($binalar as $b): ?><option value="<?= $b['id'] ?>" <?= $f['bina'] == $b['id'] ? 'selected' : '' ?>><?= e($b['ad']) ?></option><?php endforeach ?></select></label>
      <label>Ay<input type="month" name="ay" value="<?= e($f['ay']) ?>"></label>
      <button class="dugme" type="submit">Filtrele</button>
      <span class="filtre-toplam"><?= count($giderler) ?> kayıt · <strong><?= tl($toplam, true) ?></strong></span>
    </form>
    <?php if (!$giderler): ?><p class="soluk">Gider kaydı yok.</p><?php else: ?>
    <div class="tablo-kap"><table class="tablo">
      <thead><tr><th>Tarih</th><th>Bina</th><th>Kategori</th><th>Açıklama</th><th class="sag">Tutar</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($giderler as $g): ?>
        <tr>
          <td><?= tarih($g['tarih']) ?></td>
          <td><?= e($g['bina_ad']) ?></td>
          <td><span class="etiket"><?= e(GIDER_KATEGORILERI[$g['kategori']] ?? $g['kategori']) ?></span></td>
          <td class="soluk"><?= e($g['aciklama'] ?? '') ?></td>
          <td class="sag"><strong><?= tl($g['tutar'], true) ?></strong></td>
          <td class="sag"><?php if (superadmin_mi()): ?>
            <form method="post" action="<?= url('gider_sil') ?>" data-onay="Gider kaydı silinsin mi?"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"><button class="dugme kucuk hayalet" title="Sil"><?= ikon('sil', 15) ?></button></form>
          <?php endif ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php endif ?>
  </section>
</div>
