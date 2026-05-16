<?php
declare(strict_types=1);

$basePath = $basePath ?? dirname(__DIR__, 3);
$errors = $errors ?? [];
$success = $success ?? null;
$users = $users ?? [];

require_once $basePath . '/layout/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="pm-page-title mb-0">Manajemen User</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars((string)$success) ?></div>
<?php endif; ?>

<div class="bg-white border rounded-3 p-3 mb-3">
    <div class="fw-semibold mb-2">Ganti Password Admin</div>
    <form method="post" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_my_password">
        <div class="col-md-4">
            <div class="form-floating">
                <input class="form-control" id="js-current-password" type="password" name="current_password" placeholder=" " required>
                <label for="js-current-password">Password Lama</label>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-floating">
                <input class="form-control" id="js-new-password" type="password" name="new_password" placeholder=" " required>
                <label for="js-new-password">Password Baru</label>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-floating">
                <input class="form-control" id="js-new-password-confirm" type="password" name="new_password_confirm" placeholder=" " required>
                <label for="js-new-password-confirm">Konfirmasi Password Baru</label>
            </div>
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit">Simpan Password</button>
        </div>
    </form>
</div>

<div class="bg-white border rounded-3 p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>WA</th>
                    <th>Status</th>
                    <th>Daftar</th>
                    <th style="width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$users): ?>
                <tr><td colspan="6" class="text-muted">Tidak ada data.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <?php
                        $rawStatus = (string)($u['status'] ?? '');
                        $statusLabel = 'Pending';
                        $statusBadge = 'bg-warning text-dark';
                        if ($rawStatus === 'active') {
                            $statusLabel = 'Aktif';
                            $statusBadge = 'bg-success text-white';
                        } elseif ($rawStatus === 'inactive') {
                            $statusLabel = 'Nonaktif';
                            $statusBadge = 'bg-secondary text-white';
                        } elseif ($rawStatus === 'rejected') {
                            $statusLabel = 'Ditolak';
                            $statusBadge = 'bg-danger text-white';
                        }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($u['name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($u['email'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($u['wa_number'] ?? '')) ?></td>
                        <td><span class="badge <?= $statusBadge ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                        <td><?= htmlspecialchars(fmt_datetime_dmy_hi((string)($u['created_at'] ?? ''))) ?></td>
                        <td>
                            <form method="post" class="d-flex flex-wrap gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)($u['id'] ?? 0) ?>">
                                    <input type="hidden" name="action" class="js-user-action" value="">
                                    <?php if (($u['status'] ?? '') === 'pending'): ?>
                                        <button class="btn btn-sm btn-success" type="button" data-action="approve" onclick="submitUserAction(this)">Setujui</button>
                                        <button class="btn btn-sm btn-outline-danger" type="button" data-action="reject" onclick="if(confirm('Tolak pendaftaran user ini?')) submitUserAction(this)">Tolak</button>
                                    <?php elseif (($u['status'] ?? '') === 'active'): ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-action="deactivate" onclick="if(confirm('Nonaktifkan user ini?')) submitUserAction(this)">Nonaktifkan</button>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-action="reset_password" onclick="if(confirm('Reset password user ini? Password baru akan ditampilkan sekali.')) submitUserAction(this)">Reset Password</button>
                                        <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" onclick="if(confirm('Hapus user ini permanen?')) submitUserAction(this)">Hapus</button>
                                    <?php elseif (($u['status'] ?? '') === 'inactive'): ?>
                                        <button class="btn btn-sm btn-success" type="button" data-action="activate" onclick="submitUserAction(this)">Aktifkan</button>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-action="reset_password" onclick="if(confirm('Reset password user ini? Password baru akan ditampilkan sekali.')) submitUserAction(this)">Reset Password</button>
                                        <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" onclick="if(confirm('Hapus user ini permanen?')) submitUserAction(this)">Hapus</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-success" type="button" data-action="activate" onclick="if(confirm('Aktifkan user ini?')) submitUserAction(this)">Aktifkan</button>
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-action="reset_password" onclick="if(confirm('Reset password user ini? Password baru akan ditampilkan sekali.')) submitUserAction(this)">Reset Password</button>
                                        <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" onclick="if(confirm('Hapus user ini permanen?')) submitUserAction(this)">Hapus</button>
                                    <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function submitUserAction(btn) {
  const form = btn.closest('form');
  if (!form) return;
  const actionInput = form.querySelector('.js-user-action');
  const action = btn.getAttribute('data-action');
  if (actionInput && action) {
    actionInput.value = action;
    form.submit();
  }
}
</script>
<?php require_once $basePath . '/layout/footer.php'; ?>
