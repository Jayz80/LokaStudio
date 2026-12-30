<div class="qr-box" data-qris="{{ route('pesanan.qris', $booking) }}">
    <img alt="Kode QRIS" width="220" height="220" data-qris-img hidden>
    <strong>@rp($booking->total_price)</strong>
    <span class="small muted" data-qris-msg role="status">Menyiapkan kode QR...</span>
    @unless (config('midtrans.production'))
        <span class="small muted">Mode sandbox: salin alamat ini ke simulator QRIS Midtrans.</span>
        <input type="text" readonly data-qris-url aria-label="Alamat gambar QR" onclick="this.select()">
    @endunless
</div>
<script>
(function () {
  var box = document.querySelector('[data-qris]');
  var img = box.querySelector('[data-qris-img]');
  var msg = box.querySelector('[data-qris-msg]');
  var input = box.querySelector('[data-qris-url]');
  function cek() {
    fetch(box.getAttribute('data-qris'), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.status && j.status !== 'menunggu_bayar') { window.location.reload(); return; }
        if (j.qr_url) {
          if (img.getAttribute('src') !== j.qr_url) { img.src = j.qr_url; img.hidden = false; if (input) { input.value = j.qr_url; } }
          msg.textContent = 'Pindai kode QR untuk membayar.';
        } else {
          msg.textContent = j.message || 'Kode QR belum tersedia.';
        }
        setTimeout(cek, 5000);
      })
      .catch(function () { msg.textContent = 'Koneksi terputus, mencoba lagi...'; setTimeout(cek, 5000); });
  }
  cek();
})();
</script>
