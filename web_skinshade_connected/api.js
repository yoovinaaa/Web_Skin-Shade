/* Skin&Shade — penghubung ke backend.
   Dimuat SETELAH script.js. Mengambil alih form login/daftar, menyimpan hasil analisis
   ke akun, dan mengganti tombol Masuk/Daftar menjadi nama + Keluar saat sudah login. */
(() => {
  // Alamat folder skinshade_api di XAMPP. Saat online, ganti ke URL hosting PHP-mu.
  const API_BASE = window.SKINSHADE_API || 'http://localhost/skinshade_api';
  const TOKEN_KEY = 'skinshadeToken';
  const USER_KEY = 'skinshadeUser';

  const getToken = () => { try { return localStorage.getItem(TOKEN_KEY); } catch (e) { return null; } };
  const getUser = () => { try { return JSON.parse(localStorage.getItem(USER_KEY) || 'null'); } catch (e) { return null; } };
  const setSession = (token, user) => {
    try { localStorage.setItem(TOKEN_KEY, token); localStorage.setItem(USER_KEY, JSON.stringify(user)); } catch (e) {}
  };
  const clearSession = () => {
    try { localStorage.removeItem(TOKEN_KEY); localStorage.removeItem(USER_KEY); } catch (e) {}
  };

  async function api(path, body) {
    const token = getToken();
    let res;
    try {
      res = await fetch(API_BASE + path, {
        method: body ? 'POST' : 'GET',
        headers: Object.assign({ 'Content-Type': 'application/json' }, token ? { Authorization: 'Bearer ' + token } : {}),
        body: body ? JSON.stringify(body) : undefined,
      });
    } catch (e) {
      throw new Error('Tidak dapat terhubung ke server. Coba lagi nanti.');
    }
    let data = {};
    try { data = await res.json(); } catch (e) {}
    if (!res.ok || !data.ok) {
      const err = new Error(data.error || 'Terjadi kesalahan. Coba lagi.');
      err.status = res.status;
      throw err;
    }
    return data;
  }

  // ---- Form (capture phase supaya handler prototipe di script.js tidak ikut jalan) ----
  function intercept(formId, handler) {
    const form = document.getElementById(formId);
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      e.stopImmediatePropagation();
      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      try { await handler(); } finally { if (btn) btn.disabled = false; }
    }, true);
  }

  intercept('login-form', async () => {
    const msg = document.getElementById('login-message');
    const email = document.getElementById('login-email').value.trim();
    const pass = document.getElementById('login-password').value;
    if (!email || !pass) { msg.textContent = 'Lengkapi email dan kata sandi terlebih dahulu.'; return; }
    msg.textContent = 'Memproses...';
    try {
      const d = await api('/login.php', { email, password: pass });
      setSession(d.token, d.user);
      msg.textContent = 'Berhasil masuk. Mengalihkan...';
      setTimeout(() => { window.location.href = 'index.html'; }, 700);
    } catch (err) { msg.textContent = err.message; }
  });

  intercept('register-form', async () => {
    const msg = document.getElementById('register-message');
    const name = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const pass = document.getElementById('reg-password').value;
    const confirm = document.getElementById('reg-confirm').value;
    if (!name || !email || !pass || !confirm) { msg.textContent = 'Lengkapi semua kolom terlebih dahulu.'; return; }
    if (pass.length < 8) { msg.textContent = 'Kata sandi minimal 8 karakter.'; return; }
    if (pass !== confirm) { msg.textContent = 'Konfirmasi kata sandi belum sama.'; return; }
    msg.textContent = 'Memproses...';
    try {
      const d = await api('/register.php', { name, email, password: pass, confirm_password: confirm });
      setSession(d.token, d.user);
      msg.textContent = 'Akun berhasil dibuat. Mengalihkan...';
      setTimeout(() => { window.location.href = 'index.html'; }, 900);
    } catch (err) { msg.textContent = err.message; }
  });

  // ---- Navbar: tampilkan nama + Keluar bila sudah login ----
  const user = getUser();
  const navAuth = document.querySelector('.nav-auth');
  if (navAuth && user && getToken()) {
    navAuth.textContent = '';
    const hello = document.createElement('span');
    hello.className = 'login-link';
    hello.textContent = 'Halo, ' + String(user.name || '').split(' ')[0];
    const out = document.createElement('a');
    out.className = 'btn btn-small';
    out.href = '#';
    out.textContent = 'Keluar';
    out.addEventListener('click', (e) => { e.preventDefault(); clearSession(); window.location.href = 'index.html'; });
    navAuth.append(hello, out);
  }

  // ---- Halaman hasil: simpan hasil ke akun (sekali per hasil) ----
  const resultNode = document.getElementById('result-content');
  if (resultNode) {
    let data = null;
    try { data = JSON.parse(sessionStorage.getItem('skinshadeResult') || 'null'); } catch (e) {}
    if (data && Array.isArray(data.answers) && data.answers.length === 10) {
      const note = document.createElement('p');
      note.className = 'small-note';
      if (!getToken()) {
        note.textContent = 'Masuk ke akunmu agar hasil analisis tersimpan di riwayat.';
        resultNode.appendChild(note);
      } else if (sessionStorage.getItem('skinshadeSynced') === data.createdAt) {
        note.textContent = 'Hasil ini sudah tersimpan di akunmu.';
        resultNode.appendChild(note);
      } else {
        api('/analysis.php', { answers: data.answers })
          .then((d) => {
            if (d.saved) sessionStorage.setItem('skinshadeSynced', data.createdAt);
            note.textContent = d.saved ? 'Hasil analisis tersimpan di akunmu.' : '';
          })
          .catch((err) => {
            note.textContent = err.status === 401
              ? 'Sesimu berakhir. Masuk lagi agar hasil bisa disimpan.'
              : 'Hasil belum tersimpan ke akun: ' + err.message;
            if (err.status === 401) clearSession();
          })
          .finally(() => { if (note.textContent) resultNode.appendChild(note); });
      }
    }
  }

  window.SkinShadeAPI = { api, getToken, getUser, clearSession };
})();
