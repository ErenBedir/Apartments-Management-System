<?php
ob_start(); ?>
<form method="post" action="<?= url('kurulum') ?>" class="kart giris-form">
  <h1>Kurulum</h1>
  <p class="soluk">Veritabanı hazır. Sistemi yönetecek süper yönetici hesabını oluşturun.</p>
  <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
  <?= csrf_alani() ?>
  <label>Ad soyad<input name="ad_soyad" value="<?= e(girdi('ad_soyad')) ?>" required></label>
  <label>Kullanıcı adı<input name="kullanici_adi" value="<?= e(girdi('kullanici_adi')) ?>" pattern="[a-z0-9._-]{3,30}" required></label>
  <label>Şifre <small>(en az 8 karakter)</small><input type="password" name="sifre" minlength="8" required></label>
  <label>Şifre tekrar<input type="password" name="sifre2" minlength="8" required></label>
  <button class="dugme birincil tam" type="submit">Hesabı oluştur</button>
</form>
<?php $govde = ob_get_clean(); $baslik = 'Kurulum'; require __DIR__ . '/_yalin.php';
