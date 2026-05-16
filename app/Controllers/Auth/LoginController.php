<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

final class LoginController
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

        db_ensure_users_approval_schema();

        if (is_logged_in()) {
            header('Location: /pegi/index.php');
            exit;
        }

        $errors = [];
        $email = '';
        $pendingNotice = (string)($_GET['pending'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $email = trim((string)($_POST['email'] ?? ''));
                $password = (string)($_POST['password'] ?? '');

                if ($email === '') {
                    $errors[] = 'Email wajib diisi.';
                }
                if ($password === '') {
                    $errors[] = 'Password wajib diisi.';
                }

                if (!$errors) {
                    $isValidEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
                    if (!$isValidEmail) {
                        $errors[] = 'Email tidak valid.';
                    } else {
                        $emailLower = strtolower($email);
                        $allowedDomains = ['@rentalmotorabil.com', '@rentalmotorabil.id'];
                        $allowed = false;
                        foreach ($allowedDomains as $d) {
                            if (str_ends_with($emailLower, $d)) {
                                $allowed = true;
                                break;
                            }
                        }
                        if (!$allowed) {
                            $errors[] = 'Gunakan email resmi perusahaan';
                        }
                    }
                }

                if (!$errors) {
                    $stmt = db()->prepare('SELECT id, password_hash, status FROM users WHERE email = ? LIMIT 1');
                    $stmt->bind_param('s', $email);
                    $stmt->execute();
                    $row = $stmt->get_result()->fetch_assoc();

                    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
                        $errors[] = 'Email atau password salah.';
                    } else {
                        $status = (string)($row['status'] ?? 'active');
                        if ($status !== 'active') {
                            if ($status === 'pending') {
                                $errors[] = 'Akun belum disetujui admin.';
                            } elseif ($status === 'inactive') {
                                $errors[] = 'Akun dinonaktifkan admin.';
                            } elseif ($status === 'rejected') {
                                $errors[] = 'Akun ditolak admin.';
                            } else {
                                $errors[] = 'Akun belum disetujui admin.';
                            }
                        } else {
                            login_user_by_id((int)$row['id']);
                            header('Location: /pegi/index.php');
                            exit;
                        }
                    }
                }
            }
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/auth/login.php';
    }
}
