<?php $k = kullanici(); ?>
<form method="post" action="<?= url('profil') ?>" class="kart form dar">
  <h2>Şifre değiştir</h2>
  <p class="soluk"><?= e($k['ad_soyad']) ?> · <?= e($k['kullanici_adi']) ?></p>
  <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
  <?= csrf_alani() ?>
  <label>Mevcut şifre<input type="password" name="mevcut" autocomplete="current-password" required></label>
  <label>Yeni şifre<input type="password" name="yeni" minlength="8" autocomplete="new-password" required></label>
  <label>Yeni şifre tekrar<input type="password" name="yeni2" minlength="8" autocomplete="new-password" required></label>
  <div class="form-alt"><button class="dugme birincil" type="submit">Şifreyi değiştir</button></div>
</form>
