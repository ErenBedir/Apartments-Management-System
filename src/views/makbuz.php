<?php $no = 'M-' . str_pad((string) $o['id'], 6, '0', STR_PAD_LEFT); ?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Makbuz <?= e($no) ?></title>
<link rel="stylesheet" href="<?= varlik('assets/app.css') ?>">
</head>
<body class="makbuz-sayfa">
<div class="makbuz-arac"><button class="dugme birincil" onclick="window.print()"><?= ikon('yazdir', 16) ?> Yazdır / PDF</button></div>
<article class="makbuz">
  <header>
    <div><span class="logo-isaret"><?= ikon('ev', 22) ?></span>
      <div><strong><?= e($o['bina_ad']) ?></strong><small><?= e($o['bina_adres'] ?? '') ?></small></div></div>
    <div class="sag"><h1>TAHSİLAT MAKBUZU</h1><span>No: <strong><?= e($no) ?></strong></span><span>Tarih: <strong><?= tarih($o['tarih']) ?></strong></span></div>
  </header>
  <dl>
    <div><dt>Ödeyen</dt><dd><?= e($o['kiraci_ad'] ?: '—') ?><?= $o['kiraci_tc'] ? ' · T.C. ' . e($o['kiraci_tc']) : '' ?></dd></div>
    <div><dt>Bağımsız bölüm</dt><dd>Daire <?= e($o['daire_no']) ?><?= $o['kat'] !== null && $o['kat'] !== '' ? ' · ' . e($o['kat']) . '. kat' : '' ?></dd></div>
    <div><dt>Açıklama</dt><dd><?= e(ODEME_TURLERI[$o['tur']] ?? $o['tur']) ?><?= $o['donem'] ? ' · ' . e(donem_adi($o['donem'])) . ' dönemi' : '' ?><?= $o['aciklama'] ? ' · ' . e($o['aciklama']) : '' ?></dd></div>
    <div><dt>Ödeme yöntemi</dt><dd><?= e(ODEME_YONTEMLERI[$o['yontem']] ?? $o['yontem']) ?></dd></div>
  </dl>
  <div class="makbuz-tutar"><span>Tahsil edilen tutar</span><strong><?= tl($o['tutar'], true) ?></strong><small><?= e(yaziyla((float) $o['tutar'])) ?></small></div>
  <footer>
    <div><span>Teslim alan</span><strong><?= e($o['kaydeden'] ?? '') ?></strong><i>İmza</i></div>
    <div><span>Ödeyen</span><strong><?= e($o['kiraci_ad'] ?? '') ?></strong><i>İmza</i></div>
  </footer>
</article>
</body>
</html>
