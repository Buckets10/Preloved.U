<!-- Daftar akun -->
<dialog id="dialog-daftar" aria-labelledby="judul-daftar">
  <form id="form-daftar" class="dialog-body">
    <h2 id="judul-daftar">Buat Akun</h2>
    <p class="detail-meta">Daftar dulu sebelum bisa login.</p>
    <label for="daftar-nama">Nama</label>
    <input type="text" id="daftar-nama" required>
    <label for="daftar-email">Email kampus</label>
    <input type="email" id="daftar-email" required>
    <label for="daftar-password">Password (min. 6 karakter)</label>
    <input type="password" id="daftar-password" required>
    <p class="form-error" id="daftar-error" role="alert"></p>
    <div class="dialog-actions">
      <button type="submit" class="btn btn-primary">Daftar</button>
      <button type="button" class="btn btn-ghost" data-close>Batal</button>
    </div>
    <p class="detail-meta">Sudah punya akun? <button type="button" class="btn-link" id="ke-login">Login</button></p>
  </form>
</dialog>

<!-- Login -->
<dialog id="dialog-login" aria-labelledby="judul-login">
  <form id="form-login" class="dialog-body">
    <h2 id="judul-login">Login</h2>
    <p class="detail-meta" id="login-info">Masuk sebagai pembeli.</p>
    <label for="login-email">Email kampus</label>
    <input type="email" id="login-email" required>
    <label for="login-password">Password</label>
    <input type="password" id="login-password" required>
    <p class="form-error" id="login-error" role="alert"></p>
    <div class="dialog-actions">
      <button type="submit" class="btn btn-primary">Masuk</button>
      <button type="button" class="btn btn-ghost" data-close>Batal</button>
    </div>
    <p class="detail-meta">Belum punya akun? <button type="button" class="btn-link" id="ke-daftar">Daftar di sini</button></p>
  </form>
</dialog>
