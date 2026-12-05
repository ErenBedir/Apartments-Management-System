<?php
/** @var string $icerik */
$k = kullanici();
$rota = $_GET['r'] ?? 'panel';
$menu = [
    ['panel', 'Panel', 'panel', ['panel']],
    ['binalar', 'Binalar', 'bina', ['binalar', 'bina', 'bina_form', 'daire', 'daire_form']],
    ['tahsilatlar', 'Tahsilatlar', 'para', ['tahsilatlar']],
    ['giderler', 'Giderler', 'gider', ['giderler']],
    ['rapor', 'Rapor', 'rapor', ['rapor']],
];
if (superadmin_mi()) {
    $menu[] = ['kullanicilar', 'Kullanıcılar', 'kullanici', ['kullanicilar']];
}
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($baslik ?? '') ? $baslik . ' · ' : '') ?><?= e(ayar('site_adi', UYGULAMA_ADI)) ?></title>
<link rel="stylesheet" href="<?= varlik('assets/app.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='6' fill='%23234e52'/><path d='M7 18V8l5-3 5 3v10' fill='none' stroke='white' stroke-width='2'/></svg>">
</head>
<body>
<div class="kabuk">
  <aside class="yan" id="yan">
    <a class="logo" href="<?= url('panel') ?>">
      <span class="logo-isaret"><?= ikon('ev', 20) ?></span>
      <span><?= e(ayar('site_adi', UYGULAMA_ADI)) ?></span>
    </a>
    <nav>
      <?php foreach ($menu as [$r, $ad, $ik, $aktif]): ?>
        <a href="<?= url($r) ?>" class="<?= in_array($rota, $aktif, true) ? 'aktif' : '' ?>"><?= ikon($ik) ?><span><?= e($ad) ?></span></a>
      <?php endforeach ?>
    </nav>
    <div class="yan-alt">
      <a class="profil-baglanti <?= $rota === 'profil' ? 'aktif' : '' ?>" href="<?= url('profil') ?>">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($k['ad_soyad'] ?? '?', 0, 1))) ?></span>
        <span><strong><?= e($k['ad_soyad'] ?? '') ?></strong><small><?= ($k['rol'] ?? '') === 'superadmin' ? 'Süper yönetici' : 'Yönetici' ?></small></span>
      </a>
      <form method="post" action="<?= url('cikis') ?>"><?= csrf_alani() ?><button class="dugme hayalet tam" type="submit"><?= ikon('cikis', 16) ?> Çıkış</button></form>
    </div>
  </aside>
  <div class="ana">
    <header class="ust">
      <button class="menu-dugme" type="button" onclick="document.getElementById('yan').classList.toggle('acik')" aria-label="Menü"><?= ikon('menu') ?></button>
      <h1><?= e($baslik ?? '') ?></h1>
      <div class="ust-sag"><?= $ust_sag ?? '' ?></div>
    </header>
    <main>
      <?php foreach (bildirimler() as $b): ?>
        <div class="bildirim bildirim-<?= e($b['tur']) ?>"><?= $b['mesaj'] /* sunucuda oluşturulur, kullanıcı girdisi kaçışlıdır */ ?></div>
      <?php endforeach ?>
      <?= $icerik ?>
    </main>
    <footer class="alt-bilgi"><?= e(UYGULAMA_ADI) ?> v<?= SURUM ?></footer>
  </div>
</div>
<script src="<?= varlik('assets/app.js') ?>"></script>
</body>
</html>
