<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

final class RegisterController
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
        db_ensure_users_wa_schema();

        if (is_logged_in()) {
            header('Location: /pegi/index.php');
            exit;
        }

        $errors = [];
        $values = [
            'name' => '',
            'email' => '',
            'wa_number' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Permintaan tidak valid.';
            } else {
                $values['name'] = trim((string)($_POST['name'] ?? ''));
                $values['email'] = trim((string)($_POST['email'] ?? ''));
                $values['wa_number'] = preg_replace('/\D+/', '', trim((string)($_POST['wa_number'] ?? ''))) ?? '';
                $password = (string)($_POST['password'] ?? '');
                $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

                if ($values['name'] === '') {
                    $errors[] = 'Nama wajib diisi.';
                }
                if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Email tidak valid.';
                }
                if (strlen($password) < 6) {
                    $errors[] = 'Password minimal 6 karakter.';
                }
                if ($password !== $passwordConfirm) {
                    $errors[] = 'Konfirmasi password tidak sama.';
                }
                if ($values['wa_number'] !== '' && strlen($values['wa_number']) < 8) {
                    $errors[] = 'Nomor WA tidak valid.';
                }

                if (!$errors) {
                    $role = 'employee';
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $status = 'pending';

                    try {
                        $wa = $values['wa_number'] !== '' ? $values['wa_number'] : null;
                        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role, wa_number, status) VALUES (?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('ssssss', $values['name'], $values['email'], $passwordHash, $role, $wa, $status);
                        $stmt->execute();

                        header('Location: /pegi/login.php?pending=1');
                        exit;
                    } catch (\mysqli_sql_exception $e) {
                        if ((int)$e->getCode() === 1062) {
                            $errors[] = 'Email atau Nomor WA sudah terdaftar.';
                        } else {
                            $errors[] = 'Gagal mendaftar. Coba lagi.';
                        }
                    }
                }
            }
        }

        $basePath = $this->basePath;
        require $this->basePath . '/app/Views/auth/register.php';
    }
}
