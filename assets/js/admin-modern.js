(() => {
  'use strict';

  const root = document.documentElement;
  const kurangiGerak = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Tema */
  const ikonTema = () => document.querySelectorAll('[data-admin-theme-toggle]').forEach((btn) => {
    const gelap = root.dataset.theme === 'dark';
    const i = btn.querySelector('i');
    if (i) i.className = gelap ? 'fa fa-sun-o' : 'fa fa-moon-o';
    btn.setAttribute('aria-label', gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
  });
  ikonTema();

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-admin-theme-toggle]')) {
      e.preventDefault();
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      localStorage.setItem('pemira-theme', root.dataset.theme);
      ikonTema();
      document.dispatchEvent(new CustomEvent('temaganti', { bubbles: true }));
      return;
    }

    const pw = e.target.closest('[data-pw-toggle]');
    if (pw) {
      const input = pw.closest('.pw-wrap').querySelector('input');
      const lihat = input.type === 'password';
      input.type = lihat ? 'text' : 'password';
      pw.querySelector('i').className = lihat ? 'fa fa-eye-slash' : 'fa fa-eye';
      pw.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Lihat password');
      return;
    }

    /* Isi dialog reset dengan peserta yang dipilih */
    const reset = e.target.closest('[data-reset-nis]');
    if (reset) {
      const m = document.getElementById('modalReset');
      m.querySelector('[data-reset-isi="nama"]').textContent = reset.dataset.resetNama;
      m.querySelector('[data-reset-isi="nis"]').textContent = reset.dataset.resetNis;
      m.querySelector('[data-reset-isi="org"]').textContent = reset.dataset.resetOrgLabel || '';
      m.querySelector('[data-reset-input]').value = reset.dataset.resetNis;
      const areaInput = m.querySelector('[data-reset-area-input]');
      if (areaInput) areaInput.value = reset.dataset.resetArea || 'bem';
      m.querySelector('textarea').value = '';
      return;
    }

    /* Isi dialog hapus admin dengan akun yang dipilih */
    const hapusAdm = e.target.closest('[data-hapus-admin-id]');
    if (hapusAdm) {
      const m = document.getElementById('modalHapusAdmin');
      m.querySelector('[data-hapus-admin-isi="nama"]').textContent = hapusAdm.dataset.hapusAdminNama;
      m.querySelector('[data-hapus-admin-isi="user"]').textContent = hapusAdm.dataset.hapusAdminUser;
      m.querySelector('[data-hapus-admin-input]').value = hapusAdm.dataset.hapusAdminId;
      m.querySelector('input[name="password_admin"]').value = '';
      return;
    }

    /* Konfirmasi sebelum hapus / keluar */
    const yakin = e.target.closest('a[data-yakin]');
    if (yakin) {
      e.preventDefault();
      const m = document.getElementById('modalYakin');
      m.querySelector('[data-yakin-judul]').textContent = yakin.dataset.yakin;
      m.querySelector('[data-yakin-isi]').textContent = yakin.dataset.yakinTeks;
      const ok = m.querySelector('[data-yakin-ok]');
      ok.textContent = yakin.dataset.yakinTombol;
      m.querySelector('[data-yakin-form]').action = yakin.href;
      window.jQuery(m).modal('show');
    }
  });

  /* Pratinjau foto kandidat */
  document.addEventListener('change', (e) => {
    const f = e.target.closest('input[type="file"][data-preview-target]');
    if (!f || !f.files[0]) return;
    const img = document.querySelector(f.dataset.previewTarget);
    if (img) img.src = URL.createObjectURL(f.files[0]);
  });

  /* Pantauan: maskot terisi warna mengikuti partisipasi */
  const pantau = document.querySelector('[data-pantau]');
  if (!pantau) return;

  const q = (n) => pantau.querySelector(`[data-pantau-${n}]`);
  let data = JSON.parse(pantau.dataset.awal);

  const bicara = (teks) => { q('balon').textContent = teks; };
  const gambar = (persen) => {
    // gambar maskot punya ruang kosong 5.5% di atas dan 2.5% di bawah
    const atas = 5.5 + (1 - persen / 100) * 92;
    q('warna').style.clipPath = `inset(${atas}% 0 0 0)`;
    q('garis').style.top = atas + '%';
    q('persen').textContent = String(persen).replace('.', ',') + '%';
  };

  const tampil = () => {
    gambar(data.persen);
    q('sudah').textContent = data.sudah;
    q('total').textContent = data.total;
    const daftar = q('orgs');
    if (!daftar || !Array.isArray(data.orgs)) return;
    data.orgs.forEach((o) => {
      const a = [...daftar.querySelectorAll('[data-org]')].find((el) => el.dataset.org === o.id);
      if (!a) return;
      a.querySelector('.kelas-bar__jalur span').style.width = o.persen + '%';
      a.querySelector('.kelas-bar__angka').textContent = `${o.sudah} / ${o.total}`;
      daftar.append(a.parentElement);
    });
  };

  const ringkasan = () => {
    const r = Array.isArray(data.orgs) ? data.orgs[0] : null;
    const sisa = Math.max(0, data.total - data.sudah);
    const isi = [];
    if (data.total) isi.push(sisa ? `Tinggal ${sisa} pemilih BEM lagi yang belum mencoblos.` : 'Semua pemilih BEM sudah mencoblos!');
    if (r && r.total > 0) isi.push(`Partisipasi terendah: ${r.nama}, baru ${r.persen}% (${r.sudah}/${r.total}).`);
    isi.push('Angka di halaman ini diperbarui sendiri tiap 10 detik.');
    return isi;
  };
  let ke = 0;
  q('maskot').addEventListener('click', () => {
    const r = ringkasan();
    bicara(r[ke++ % r.length]);
  });

  if (kurangiGerak) tampil();
  else {
    gambar(0);
    requestAnimationFrame(() => requestAnimationFrame(tampil));
  }

  const segarkan = async () => {
    if (document.hidden) return;
    try {
      const res = await fetch('./live.php', { cache: 'no-store' });
      if (res.status === 401) { location.href = './'; return; }
      if (!res.ok) throw new Error(res.status);
      const baru = await res.json();
      const tambah = baru.sudah - data.sudah;
      data = baru;
      tampil();
      if (tambah > 0) bicara(`${tambah} suara baru masuk.`);
      else if (tambah < 0) bicara(`${-tambah} suara baru saja direset.`);
      q('waktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + '.';
    } catch {
      q('waktu').textContent = 'Gagal memperbarui, mencoba lagi.';
    }
  };
  setInterval(segarkan, 10000);
  document.addEventListener('visibilitychange', segarkan);
})();
