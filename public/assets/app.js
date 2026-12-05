// Onay isteyen formlar
document.addEventListener('submit', (e) => {
  const mesaj = e.target.dataset.onay;
  if (mesaj && !confirm(mesaj)) e.preventDefault();
});

// Tahsilat formu: tür değişince tutarı öner, depozito/diğer için dönemi boşalt
document.querySelectorAll('select[data-tur]').forEach((tur) => {
  const form = tur.form;
  const tutar = form.querySelector('input[name="tutar"]');
  const donem = form.querySelector('select[data-donem]');
  const ilkDonem = donem.value;
  tur.addEventListener('change', () => {
    const v = tur.value;
    const oneri = tutar.dataset[v];
    if (oneri && oneri !== '0,00') tutar.value = oneri;
    if (v === 'depozito' || v === 'diger') donem.value = '';
    else if (!donem.value) donem.value = ilkDonem;
  });
});

// Mobil menü dışına tıklanınca kapat
document.addEventListener('click', (e) => {
  const yan = document.getElementById('yan');
  if (yan && yan.classList.contains('acik') && !yan.contains(e.target) && !e.target.closest('.menu-dugme')) {
    yan.classList.remove('acik');
  }
});
