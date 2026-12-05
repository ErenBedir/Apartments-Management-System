<?php
$yeni = !$daire['id'];
$v = fn ($k) => e($daire[$k] ?? '');
$para = fn ($k) => isset($daire[$k]) && $daire[$k] !== '' && (float) $daire[$k] ? e(number_format((float) $daire[$k], 2, ',', '')) : '';
?>
<p class="yol"><a href="<?= url('binalar') ?>">Binalar</a> / <a href="<?= url('bina', ['id' => $daire['bina_id']]) ?>"><?= e($daire['bina_ad']) ?></a> /
  <?= $yeni ? 'Yeni daire' : '<a href="' . url('daire', ['id' => $daire['id']]) . '">Daire ' . e($daire['no']) . '</a> / Düzenle' ?></p>

<form method="post" action="<?= url('daire_form') ?>" class="form">
  <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
  <?= csrf_alani() ?>
  <input type="hidden" name="id" value="<?= (int) $daire['id'] ?>">
  <input type="hidden" name="bina_id" value="<?= (int) $daire['bina_id'] ?>">
  <div class="izgara-2">
    <section class="kart">
      <h2>Daire</h2>
      <div class="satir">
        <label>Daire no<input name="no" value="<?= $v('no') ?>" required></label>
        <label>Kat<input name="kat" value="<?= $v('kat') ?>" placeholder="0 = zemin"></label>
      </div>
      <div class="satir">
        <label>Tip<input name="tip" value="<?= $v('tip') ?>" placeholder="2+1" list="tipler"></label>
        <label>Brüt m²<input type="number" name="metrekare" value="<?= $v('metrekare') ?>" min="0"></label>
      </div>
      <datalist id="tipler"><option>1+0</option><option>1+1</option><option>2+1</option><option>3+1</option><option>4+1</option><option>Dükkân</option></datalist>
      <label>Notlar<textarea name="notlar" rows="4"><?= $v('notlar') ?></textarea></label>
    </section>
    <section class="kart">
      <h2>Kiracı ve sözleşme</h2>
      <p class="soluk kucuk">Kiracı adını boş bırakırsanız daire boş görünür.</p>
      <label>Ad soyad<input name="kiraci_ad" value="<?= $v('kiraci_ad') ?>"></label>
      <div class="satir">
        <label>Telefon<input type="tel" name="kiraci_tel" value="<?= $v('kiraci_tel') ?>" placeholder="05xx xxx xx xx"></label>
        <label>E-posta<input type="email" name="kiraci_eposta" value="<?= $v('kiraci_eposta') ?>"></label>
      </div>
      <label>T.C. kimlik no <small>(makbuzda görünür, isteğe bağlı)</small><input name="kiraci_tc" value="<?= $v('kiraci_tc') ?>" inputmode="numeric" maxlength="11"></label>
      <div class="satir">
        <label>Sözleşme başlangıcı<input type="date" name="sozlesme_baslangic" value="<?= $v('sozlesme_baslangic') ?>"></label>
        <label>Sözleşme bitişi<input type="date" name="sozlesme_bitis" value="<?= $v('sozlesme_bitis') ?>"></label>
      </div>
      <div class="satir uc">
        <label>Aylık kira (₺)<input name="kira_tutari" inputmode="decimal" value="<?= $para('kira_tutari') ?>"></label>
        <label>Aidat (₺)<input name="aidat_tutari" inputmode="decimal" value="<?= $para('aidat_tutari') ?>"></label>
        <label>Depozito (₺)<input name="depozito" inputmode="decimal" value="<?= $para('depozito') ?>"></label>
      </div>
      <label>Kira ödeme günü (ayın kaçı)<input type="number" name="odeme_gunu" min="1" max="28" value="<?= $v('odeme_gunu') ?: 5 ?>"></label>
    </section>
  </div>
  <div class="form-alt"><a class="dugme hayalet" href="<?= $yeni ? url('bina', ['id' => $daire['bina_id']]) : url('daire', ['id' => $daire['id']]) ?>">Vazgeç</a>
    <button class="dugme birincil" type="submit">Kaydet</button></div>
</form>

<?php if (!$yeni && superadmin_mi()): ?>
<form method="post" action="<?= url('daire_sil') ?>" class="kart form dar tehlike" data-onay="Daire ve bütün ödeme geçmişi kalıcı olarak silinsin mi?">
  <h2>Daireyi sil</h2>
  <p>Daire ve ödeme geçmişi kalıcı olarak silinir. Kiracı değişikliği için silmek yerine "Kiracı çıkışı yap" kullanın.</p>
  <?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $daire['id'] ?>">
  <button class="dugme tehlikeli" type="submit"><?= ikon('sil', 16) ?> Daireyi sil</button>
</form>
<?php endif ?>
