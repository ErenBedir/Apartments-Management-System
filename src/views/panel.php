<?php
$oran = $beklenen > 0 ? (int) round(100 * $tahsil / $beklenen) : 0;
$doluluk = $toplam_daire ? (int) round(100 * $dolu / $toplam_daire) : 0;
$ust_sag = '<span class="soluk">' . e(donem_adi($donem)) . ' · ' . tarih(bugun()) . '</span>';
?>
<?php if (!$binalar): ?>
  <div class="kart bos-durum">
    <?= ikon('bina', 40) ?>
    <h2>Henüz bina yok</h2>
    <p>İlk binanızı ekleyin; daireleri birlikte oluşturabilirsiniz.</p>
    <?php if (superadmin_mi()): ?><a class="dugme birincil" href="<?= url('bina_form') ?>"><?= ikon('arti', 16) ?> Bina ekle</a><?php endif ?>
  </div>
<?php return; endif ?>

<section class="olcutler">
  <div class="olcut">
    <span class="olcut-ad">Bu ay tahsil edilen kira</span>
    <strong><?= tl($tahsil) ?></strong>
    <div class="ilerleme"><span style="width: <?= min(100, $oran) ?>%"></span></div>
    <small><?= tl($beklenen) ?> beklenenin %<?= $oran ?>'i</small>
  </div>
  <div class="olcut <?= $geciken ? 'olcut-uyari' : '' ?>">
    <span class="olcut-ad">Geciken daire</span>
    <strong><?= count($geciken) ?></strong>
    <small>toplam borç <?= tl(array_sum(array_column($geciken, 'borc'))) ?></small>
  </div>
  <div class="olcut">
    <span class="olcut-ad">Vadesi gelmemiş</span>
    <strong><?= $bekleyen ?></strong>
    <small>bu ay ödemesi beklenen daire</small>
  </div>
  <div class="olcut">
    <span class="olcut-ad">Doluluk</span>
    <strong>%<?= $doluluk ?></strong>
    <small><?= $dolu ?> / <?= $toplam_daire ?> daire kirada</small>
  </div>
</section>

<div class="izgara-2">
  <section class="kart">
    <div class="kart-baslik"><h2>Geciken kiralar</h2><a href="<?= url('tahsilatlar') ?>" class="baglanti">Tahsilatlar →</a></div>
    <?php if (!$geciken): ?>
      <p class="soluk">Geciken kira yok. 👍</p>
    <?php else: ?>
      <div class="tablo-kap"><table class="tablo">
        <thead><tr><th>Daire</th><th>Kiracı</th><th class="sag">Borç</th><th class="mobil-gizle"></th></tr></thead>
        <tbody>
        <?php foreach (array_slice($geciken, 0, 8) as $g): ?>
          <tr>
            <td><a href="<?= url('daire', ['id' => $g['id']]) ?>"><strong><?= e($g['bina_ad']) ?></strong> · <?= e($g['no']) ?></a></td>
            <td><?= e($g['kiraci_ad']) ?><?php if ($g['kiraci_tel']): ?><br><a class="soluk kucuk" href="tel:<?= e($g['kiraci_tel']) ?>"><?= e($g['kiraci_tel']) ?></a><?php endif ?></td>
            <td class="sag kirmizi"><strong><?= tl($g['borc']) ?></strong></td>
            <td class="sag mobil-gizle"><a class="dugme kucuk" href="<?= url('daire', ['id' => $g['id']]) ?>#odeme">Tahsil et</a></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table></div>
    <?php endif ?>
  </section>

  <section class="kart">
    <div class="kart-baslik"><h2>Son 6 ay</h2>
      <span class="lejant"><i class="l-gelir"></i>Tahsilat <i class="l-gider"></i>Gider</span></div>
    <?= cubuk_grafik($grafik) ?>
  </section>
</div>

<section class="kart">
  <div class="kart-baslik"><h2>Binalar</h2><a href="<?= url('binalar') ?>" class="baglanti">Tümü →</a></div>
  <div class="bina-izgara">
    <?php foreach ($binalar as $b): ?>
      <a class="bina-kart" href="<?= url('bina', ['id' => $b['id']]) ?>">
        <span class="bina-ikon"><?= ikon('bina', 22) ?></span>
        <span><strong><?= e($b['ad']) ?></strong><small><?= e($b['adres'] ?? '') ?></small></span>
        <span class="bina-dolu"><?= (int) $b['dolu_sayisi'] ?>/<?= (int) $b['daire_sayisi'] ?><small>dolu</small></span>
      </a>
    <?php endforeach ?>
  </div>
</section>

<div class="izgara-2">
  <section class="kart">
    <div class="kart-baslik"><h2>Son tahsilatlar</h2></div>
    <?php if (!$son_odemeler): ?><p class="soluk">Henüz tahsilat yok.</p><?php else: ?>
    <ul class="liste">
      <?php foreach ($son_odemeler as $o): ?>
        <li>
          <span><strong><?= e($o['bina_ad']) ?> · <?= e($o['daire_no']) ?></strong><small><?= e($o['kiraci_ad'] ?: 'boş daire') ?> · <?= e(ODEME_TURLERI[$o['tur']] ?? '') ?> <?= $o['donem'] ? e(donem_adi($o['donem'])) : '' ?></small></span>
          <span class="sag"><strong class="yesil"><?= tl($o['tutar']) ?></strong><small><?= tarih($o['tarih']) ?></small></span>
        </li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </section>
  <section class="kart">
    <div class="kart-baslik"><h2>60 gün içinde biten sözleşmeler</h2></div>
    <?php if (!$biten): ?><p class="soluk">Yaklaşan sözleşme bitişi yok.</p><?php else: ?>
    <ul class="liste">
      <?php foreach ($biten as $d): ?>
        <li>
          <span><a href="<?= url('daire', ['id' => $d['id']]) ?>"><strong><?= e($d['bina_ad']) ?> · <?= e($d['no']) ?></strong></a><small><?= e($d['kiraci_ad']) ?></small></span>
          <span class="sag"><strong><?= tarih($d['sozlesme_bitis']) ?></strong><small><?= (int) ((strtotime($d['sozlesme_bitis']) - strtotime(bugun())) / 86400) ?> gün</small></span>
        </li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </section>
</div>
