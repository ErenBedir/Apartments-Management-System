<div class="izgara-gider">
  <section class="kart">
    <div class="kart-baslik"><h2>Kullanıcı ekle</h2></div>
    <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif ?>
    <form method="post" action="<?= url('kullanicilar') ?>" class="form">
      <?= csrf_alani() ?>
      <label>Ad soyad<input name="ad_soyad" value="<?= e(girdi('ad_soyad')) ?>" required></label>
      <label>Kullanıcı adı<input name="kullanici_adi" value="<?= e(girdi('kullanici_adi')) ?>" pattern="[a-z0-9._-]{3,30}" required></label>
      <label>Şifre <small>(en az 8 karakter)</small><input type="password" name="sifre" minlength="8" required></label>
      <label>Rol<select name="rol"><option value="yonetici">Yönetici</option><option value="superadmin">Süper yönetici</option></select></label>
      <p class="soluk kucuk"><strong>Yönetici:</strong> tahsilat, gider girer; kiracı ve daire bilgisini günceller.<br>
        <strong>Süper yönetici:</strong> ayrıca bina/daire ekler-siler, ödeme ve gider siler, kullanıcıları yönetir.</p>
      <button class="dugme birincil tam" type="submit"><?= ikon('arti', 16) ?> Ekle</button>
    </form>
  </section>
  <section class="kart">
    <div class="kart-baslik"><h2>Kullanıcılar</h2></div>
    <div class="tablo-kap"><table class="tablo">
      <thead><tr><th>Ad soyad</th><th>Kullanıcı adı</th><th>Rol</th><th>Son giriş</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($kullanicilar as $u): ?>
        <tr>
          <td><strong><?= e($u['ad_soyad']) ?></strong></td>
          <td><?= e($u['kullanici_adi']) ?></td>
          <td><span class="etiket <?= $u['rol'] === 'superadmin' ? 'etiket-kira' : '' ?>"><?= $u['rol'] === 'superadmin' ? 'Süper yönetici' : 'Yönetici' ?></span></td>
          <td class="soluk"><?= $u['son_giris'] ? e(date('d.m.Y H:i', strtotime($u['son_giris']))) : '—' ?></td>
          <td class="sag islemler">
            <?php if ((int) $u['id'] !== (int) kullanici()['id']): ?>
              <form method="post" action="<?= url('sifre_sifirla') ?>" data-onay="Bu kullanıcının şifresi sıfırlansın mı?"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="dugme kucuk hayalet" title="Şifre sıfırla"><?= ikon('anahtar', 15) ?></button></form>
              <form method="post" action="<?= url('kullanici_sil') ?>" data-onay="Kullanıcı silinsin mi?"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="dugme kucuk hayalet" title="Sil"><?= ikon('sil', 15) ?></button></form>
            <?php else: ?><span class="soluk kucuk">siz</span><?php endif ?>
          </td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <h3 class="ara-baslik">Son hareketler</h3>
    <ul class="liste sikisik">
      <?php foreach ($hareketler as $h): ?>
        <li><span><?= e($h['islem']) ?><small><?= e($h['ad_soyad'] ?? 'sistem') ?></small></span><span class="sag soluk kucuk"><?= e(date('d.m.Y H:i', strtotime($h['tarih']))) ?></span></li>
      <?php endforeach ?>
    </ul>
  </section>
</div>
