/* LokaStudio - interaksi halaman. Tanpa dependensi, kecuali Leaflet untuk peta. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- menu akun ---------- */
  $$('[data-menu]').forEach(function (menu) {
    var btn = $('[data-menu-btn]', menu);
    function set(open) { menu.classList.toggle('is-open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    btn.addEventListener('click', function (e) { e.stopPropagation(); set(!menu.classList.contains('is-open')); });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { set(false); } });
  });

  /* ---------- pesan flash ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-dismiss]');
    if (b) { var f = b.closest('.flash'); if (f) { f.remove(); } }
  });

  /* ---------- dialog konfirmasi ---------- */
  var dlg = $('#confirm-dialog');
  var pending = null;
  if (dlg) {
    var txt = $('[data-confirm-text]', dlg), ok = $('[data-confirm-ok]', dlg), cancel = $('[data-confirm-cancel]', dlg);
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form.matches || !form.matches('form[data-confirm]') || form._ok) { return; }
      e.preventDefault();
      if (typeof dlg.showModal !== 'function') { if (window.confirm(form.dataset.confirm)) { form._ok = true; form.submit(); } return; }
      pending = form;
      txt.textContent = form.dataset.confirm;
      ok.textContent = form.dataset.confirmLabel || 'Lanjutkan';
      dlg.showModal();
    });
    ok.addEventListener('click', function () { var f = pending; dlg.close(); if (f) { f._ok = true; f.requestSubmit ? f.requestSubmit() : f.submit(); } });
    cancel.addEventListener('click', function () { pending = null; dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { pending = null; dlg.close(); } });
  }

  /* ---------- galeri foto ---------- */
  $$('[data-gallery]').forEach(function (g) {
    var main = $('[data-gallery-main]', g);
    $$('[data-gallery-thumb]', g).forEach(function (t) {
      t.addEventListener('click', function () {
        main.src = t.dataset.src;
        $$('[data-gallery-thumb]', g).forEach(function (o) { o.setAttribute('aria-current', o === t ? 'true' : 'false'); });
      });
    });
  });

  /* ---------- filter: lembar bawah di HP + kirim otomatis ---------- */
  var filters = $('[data-filters]'), scrim = $('[data-scrim]');
  function sheet(open) {
    if (!filters) { return; }
    filters.classList.toggle('is-open', open);
    if (scrim) { scrim.classList.toggle('is-open', open); }
    document.body.style.overflow = open ? 'hidden' : '';
  }
  $$('[data-filters-open]').forEach(function (b) { b.addEventListener('click', function () { sheet(true); }); });
  $$('[data-filters-close]').forEach(function (b) { b.addEventListener('click', function () { sheet(false); }); });
  if (scrim) { scrim.addEventListener('click', function () { sheet(false); }); }
  var kecil = window.matchMedia('(max-width:959px)');
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      if (kecil.matches && el.closest('[data-filters]')) { return; }
      if (el.form) { el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit(); }
    });
  });

  /* ---------- lokasi pengguna ---------- */
  function posisi() {
    return new Promise(function (res, rej) {
      if (!navigator.geolocation) { rej({ code: 0 }); return; }
      navigator.geolocation.getCurrentPosition(function (p) { res(p.coords); }, rej, { timeout: 10000, maximumAge: 300000 });
    });
  }
  function pesanGeo(e) {
    if (e && e.code === 1) { return 'Izin lokasi ditolak. Pilih daerah lewat filter Daerah.'; }
    if (e && e.code === 3) { return 'Lokasi terlalu lama didapat. Coba lagi atau pilih daerah secara manual.'; }
    return 'Lokasi tidak tersedia di perangkat ini. Pilih daerah secara manual. Catatan: lokasi butuh alamat https atau localhost.';
  }
  function tulis(el, t) { var m = $('[data-geo-msg]', el || document) || $('[data-geo-msg]'); if (m) { m.textContent = t; } }
  $$('[data-geo-go]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.disabled = true; tulis(null, 'Mencari lokasimu...');
      posisi().then(function (c) {
        window.location.href = b.dataset.geoGo + '?lat=' + c.latitude.toFixed(5) + '&lng=' + c.longitude.toFixed(5) + '&urut=terdekat';
      }).catch(function (e) { b.disabled = false; tulis(null, pesanGeo(e)); });
    });
  });
  $$('[data-geo-fill]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = b.closest('form'); b.disabled = true; tulis(f, 'Mencari lokasimu...');
      posisi().then(function (c) {
        $('[data-lat]', f).value = c.latitude.toFixed(5); $('[data-lng]', f).value = c.longitude.toFixed(5);
        var u = $('#f-urut'); if (u) { u.value = 'terdekat'; }
        f.requestSubmit ? f.requestSubmit() : f.submit();
      }).catch(function (e) { b.disabled = false; tulis(f, pesanGeo(e)); });
    });
  });
  $$('[data-geo-clear]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = b.closest('form'); $('[data-lat]', f).value = ''; $('[data-lng]', f).value = '';
      var u = $('#f-urut'); if (u && u.value === 'terdekat') { u.value = 'rating'; }
      f.requestSubmit ? f.requestSubmit() : f.submit();
    });
  });

  /* ---------- peta (Leaflet) ---------- */
  function leafletSiap(el) {
    if (window.L) { return true; }
    el.innerHTML = '<p class="small muted" style="padding:1rem">Peta tidak bisa dimuat. Periksa koneksi internetmu.</p>';
    return false;
  }
  function ikon() {
    var css = $('link[href*="leaflet.css"]');
    if (!css || !window.L) { return; }
    var base = css.href.replace('leaflet.css', 'images/');
    L.Icon.Default.mergeOptions({ iconUrl: base + 'marker-icon.png', iconRetinaUrl: base + 'marker-icon-2x.png', shadowUrl: base + 'marker-shadow.png' });
  }
  function ubin(map) {
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
  }
  $$('[data-map-view]').forEach(function (el) {
    if (!leafletSiap(el)) { return; }
    ikon();
    var p = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
    var map = L.map(el, { scrollWheelZoom: false }).setView(p, 16);
    ubin(map);
    L.marker(p).addTo(map).bindPopup(el.dataset.label || 'Studio');
  });
  $$('[data-map-pick]').forEach(function (el) {
    if (!leafletSiap(el)) { return; }
    ikon();
    var latIn = $(el.dataset.latInput), lngIn = $(el.dataset.lngInput), info = $(el.dataset.coords);
    var p = [parseFloat(el.dataset.lat) || -6.2088, parseFloat(el.dataset.lng) || 106.8456];
    var map = L.map(el, { scrollWheelZoom: false }).setView(p, 15);
    ubin(map);
    var m = L.marker(p, { draggable: true }).addTo(map);
    function set(ll, geser) {
      m.setLatLng(ll);
      latIn.value = ll.lat.toFixed(6); lngIn.value = ll.lng.toFixed(6);
      if (info) { info.textContent = 'Titik dipilih: ' + ll.lat.toFixed(5) + ', ' + ll.lng.toFixed(5); }
      if (geser) { map.setView(ll, Math.max(map.getZoom(), 16)); }
    }
    if (latIn.value) { set(L.latLng(parseFloat(latIn.value), parseFloat(lngIn.value)), false); }
    map.on('click', function (e) { set(e.latlng, false); });
    m.on('dragend', function () { set(m.getLatLng(), false); });
    var b = $('[data-map-locate]');
    if (b) {
      b.addEventListener('click', function () {
        b.disabled = true;
        posisi().then(function (c) { set(L.latLng(c.latitude, c.longitude), true); b.disabled = false; })
          .catch(function (e) { b.disabled = false; if (info) { info.textContent = pesanGeo(e); } });
      });
    }
    setTimeout(function () { map.invalidateSize(); }, 200);
  });

  /* ---------- unggah foto ---------- */
  // Pilihan sampul dipakai bersama blok foto lama dan foto baru:
  // sampulBaru = urutan foto baru yang dijadikan sampul (null = tidak ada, sampul tetap foto lama).
  var sampulBaru = null;
  var segarkanLama = function () {};
  var gambarBaru = function () {};
  function fotoLamaAktif() { return $$('[data-existing] [data-thumb]:not(.is-marked)').length; }

  $$('[data-photos]').forEach(function (input) {
    var max = parseInt(input.dataset.max, 10) || 6;
    var box = input.closest('.field'), prev = $('[data-previews]', box), dz = input.closest('[data-dropzone]');
    var inputSampul = input.form && $('[data-cover-new-input]', input.form);
    var dt = new DataTransfer();
    function sisaTempat() { return max - fotoLamaAktif(); }
    function sampulIni(i) {
      if (sampulBaru !== null) { return sampulBaru === i; }
      return fotoLamaAktif() === 0 && i === 0; // tanpa foto lama, foto baru pertama jadi sampul
    }
    function tambah(list) {
      Array.prototype.forEach.call(list, function (f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { return; }
        if (dt.files.length >= sisaTempat()) { return; }
        var ada = Array.prototype.some.call(dt.files, function (x) { return x.name === f.name && x.size === f.size; });
        if (!ada) { dt.items.add(f); }
      });
      input.files = dt.files; gambar();
    }
    function gambar() {
      if (sampulBaru !== null && sampulBaru >= dt.files.length) { sampulBaru = null; }
      if (inputSampul) { inputSampul.value = sampulBaru === null ? '' : String(sampulBaru); }
      prev.innerHTML = '';
      Array.prototype.forEach.call(dt.files, function (f, i) {
        var d = document.createElement('div'); d.className = 'thumb';
        var im = document.createElement('img'); im.alt = 'Pratinjau ' + f.name; im.src = URL.createObjectURL(f);
        var x = document.createElement('button'); x.type = 'button'; x.className = 'x'; x.setAttribute('aria-label', 'Buang ' + f.name);
        x.innerHTML = '<svg class="ico" style="width:16px;height:16px"><use href="#i-close"/></svg>';
        x.addEventListener('click', function () {
          var n = new DataTransfer();
          Array.prototype.forEach.call(dt.files, function (g, j) { if (j !== i) { n.items.add(g); } });
          if (sampulBaru !== null) { sampulBaru = (i === sampulBaru) ? null : (i < sampulBaru ? sampulBaru - 1 : sampulBaru); }
          dt = n; input.files = dt.files; gambar(); segarkanLama();
        });
        d.appendChild(im); d.appendChild(x);
        if (sampulIni(i)) {
          var s = document.createElement('span'); s.className = 'badge badge-promo cover-tag'; s.textContent = 'Sampul'; d.appendChild(s);
        } else {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'mk'; b.textContent = 'Jadikan sampul';
          b.addEventListener('click', function () {
            sampulBaru = i;
            var lama = input.form && $('[data-cover-input]', input.form); if (lama) { lama.value = ''; }
            gambar(); segarkanLama();
          });
          d.appendChild(b);
        }
        prev.appendChild(d);
      });
    }
    input.addEventListener('change', function () {
      var baru = Array.prototype.slice.call(input.files);
      input.files = dt.files; tambah(baru);
    });
    if (dz) {
      ['dragenter', 'dragover'].forEach(function (n) { dz.addEventListener(n, function (e) { e.preventDefault(); dz.classList.add('is-over'); }); });
      ['dragleave', 'drop'].forEach(function (n) { dz.addEventListener(n, function (e) { e.preventDefault(); dz.classList.remove('is-over'); }); });
      dz.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files) { tambah(e.dataTransfer.files); } });
    }
    gambarBaru = gambar;
  });

  $$('[data-existing]').forEach(function (wrap) {
    var coverInput = $('[data-cover-input]', wrap.parentNode);
    // Tentukan sampul foto lama: pilihan eksplisit, kalau tidak ada atau ditandai hapus, foto aktif pertama.
    function segarkan() {
      var thumbs = $$('[data-thumb]', wrap), target = null;
      if (sampulBaru === null) {
        var pilih = coverInput ? coverInput.value : '';
        thumbs.forEach(function (t) { if (!target && pilih && t.dataset.id === pilih && !t.classList.contains('is-marked')) { target = t; } });
        thumbs.forEach(function (t) { if (!target && !t.classList.contains('is-marked')) { target = t; } });
      }
      thumbs.forEach(function (t) {
        var lama = $('.cover-tag, .mk', t); if (lama) { lama.remove(); }
        if (t.classList.contains('is-marked')) { return; }
        if (t === target) {
          var s = document.createElement('span'); s.className = 'badge badge-promo cover-tag'; s.textContent = 'Sampul'; t.appendChild(s);
        } else {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'mk'; b.dataset.makeCover = t.dataset.id; b.textContent = 'Jadikan sampul'; t.appendChild(b);
        }
      });
    }
    segarkanLama = segarkan;
    wrap.addEventListener('click', function (e) {
      var del = e.target.closest('[data-toggle-delete]');
      if (del) {
        var t = del.closest('[data-thumb]'), c = $('[data-delete-check]', t);
        c.checked = !c.checked; t.classList.toggle('is-marked', c.checked);
        del.setAttribute('aria-pressed', c.checked ? 'true' : 'false');
        del.title = c.checked ? 'Batalkan hapus' : 'Hapus foto';
        segarkan(); gambarBaru();
        return;
      }
      var mk = e.target.closest('[data-make-cover]');
      if (mk) {
        if (coverInput) { coverInput.value = mk.dataset.makeCover; }
        sampulBaru = null; segarkan(); gambarBaru();
      }
    });
  });

  /* ---------- pita jadwal dan pemesanan ---------- */
  function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function geser(s, n) { var d = parse(s); d.setDate(d.getDate() + n); return ymd(d); }

  $$('[data-booking]').forEach(function (form) {
    var jadwalUrl = form.dataset.jadwalUrl, hargaUrl = form.dataset.hargaUrl;
    var dateIn = $('[data-date]', form), track = $('[data-track]', form), strip = $('[data-strip]', form), msg = $('[data-msg]', form);
    var fT = $('[data-f-tanggal]', form), fM = $('[data-f-mulai]', form), fS = $('[data-f-selesai]', form);
    var sum = $('[data-summary]', form), submit = $('[data-submit]', form);
    var cta = $('[data-sticky-cta]'), ctaTotal = cta && $('[data-cta-total]', cta), ctaSub = cta && $('[data-cta-sub]', cta);
    var ctaScroll = cta && $('[data-cta-scroll]', cta), ctaSubmit = cta && $('[data-cta-submit]', cta);
    var minD = dateIn.min, maxD = dateIn.max;
    var frames = [], a = null, b = null, tick = 0, hargaOk = false;
    var awalTotal = ctaTotal ? ctaTotal.textContent : '', awalSub = ctaSub ? ctaSub.textContent : '';

    function pesan(t, galat) { msg.textContent = t || ''; msg.style.color = galat ? 'var(--bad)' : ''; }
    function frame(h) { for (var i = 0; i < frames.length; i++) { if (frames[i].hour === h) { return frames[i]; } } return null; }
    function bebas(x, y) { for (var h = x; h <= y; h++) { var f = frame(h); if (!f || f.status !== 'open') { return false; } } return true; }

    function gambar() {
      track.innerHTML = '';
      frames.forEach(function (f) {
        var el = document.createElement(f.status === 'open' ? 'button' : 'div');
        var dipilih = a !== null && f.hour >= a && f.hour <= b;
        el.className = 'frame is-' + (dipilih ? 'picked' : f.status);
        if (el.tagName === 'BUTTON') { el.type = 'button'; el.setAttribute('aria-pressed', dipilih ? 'true' : 'false'); }
        el.setAttribute('aria-label', 'Pukul ' + f.label + '.00, ' + (dipilih ? 'dipilih' : f.note));
        el.dataset.hour = f.hour;
        el.innerHTML = '<b>' + f.label + '</b><small>' + (dipilih ? 'dipilih' : f.note) + '</small>';
        track.appendChild(el);
      });
      // jam terpilih yang tersembunyi di luar pita digeser ke area terlihat
      if (a !== null) {
        var sc = track.parentElement, akhir = track.querySelector('[data-hour="' + b + '"]'), awal = track.querySelector('[data-hour="' + a + '"]');
        if (akhir && akhir.offsetLeft + akhir.offsetWidth > sc.scrollLeft + sc.clientWidth - 8) { sc.scrollLeft = akhir.offsetLeft + akhir.offsetWidth - sc.clientWidth + 24; }
        if (awal && awal.offsetLeft < sc.scrollLeft + 8) { sc.scrollLeft = Math.max(0, awal.offsetLeft - 24); }
      }
    }

    function reset(tanpaPesan) {
      a = b = null; hargaOk = false;
      fM.value = ''; fS.value = ''; sum.hidden = true;
      if (submit) { submit.disabled = true; }
      ctaUpdate(null);
      if (!tanpaPesan) { pesan('Pilih jam mulai, lalu ketuk jam berikutnya untuk memperpanjang.'); }
    }

    function ctaUpdate(data) {
      if (!cta) { return; }
      if (data) {
        ctaTotal.textContent = data.total; ctaSub.textContent = data.jam_label + ', ' + data.jam + ' jam';
        if (ctaScroll) { ctaScroll.hidden = true; } if (ctaSubmit) { ctaSubmit.hidden = false; }
      } else {
        ctaTotal.textContent = awalTotal; ctaSub.textContent = awalSub;
        if (ctaScroll) { ctaScroll.hidden = false; } if (ctaSubmit) { ctaSubmit.hidden = true; }
      }
    }

    function harga() {
      var my = ++tick;
      if (a === null) { return; }
      fM.value = a; fS.value = b + 1; fT.value = dateIn.value;
      pesan('Menghitung harga...');
      var q = 'tanggal=' + encodeURIComponent(dateIn.value) + '&mulai=' + a + '&selesai=' + (b + 1);
      fetch(hargaUrl + '?' + q, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (my !== tick) { return; }
          if (!res.ok || !res.j.ok) { reset(true); pesan(res.j.message || 'Jam yang dipilih tidak bisa dipesan.', true); gambar(); return; }
          var d = res.j; hargaOk = true;
          $('[data-s-tanggal]', form).textContent = $('[data-date]', form).value.split('-').reverse().join('/');
          $('[data-s-jam]', form).textContent = d.jam_label + ' (' + d.jam + ' jam)';
          $('[data-s-paket]', form).textContent = d.package_label + ', ' + d.rincian;
          $('[data-s-base]', form).textContent = d.base;
          var dr = $('[data-s-diskon-row]', form);
          if (d.diskon) { dr.hidden = false; $('[data-s-diskon]', form).textContent = d.diskon; $('[data-s-promo]', form).textContent = d.promo || 'Diskon'; } else { dr.hidden = true; }
          $('[data-s-total]', form).textContent = d.total;
          sum.hidden = false; if (submit) { submit.disabled = false; }
          ctaUpdate(d); pesan('');
        })
        .catch(function () { if (my === tick) { pesan('Gagal menghitung harga. Periksa koneksimu.', true); } });
    }

    function pilih(h) {
      if (a === null) { a = b = h; }
      else if (h >= a && h <= b) { if (a === b) { reset(); gambar(); return; } a = b = h; }
      else if (h > b) { if (bebas(b + 1, h)) { b = h; } else { a = b = h; pesan('Ada jam terisi di antara pilihanmu, jadi pilihan dimulai ulang.', true); } }
      else { if (bebas(h, a - 1)) { a = h; } else { a = b = h; pesan('Ada jam terisi di antara pilihanmu, jadi pilihan dimulai ulang.', true); } }
      gambar(); harga();
    }

    track.addEventListener('click', function (e) {
      var f = e.target.closest('button.frame'); if (!f) { return; }
      pilih(parseInt(f.dataset.hour, 10));
    });

    function muat(setelah) {
      strip.classList.add('is-loading'); pesan('Memuat jadwal...');
      var tgl = dateIn.value; fT.value = tgl;
      $('[data-day="-1"]', form).disabled = tgl <= minD; $('[data-day="1"]', form).disabled = tgl >= maxD;
      fetch(jadwalUrl + '?tanggal=' + encodeURIComponent(tgl), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          strip.classList.remove('is-loading');
          if (!j.frames) { frames = []; track.innerHTML = ''; pesan(j.message || 'Tanggal tidak valid.', true); return; }
          frames = j.frames; reset(true); gambar();
          var pertama = track.querySelector('button.frame');
          if (pertama) { track.parentElement.scrollLeft = Math.max(0, pertama.offsetLeft - 24); pesan('Pilih jam mulai, lalu ketuk jam berikutnya untuk memperpanjang. ' + j.kosong + ' jam masih kosong.'); }
          else { pesan('Tidak ada jam kosong di tanggal ini. Coba tanggal lain.'); }
          if (setelah) { setelah(); }
        })
        .catch(function () { strip.classList.remove('is-loading'); pesan('Jadwal gagal dimuat. Periksa koneksimu lalu coba lagi.', true); });
    }

    function setTanggal(s) { if (s < minD) { s = minD; } if (s > maxD) { s = maxD; } dateIn.value = s; muat(); }
    dateIn.addEventListener('change', function () { if (dateIn.value) { setTanggal(dateIn.value); } });
    $$('[data-day]', form).forEach(function (btn) { btn.addEventListener('click', function () { setTanggal(geser(dateIn.value, parseInt(btn.dataset.day, 10))); }); });
    var hari = $('[data-today]', form), besok = $('[data-tomorrow]', form);
    if (hari) { hari.addEventListener('click', function () { setTanggal(minD); }); }
    if (besok) { besok.addEventListener('click', function () { setTanggal(geser(minD, 1)); }); }

    $$('[data-quick]', form).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var open = parseInt(form.dataset.open, 10), close = parseInt(form.dataset.close, 10);
        if (btn.dataset.quick === 'day') {
          if (bebas(open, close - 1)) { a = open; b = close - 1; gambar(); harga(); } else { pesan('Sehari penuh tidak tersedia di tanggal ini karena sebagian jam sudah terisi.', true); }
        } else {
          var mulai = a !== null ? a : null;
          if (mulai === null) { var f = frames.filter(function (x) { return x.status === 'open'; })[0]; mulai = f ? f.hour : null; }
          if (mulai === null) { pesan('Tidak ada jam kosong di tanggal ini.', true); return; }
          if (mulai + 11 < close && bebas(mulai, mulai + 11)) { a = mulai; b = mulai + 11; gambar(); harga(); }
          else { pesan('Tidak ada 12 jam berturut-turut yang kosong dari jam itu. Coba mulai dari jam lebih awal.', true); }
        }
      });
    });

    form.addEventListener('submit', function (e) { if (!hargaOk || a === null) { e.preventDefault(); pesan('Pilih jam dulu sebelum memesan.', true); } });
    if (ctaScroll) { ctaScroll.addEventListener('click', function (e) { e.preventDefault(); $('#pesan').scrollIntoView({ behavior: 'smooth', block: 'start' }); }); }

    var preD = form.dataset.preDate, preS = parseInt(form.dataset.preStart, 10);
    if (preD && /^\d{4}-\d{2}-\d{2}$/.test(preD) && preD >= minD && preD <= maxD) { dateIn.value = preD; }
    muat(function () { if (!isNaN(preS) && frame(preS) && frame(preS).status === 'open') { pilih(preS); } });
  });

  /* ---------- hitung mundur dan polling status pesanan ---------- */
  $$('[data-countdown]').forEach(function (el) {
    var akhir = new Date(el.dataset.countdown).getTime();
    function t() {
      var s = Math.max(0, Math.round((akhir - Date.now()) / 1000));
      el.textContent = ('0' + Math.floor(s / 60)).slice(-2) + ':' + ('0' + (s % 60)).slice(-2);
      if (s === 0) { clearInterval(iv); setTimeout(function () { window.location.reload(); }, 1200); }
    }
    var iv = setInterval(t, 1000); t();
  });
  $$('[data-poll]').forEach(function (el) {
    var url = el.dataset.poll, now = el.dataset.status;
    setInterval(function () {
      fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && j.status !== now) { window.location.reload(); } })
        .catch(function () {});
    }, 5000);
  });

  /* ---------- tombol cari di header: langsung fokus ke kolom cari ---------- */
  if (location.hash === '#cari') { var cari = $('#cari'); if (cari) { cari.focus(); } }

  /* ---------- salin kode ---------- */
  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var v = btn.dataset.copy, lab = $('[data-copy-label]', btn);
      function selesai() { if (lab) { var l = lab.textContent; lab.textContent = 'Tersalin'; setTimeout(function () { lab.textContent = l; }, 1600); } }
      if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(v).then(selesai); }
      else { var ta = document.createElement('textarea'); ta.value = v; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (e) {} ta.remove(); selesai(); }
    });
  });
})();
