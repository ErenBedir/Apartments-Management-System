<?php
$ust_sag = superadmin_mi() ? '<a class="dugme birincil" href="' . url('bina_form') . '">' . ikon('arti', 16) . ' Bina ekle</a>' : '';
?>
<?php if (!$binalar): ?>
  <div class="kart bos-durum"><?= ikon('bina', 40) ?><h2>Henüz bina yok</h2>
    <p><?= superadmin_mi() ? 'Sağ üstten ilk binanızı ekleyin.' : 'Süper yöneticinin bina eklemesi gerekiyor.' ?></p></div>
<?php else: ?>
<div class="kart-izgara">
  <?php foreach ($binalar as $b): $oran = $b['daire_sayisi'] ? round(100 * $b['dolu'] / $b['daire_sayisi']) : 0; ?>
    <a class="kart bina-buyuk" href="<?= url('bina', ['id' => $b['id']]) ?>">
      <div class="bina-ust"><span class="bina-ikon"><?= ikon('bina', 24) ?></span>
        <div><h2><?= e($b['ad']) ?></h2><small class="soluk"><?= e($b['adres'] ?: 'Adres girilmemiş') ?></small></div></div>
      <div class="ilerleme"><span style="width: <?= $oran ?>%"></span></div>
      <dl class="mini">
        <div><dt>Daire</dt><dd><?= $b['daire_sayisi'] ?></dd></div>
        <div><dt>Dolu</dt><dd><?= $b['dolu'] ?></dd></div>
        <div><dt>Aylık kira</dt><dd><?= tl($b['aylik_kira']) ?></dd></div>
        <div><dt>Geciken</dt><dd class="<?= $b['geciken'] ? 'kirmizi' : '' ?>"><?= $b['geciken'] ?></dd></div>
      </dl>
    </a>
  <?php endforeach ?>
</div>
<?php endif ?>
