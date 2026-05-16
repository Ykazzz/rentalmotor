<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$values = $values ?? ['name' => '', 'email' => '', 'wa_number' => ''];

require_once $basePath . '/layout/header.php';
?>

<div class="main-layout" aria-label="Daftar Rental Motor Abil">
    <div class="brand-panel-new">
        <div class="brand-content-new">
            <h1 class="brand-top">RENTAL</h1>
            <h1 class="brand-bottom">MOTOR ABIL</h1>
        </div>
    </div>

    <div class="auth-panel-new">
        <div class="login-box-new card-v2" role="region" aria-label="Form Daftar">
            <h2>Daftar</h2>
            <p class="sub">Buat akun untuk melanjutkan ke dashboard</p>

            <?php if ($errors): ?>
                <div class="alert-new danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form-new" method="post" id="registerFormNew" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="field-new">
                    <label for="registerNameNew">Nama</label>
                    <input id="registerNameNew" name="name" type="text" placeholder="Masukkan nama" value="<?= htmlspecialchars((string)($values['name'] ?? '')) ?>" autocomplete="name">
                </div>

                <div class="field-new">
                    <label for="registerEmailNew">Email</label>
                    <input id="registerEmailNew" name="email" type="email" placeholder="Masukkan email" value="<?= htmlspecialchars((string)($values['email'] ?? '')) ?>" autocomplete="email">
                </div>

                <div class="field-new">
                    <label for="registerWaNew">Nomor WA (untuk karyawan)</label>
                    <input id="registerWaNew" name="wa_number" type="text" placeholder="contoh: 62812xxxxxxx" value="<?= htmlspecialchars((string)($values['wa_number'] ?? '')) ?>" autocomplete="tel">
                </div>

                <div class="field-new">
                    <label for="registerPassNew">Password</label>
                    <div class="password-wrap-new">
                        <input id="registerPassNew" name="password" type="password" placeholder="Buat password" autocomplete="new-password">
                        <button class="password-toggle" type="button" id="toggleRegisterPasswordNew" aria-label="Tampilkan password">👁️</button>
                    </div>
                </div>

                <div class="field-new">
                    <label for="registerPass2New">Konfirmasi Password</label>
                    <input id="registerPass2New" name="password_confirm" type="password" placeholder="Ulangi password" autocomplete="new-password">
                </div>

                <button class="btn-new btn-primary-new button-login" type="submit">Daftar</button>

                <div class="divider-new" aria-hidden="true"><span>atau</span></div>

                <a class="btn-new btn-secondary-new button-register" href="/pegi/login.php">Masuk</a>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
  const form = document.getElementById('registerFormNew');
  const nameEl = document.getElementById('registerNameNew');
  const emailEl = document.getElementById('registerEmailNew');
  const waEl = document.getElementById('registerWaNew');
  const pass1 = document.getElementById('registerPassNew');
  const pass2 = document.getElementById('registerPass2New');
  const toggle = document.getElementById('toggleRegisterPasswordNew');

  if (toggle instanceof HTMLButtonElement && pass1 instanceof HTMLInputElement) {
    toggle.addEventListener('click', () => {
      const show = pass1.type === 'password';
      pass1.type = show ? 'text' : 'password';
      toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  }

  if (form instanceof HTMLFormElement) {
    form.addEventListener('submit', (e) => {
      const n = (nameEl instanceof HTMLInputElement ? nameEl.value : '').trim();
      const em = (emailEl instanceof HTMLInputElement ? emailEl.value : '').trim();
      const wa = (waEl instanceof HTMLInputElement ? waEl.value : '').trim();
      const p1 = (pass1 instanceof HTMLInputElement ? pass1.value : '').trim();
      const p2 = (pass2 instanceof HTMLInputElement ? pass2.value : '').trim();

      if (!n || !em || !wa || !p1 || !p2 || p1 !== p2) {
        e.preventDefault();
        if (!n && nameEl instanceof HTMLInputElement) nameEl.focus();
        else if (!em && emailEl instanceof HTMLInputElement) emailEl.focus();
        else if (!wa && waEl instanceof HTMLInputElement) waEl.focus();
        else if (!p1 && pass1 instanceof HTMLInputElement) pass1.focus();
        else if (pass2 instanceof HTMLInputElement) pass2.focus();
        alert('Lengkapi semua field dan pastikan konfirmasi password sama.');
      }
    });
  }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
