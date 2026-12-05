<?php if (!kullanici()) { $govde = '<div class="kart"><h1>' . e($baslik) . '</h1><p>' . e($mesaj) . '</p><a class="dugme" href="' . url('giris') . '">Girişe dön</a></div>'; require __DIR__ . '/_yalin.php'; exit; } ?>
<div class="kart bos-durum">
  <?= ikon('uyari', 36) ?>
  <h2><?= e($baslik) ?></h2>
  <p><?= e($mesaj) ?></p>
  <a class="dugme" href="<?= url('panel') ?>">Panele dön</a>
</div>
