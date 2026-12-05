<?php $yeni = !$bina['id']; ?>
<p class="yol"><a href="<?= url('binalar') ?>">Binalar</a> / <?= $yeni ? 'Yeni bina' : '<a href="' . url('bina', ['id' => $bina['id']]) . '">' . e($bina['ad']) . '</a> / Düzenle' ?></p>
<form method="post" action="<?= url('bina_form') ?>" class="kart form dar">
  <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
  <?= csrf_alani() ?>
  <input type="hidden" name="id" value="<?= (int) $bina['id'] ?>">
  <label>Bina adı<input name="ad" value="<?= e($bina['ad']) ?>" placeholder="Örn. Bedir Apartmanı" required autofocus></label>
  <label>Adres<input name="adres" value="<?= e($bina['adres'] ?? '') ?>" placeholder="Mahalle, sokak, no, ilçe/il"></label>
  <label>Notlar<textarea name="notlar" rows="3"><?= e($bina['notlar'] ?? '') ?></textarea></label>
  <?php if ($yeni): ?>
    <fieldset><legend>Daireleri birlikte oluştur (isteğe bağlı)</legend>
      <div class="satir">
        <label>Daire adedi<input type="number" name="daire_adedi" min="0" max="200" value="0"></label>
        <label>Kat başına daire<input type="number" name="kat_basina" min="1" max="20" value="2"></label>
      </div>
      <small class="soluk">Daireler 1'den başlayarak numaralanır, katlar zemin kat (0) ile başlar. Sonra tek tek düzenleyebilirsiniz.</small>
    </fieldset>
  <?php endif ?>
  <div class="form-alt"><button class="dugme birincil" type="submit">Kaydet</button></div>
</form>

<?php if (!$yeni): ?>
<form method="post" action="<?= url('bina_sil') ?>" class="kart form dar tehlike">
  <h2>Binayı sil</h2>
  <p>Binaya bağlı bütün daireler, ödemeler ve giderler kalıcı olarak silinir. Onaylamak için bina adını yazın: <strong><?= e($bina['ad']) ?></strong></p>
  <?= csrf_alani() ?>
  <input type="hidden" name="id" value="<?= (int) $bina['id'] ?>">
  <div class="satir"><input name="onay" placeholder="<?= e($bina['ad']) ?>" required><button class="dugme tehlikeli" type="submit"><?= ikon('sil', 16) ?> Kalıcı olarak sil</button></div>
</form>
<?php endif ?>
