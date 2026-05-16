<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$email = $email ?? '';
$pendingNotice = $pendingNotice ?? (string)($_GET['pending'] ?? '');

require_once $basePath . '/layout/header.php';
?>

<div class="main-layout" aria-label="Login Rental Motor Abil">
    <div class="brand-panel-new">
        <div class="brand-content-new">
            <h1 class="brand-top">RENTAL</h1>
            <h1 class="brand-bottom">MOTOR ABIL</h1>
        </div>
    </div>

    <div class="auth-panel-new">
        <div class="login-box-new card-v2" role="region" aria-label="Form Login">
            <h2>Welcome Back</h2>
            <p class="sub">Masuk untuk melanjutkan ke dashboard</p>

            <?php if ($pendingNotice === '1'): ?>
                <div class="alert-new info">Pendaftaran berhasil. Silakan tunggu persetujuan admin sebelum bisa login.</div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert-new danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form-new" method="post" id="loginFormNew" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="field-new">
                    <label for="loginEmailNew">Email</label>
                    <input id="loginEmailNew" name="email" type="email" placeholder="Masukan email" value="<?= htmlspecialchars($email) ?>" autocomplete="username">
                </div>

                <div class="field-new">
                    <label for="loginPasswordNew">Password</label>
                    <div class="password-wrap-new">
                        <input id="loginPasswordNew" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password">
                        <button class="password-toggle" type="button" id="toggleLoginPasswordNew" aria-label="Tampilkan password">👁️</button>
                    </div>
                </div>

                <div class="row-new">
                    <label class="remember-new">
                        <input type="checkbox" id="rememberNew">
                        <span>Ingat saya</span>
                    </label>
                    <a class="link-new" href="#">Lupa password?</a>
                </div>

                <button class="btn-new btn-primary-new button-login" type="submit">Masuk</button>

                <div class="divider-new" aria-hidden="true"><span>atau</span></div>

                <a class="btn-new btn-secondary-new button-register" href="/pegi/register.php">Daftar</a>
            </form>

            <div class="foot-new">© <?= date('Y') ?> Rental Motor Abil. All rights reserved.</div>
        </div>
    </div>
</div>

<script>
(() => {
  const form = document.getElementById('loginFormNew');
  const user = document.getElementById('loginEmailNew');
  const pwd = document.getElementById('loginPasswordNew');
  const toggle = document.getElementById('toggleLoginPasswordNew');
  const remember = document.getElementById('rememberNew');

  if (toggle instanceof HTMLButtonElement && pwd instanceof HTMLInputElement) {
    toggle.addEventListener('click', () => {
      const show = pwd.type === 'password';
      pwd.type = show ? 'text' : 'password';
      toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  }

  if (remember instanceof HTMLInputElement && user instanceof HTMLInputElement) {
    const saved = localStorage.getItem('rma:remember');
    if (saved) {
      user.value = saved;
      remember.checked = true;
    }
    remember.addEventListener('change', () => {
      if (remember.checked) localStorage.setItem('rma:remember', user.value.trim());
      else localStorage.removeItem('rma:remember');
    });
    user.addEventListener('input', () => {
      if (remember.checked) localStorage.setItem('rma:remember', user.value.trim());
    });
  }

  if (form instanceof HTMLFormElement) {
    form.addEventListener('submit', (e) => {
      const u = (user instanceof HTMLInputElement ? user.value : '').trim();
      const p = (pwd instanceof HTMLInputElement ? pwd.value : '').trim();
      if (!u || !p) {
        e.preventDefault();
        alert('Email dan Password wajib diisi.');
        if (!u && user instanceof HTMLInputElement) user.focus();
        else if (pwd instanceof HTMLInputElement) pwd.focus();
      }
    });
  }
})();
</script>

<?php require_once $basePath . '/layout/footer.php'; ?>
