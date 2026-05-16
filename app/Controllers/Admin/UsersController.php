<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

final class UsersController
{
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
    }

    public function handle(): void
    {
        require_once $this->basePath . '/config/db.php';
        require_once $this->basePath . '/lib/auth.php';
        require_once $this->basePath . '/lib/csrf.php';

        require_role('admin');
        db_ensure_users_approval_schema();
        db_ensure_users_wa_schema();

        $admin = current_user();
        $adminId = (int)($admin['id'] ?? 0);

        $errors = [];
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $action = (string)($_POST['action'] ?? '');
                if ($action === 'change_my_password') {
                    $currentPassword = (string)($_POST['current_password'] ?? '');
                    $newPassword = (string)($_POST['new_password'] ?? '');
                    $newPasswordConfirm = (string)($_POST['new_password_confirm'] ?? '');

                    if ($currentPassword === '') {
                        $errors[] = 'Password lama wajib diisi.';
                    }
                    if (strlen($newPassword) < 6) {
                        $errors[] = 'Password baru minimal 6 karakter.';
                    }
                    if ($newPassword !== $newPasswordConfirm) {
                        $errors[] = 'Konfirmasi password baru tidak sama.';
                    }

                    if (!$errors) {
                        $stmt = db()->prepare("SELECT password_hash FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
                        $stmt->bind_param('i', $adminId);
                        $stmt->execute();
                        $row = $stmt->get_result()->fetch_assoc();
                        if (!$row || !password_verify($currentPassword, (string)($row['password_hash'] ?? ''))) {
                            $errors[] = 'Password lama salah.';
                        } else {
                            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                            $stmtUp = db()->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'admin'");
                            $stmtUp->bind_param('si', $hash, $adminId);
                            $stmtUp->execute();
                            $success = 'Password berhasil diubah.';
                        }
                    }
                } else {
                    $userId = (int)($_POST['user_id'] ?? 0);
                    if ($userId <= 0) {
                        $errors[] = 'User tidak valid.';
                    }
                    if ($userId === $adminId && in_array($action, ['deactivate', 'delete'], true)) {
                        $errors[] = 'Tidak bisa melakukan aksi ini pada akun sendiri.';
                    }

                    if (!$errors) {
                        $stmtCheck = db()->prepare("SELECT id, role, status FROM users WHERE id = ? LIMIT 1");
                        $stmtCheck->bind_param('i', $userId);
                        $stmtCheck->execute();
                        $row = $stmtCheck->get_result()->fetch_assoc();
                        if (!$row || (string)($row['role'] ?? '') !== 'employee') {
                            $errors[] = 'User tidak ditemukan.';
                        } else {
                            if ($action === 'approve') {
                                $stmt = db()->prepare("UPDATE users SET status = 'active', approved_at = NOW(), approved_by = ?, rejected_at = NULL, rejected_by = NULL WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('ii', $adminId, $userId);
                                $stmt->execute();
                                $success = 'User berhasil disetujui.';
                            } elseif ($action === 'reject') {
                                $stmt = db()->prepare("UPDATE users SET status = 'rejected', rejected_at = NOW(), rejected_by = ?, approved_at = NULL, approved_by = NULL WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('ii', $adminId, $userId);
                                $stmt->execute();
                                $success = 'User berhasil ditolak.';
                            } elseif ($action === 'deactivate') {
                                $stmt = db()->prepare("UPDATE users SET status = 'inactive' WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('i', $userId);
                                $stmt->execute();
                                $success = 'User berhasil dinonaktifkan.';
                            } elseif ($action === 'activate') {
                                $stmt = db()->prepare("UPDATE users
                                                       SET status = 'active',
                                                           approved_at = COALESCE(approved_at, NOW()),
                                                           approved_by = COALESCE(approved_by, ?),
                                                           rejected_at = NULL,
                                                           rejected_by = NULL
                                                       WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('ii', $adminId, $userId);
                                $stmt->execute();
                                $success = 'User berhasil diaktifkan.';
                            } elseif ($action === 'reset_password') {
                                $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
                                $pwd = '';
                                for ($i = 0; $i < 10; $i++) {
                                    $pwd .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                                }
                                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                                $stmt = db()->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('si', $hash, $userId);
                                $stmt->execute();
                                $success = 'Password baru: ' . $pwd;
                            } elseif ($action === 'delete') {
                                $stmt = db()->prepare("DELETE FROM users WHERE id = ? AND role = 'employee'");
                                $stmt->bind_param('i', $userId);
                                $stmt->execute();
                                $success = 'User berhasil dihapus.';
                            } else {
                                $errors[] = 'Aksi tidak dikenali.';
                            }
                        }
                    }
                }
            }
        }

        $where = "role = 'employee'";
        $types = '';
        $params = [];

        $sql = "SELECT id, name, email, wa_number, status, created_at, approved_at, approved_by, rejected_at, rejected_by
                FROM users
                WHERE $where
                ORDER BY created_at DESC, id DESC
                LIMIT 300";
        $stmt = db()->prepare($sql);
        stmt_bind($stmt, $types, $params);
        $stmt->execute();
        $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/admin/users.php';
    }
}
