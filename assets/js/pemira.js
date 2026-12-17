(() => {
  'use strict';

  const root = document.documentElement;
  const kurangiGerak = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Tema terang / gelap */
  const labelTema = () => document.querySelectorAll('[data-theme-toggle]').forEach((b) =>
    b.setAttribute('aria-label', root.dataset.theme === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'));
  labelTema();
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-theme-toggle]')) return;
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('pemira-theme', root.dataset.theme);
    labelTema();
  });

  /* Maskot: menoleh ke kursor, melambai, dan bicara lewat balon */
  const maskot = document.querySelector('[data-maskot]');
  const balon = document.querySelector('[data-balon]');

  const bicara = (teks) => {
    if (!balon || balon.textContent.trim() === teks) return;
    balon.classList.remove('balon--salah', 'is-ganti');
    balon.textContent = teks;
    void balon.offsetWidth;
    balon.classList.add('is-ganti');
  };

  const gerak = (selektor, sudut, durasi) => {
    if (!maskot || kurangiGerak) return;
    maskot.querySelectorAll(selektor).forEach((el) =>
      el.animate(sudut.map((s) => ({ rotate: s + 'deg' })), { duration: durasi, easing: 'ease-in-out' }));
  };
  const lambai = (kali = 2) => gerak('.maskot__tangan', [0, ...Array(kali).fill([10, -8]).flat(), 0], 320 * kali + 200);
  const angguk = () => gerak('.maskot__kepala', [0, 3.5, 0], 260);
  const geleng = () => gerak('.maskot__kepala', [0, -4, 4, -3, 2, 0], 620);

  if (maskot) {
    const tips = JSON.parse(maskot.dataset.tips || '[]');
    let ke = 0;
    maskot.addEventListener('click', () => {
      lambai();
      if (tips.length) bicara(tips[ke++ % tips.length]);
    });

    if (!kurangiGerak && matchMedia('(pointer: fine)').matches) {
      let antre = false;
      addEventListener('pointermove', (e) => {
        if (antre) return;
        antre = true;
        requestAnimationFrame(() => {
          antre = false;
          const r = maskot.getBoundingClientRect();
          const dy = (e.clientY - (r.top + r.height * 0.15)) / innerHeight;
          const dx = (e.clientX - (r.left + r.width * 0.5)) / innerWidth;
          // wajah menghadap kanan: sudut positif = menunduk
          const sudut = Math.max(-3.5, Math.min(3.5, dy * 6 * (dx >= 0 ? 1 : 0.6) - (dx < 0 ? 1.2 : 0)));
          maskot.style.setProperty('--kepala', sudut.toFixed(2) + 'deg');
          maskot.style.setProperty('--tangan', (dx * -6).toFixed(2) + 'deg');
        });
      }, { passive: true });
    }

    if (document.querySelector('.balon--salah')) setTimeout(geleng, 250);
    else if (document.querySelector('[data-rayakan]')) setTimeout(() => lambai(4), 350);
  }

  /* Maskot memberi respons yang sama untuk setiap paslon supaya tetap netral */
  document.querySelectorAll('[data-paslon]').forEach((el) =>
    el.addEventListener('pointerenter', (e) => {
      if (e.pointerType !== 'mouse') return;
      bicara(`Kamu sedang melihat nomor ${el.dataset.paslon}. Baca misinya sampai habis, baru putuskan.`);
    }));

  /* Form NIM */
  const nim = document.getElementById('nim-input');
  if (nim) {
    nim.addEventListener('input', () => {
      nim.removeAttribute('aria-invalid');
      angguk();
      bicara('Cocokkan NIM dengan KTM-mu.');
    });
    const lahir = document.getElementById('lahir-input');
    if (lahir) {
      lahir.addEventListener('input', (ev) => {
        lahir.removeAttribute('aria-invalid');
        const diAkhir = lahir.selectionStart === lahir.value.length;
        // Garis dipasang otomatis, kecuali orang mengetik pemisah sendiri (5/6/2004) atau sedang menghapus
        const angka = lahir.value.replace(/\D/g, '').slice(0, 8);
        const rapi = /^\d*$|^\d{2}-\d*$|^\d{2}-\d{2}-\d*$/.test(lahir.value);
        if (rapi && diAkhir && !(ev.inputType || '').startsWith('delete')) {
          lahir.value = [angka.slice(0, 2), angka.slice(2, 4), angka.slice(4)].filter(Boolean).join('-');
        }
        angguk();
        bicara(angka.length < 2 ? 'Mulai dari tanggalnya.' : angka.length < 4 ? 'Sekarang bulannya.'
          : angka.length < 8 ? 'Terakhir, tahun lahirmu.' : 'Lengkap. Ayo masuk!');
      });
    }
    if (matchMedia('(pointer: fine)').matches) nim.focus();
  }

  const tandaiProses = (tombol, teks) => {
    const label = tombol.querySelector('[data-btn-label]');
    if (label) label.textContent = teks;
    const putar = document.createElement('span');
    putar.className = 'putar';
    tombol.prepend(putar);
    // ditunda supaya name/value tombol tetap ikut terkirim
    setTimeout(() => { tombol.disabled = true; }, 10);
  };
  document.querySelectorAll('form[data-loading-form]').forEach((form) =>
    form.addEventListener('submit', () => {
      const t = form.querySelector('[type="submit"]');
      tandaiProses(t, t.dataset.loadingText);
    }));
  // kembali lewat tombol Back: pulihkan tombol yang tadi dinonaktifkan
  addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

  /* Dialog */
  const dPilih = document.getElementById('voteConfirmDialog');
  const dBanding = document.getElementById('compareDialog');

  document.addEventListener('click', (e) => {
    const tutup = e.target.closest('[data-dialog-close]');
    if (tutup) return tutup.closest('dialog').close();
    if (e.target.closest('[data-compare-trigger]')) return dBanding.showModal();
    const t = e.target.closest('[data-vote-trigger]');
    if (!t || !dPilih) return;
    dPilih.querySelector('[data-confirm-id]').value = t.dataset.id;
    dPilih.querySelector('[data-confirm-nama]').textContent = t.dataset.nama;
    dPilih.querySelector('[data-confirm-nomor]').textContent = t.dataset.nomor;
    dPilih.querySelector('[data-confirm-foto]').src = t.dataset.foto;
    if (dBanding && dBanding.open) dBanding.close();
    dPilih.showModal();
  });

  // Safari belum mendukung closedby="any"
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    document.querySelectorAll('dialog').forEach((d) =>
      d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));
  }

  /* Tahan untuk mencelup tinta, lalu suara terkirim */
  const tahan = document.querySelector('[data-tahan]');
  if (tahan) {
    const form = tahan.form;
    const info = form.querySelector('[data-tahan-info]');
    const celup = document.querySelector('.celup');
    const LAMA = 1300;
    let mulai = 0, bingkai = 0, terkirim = false, terakhirTahan = 0;

    const isi = (p) => {
      tahan.style.setProperty('--isi', p);
      celup.style.setProperty('--isi', p);
    };
    const kirim = () => {
      if (terkirim) return;
      terkirim = true;
      cancelAnimationFrame(bingkai);
      isi(1);
      if (navigator.vibrate) navigator.vibrate(40);
      info.textContent = 'Menyimpan suaramu...';
      form.requestSubmit(tahan);
      tandaiProses(tahan, 'Mengirim suara...');
    };
    const langkah = (kini) => {
      const p = Math.min((kini - mulai) / LAMA, 1);
      isi(p);
      if (p >= 1) kirim(); else bingkai = requestAnimationFrame(langkah);
    };
    const tekan = () => {
      if (mulai || terkirim) return;
      mulai = performance.now();
      info.textContent = 'Tahan terus...';
      bingkai = requestAnimationFrame(langkah);
    };
    const lepas = () => {
      if (!mulai || terkirim) return;
      cancelAnimationFrame(bingkai);
      mulai = 0;
      terakhirTahan = performance.now();
      isi(0);
      info.textContent = 'Belum terkirim. Tahan sampai kelingking bertinta penuh.';
    };

    tahan.addEventListener('pointerdown', (e) => {
      if (e.button !== 0) return;
      tahan.setPointerCapture(e.pointerId);
      tekan();
    });
    ['pointerup', 'pointercancel', 'blur'].forEach((n) => tahan.addEventListener(n, lepas));
    tahan.addEventListener('contextmenu', (e) => e.preventDefault());
    tahan.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      e.preventDefault();
      tekan();
    });
    tahan.addEventListener('keyup', (e) => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      e.preventDefault();
      lepas();
    });
    tahan.addEventListener('click', (e) => {
      if (terkirim) return;
      e.preventDefault();
      // Pembaca layar mengirim klik tanpa penunjuk, jadi tidak bisa menahan tombol
      if (e.detail === 0 && !mulai && performance.now() - terakhirTahan > 400) kirim();
    });
    dPilih.addEventListener('close', () => {
      lepas();
      info.textContent = 'Tekan dan tahan sampai kelingking bertinta.';
    });
  }

  /* Angka partisipasi */
  document.querySelectorAll('[data-countup]').forEach((el) => {
    const target = Number(el.dataset.countup) || 0;
    if (kurangiGerak || !target) return;
    const t0 = performance.now();
    const tik = (t) => {
      const p = Math.min((t - t0) / 700, 1);
      el.textContent = Math.round(target * (1 - (1 - p) ** 3));
      if (p < 1) requestAnimationFrame(tik);
    };
    requestAnimationFrame(tik);
  });
})();
