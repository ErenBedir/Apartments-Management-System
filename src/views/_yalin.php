<?php /* giriş ve kurulum için sade sayfa kabuğu: $baslik, $govde */ ?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($baslik) ?> · <?= e(ayar('site_adi', UYGULAMA_ADI)) ?></title>
<link rel="stylesheet" href="<?= varlik('assets/app.css') ?>">
</head>
<body class="yalin">
<div class="giris-kutu">
  <div class="giris-marka">
    <span class="logo-isaret buyuk"><?= ikon('ev', 26) ?></span>
    <div><strong><?= e(ayar('site_adi', UYGULAMA_ADI)) ?></strong><small>Bina, daire, kiracı ve tahsilat yönetimi</small></div>
  </div>
  <?= $govde ?>
</div>
</body>
</html>
