/**
 * assets/js/script.js
 * Interaksi umum: toggle sidebar mobile, preview foto, validasi form,
 * dan perhitungan otomatis modul penyewaan & pengembalian.
 */

document.addEventListener('DOMContentLoaded', function () {
  /* ---------- Toggle sidebar (mobile) ---------- */
  var toggleBtn = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('appSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');

  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', function () {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    });
  }

  /* ---------- Auto dismiss alert ---------- */
  document.querySelectorAll('.alert.auto-dismiss').forEach(function (el) {
    setTimeout(function () {
      if (window.bootstrap) {
        var alert = bootstrap.Alert.getOrCreateInstance(el);
        alert.close();
      }
    }, 4000);
  });

  /* ---------- Preview upload foto kendaraan ---------- */
  var fotoInput = document.getElementById('fotoInput');
  var fotoPreview = document.getElementById('fotoPreview');
  if (fotoInput && fotoPreview) {
    fotoInput.addEventListener('change', function (e) {
      var file = e.target.files[0];
      if (!file) return;

      var allowed = ['image/jpeg', 'image/jpg', 'image/png'];
      if (allowed.indexOf(file.type) === -1) {
        alert('Format file harus JPG, JPEG, atau PNG.');
        fotoInput.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file maksimal 2 MB.');
        fotoInput.value = '';
        return;
      }

      var reader = new FileReader();
      reader.onload = function (ev) {
        fotoPreview.src = ev.target.result;
        fotoPreview.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    });
  }

  /* ---------- Validasi Bootstrap client-side (form-validated) ---------- */
  document.querySelectorAll('.form-validated').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });

  /* ---------- Modul Penyewaan: tampilkan harga & hitung total otomatis ---------- */
  var selectKendaraan = document.getElementById('id_kendaraan');
  var hargaSewaInfo = document.getElementById('hargaSewaInfo');
  var tglSewaInput = document.getElementById('tanggal_sewa');
  var tglKembaliInput = document.getElementById('tanggal_rencana_kembali');
  var totalHargaInfo = document.getElementById('totalHargaInfo');

  function hitungTotalPenyewaan() {
    if (!selectKendaraan || !tglSewaInput || !tglKembaliInput || !totalHargaInfo) return;

    var opt = selectKendaraan.options[selectKendaraan.selectedIndex];
    var harga = opt ? parseFloat(opt.getAttribute('data-harga') || 0) : 0;

    if (hargaSewaInfo) {
      hargaSewaInfo.textContent = harga
        ? 'Rp ' + harga.toLocaleString('id-ID') + ' / hari'
        : '-';
    }

    var tglSewa = tglSewaInput.value;
    var tglKembali = tglKembaliInput.value;

    if (harga && tglSewa && tglKembali) {
      var d1 = new Date(tglSewa);
      var d2 = new Date(tglKembali);
      var selisihMs = d2 - d1;
      var hari = Math.round(selisihMs / (1000 * 60 * 60 * 24));
      if (hari < 1) hari = 1;
      var total = harga * hari;
      totalHargaInfo.textContent = 'Rp ' + total.toLocaleString('id-ID') + ' (' + hari + ' hari)';
    } else {
      totalHargaInfo.textContent = '-';
    }
  }

  if (selectKendaraan) selectKendaraan.addEventListener('change', hitungTotalPenyewaan);
  if (tglSewaInput) tglSewaInput.addEventListener('change', hitungTotalPenyewaan);
  if (tglKembaliInput) tglKembaliInput.addEventListener('change', hitungTotalPenyewaan);
  hitungTotalPenyewaan();

  /* ---------- Modul Pengembalian: hitung keterlambatan & denda otomatis ---------- */
  var selectPenyewaan = document.getElementById('id_penyewaan');
  var tglKembaliAktual = document.getElementById('tanggal_kembali_aktual');
  var infoKeterlambatan = document.getElementById('infoKeterlambatan');
  var infoDenda = document.getElementById('infoDenda');
  var infoTotalBayar = document.getElementById('infoTotalBayar');
  var DENDA_PER_HARI = 100000;

  function hitungDenda() {
    if (!selectPenyewaan || !tglKembaliAktual) return;
    var opt = selectPenyewaan.options[selectPenyewaan.selectedIndex];
    if (!opt || !opt.value) return;

    var tglRencana = opt.getAttribute('data-rencana');
    var totalHarga = parseFloat(opt.getAttribute('data-total') || 0);
    var aktual = tglKembaliAktual.value;

    if (!tglRencana || !aktual) return;

    var d1 = new Date(tglRencana);
    var d2 = new Date(aktual);
    var selisihMs = d2 - d1;
    var telat = Math.ceil(selisihMs / (1000 * 60 * 60 * 24));
    if (telat < 0) telat = 0;

    var denda = telat * DENDA_PER_HARI;
    var totalBayar = totalHarga + denda;

    if (infoKeterlambatan) infoKeterlambatan.textContent = telat + ' hari';
    if (infoDenda) infoDenda.textContent = 'Rp ' + denda.toLocaleString('id-ID');
    if (infoTotalBayar) infoTotalBayar.textContent = 'Rp ' + totalBayar.toLocaleString('id-ID');
  }

  if (selectPenyewaan) selectPenyewaan.addEventListener('change', hitungDenda);
  if (tglKembaliAktual) tglKembaliAktual.addEventListener('change', hitungDenda);
  hitungDenda();
});
