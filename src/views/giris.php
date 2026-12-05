<?php
ob_start(); ?>
<form method="post" action="<?= url('giris') ?>" class="kart giris-form">
  <h1>Giriş yap</h1>
  <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
  <?= csrf_alani() ?>
  <label>Kullanıcı adı<input name="kullanici_adi" value="<?= e($kadi) ?>" autocomplete="username" autofocus required></label>
  <label>Şifre<input type="password" name="sifre" autocomplete="current-password" required></label>
  <button class="dugme birincil tam" type="submit">Giriş yap</button>
</form>
<?php $govde = ob_get_clean(); $baslik = 'Giriş'; require __DIR__ . '/_yalin.php';
