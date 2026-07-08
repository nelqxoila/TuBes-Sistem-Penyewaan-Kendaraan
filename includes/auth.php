<?php
/**
 * includes/auth.php
 * Menangani session login, proteksi halaman, dan pembatasan role.
 * File ini WAJIB di-include setelah config/database.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Pastikan user sudah login. Jika belum, redirect ke halaman login.
 */
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

/**
 * Pastikan user login DAN memiliki salah satu role yang diizinkan.
 * @param string|array $roles
 */
function requireRole($roles): void
{
    requireLogin();
    $roles = (array) $roles;
    if (!in_array($_SESSION['role'], $roles, true)) {
        setFlash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit;
    }
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Cek apakah user yang login memiliki role admin */
function isAdmin(): bool
{
    return ($_SESSION['role'] ?? null) === 'admin';
}

function isPetugas(): bool
{
    return ($_SESSION['role'] ?? null) === 'petugas';
}

function currentUser(): array
{
    return [
        'id'       => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'nama'     => $_SESSION['nama_lengkap'] ?? null,
        'role'     => $_SESSION['role'] ?? null,
    ];
}

/* =========================================================================
 * FITUR "INGAT SAYA" (REMEMBER ME) MENGGUNAKAN COOKIE
 * -------------------------------------------------------------------------
 * Selain Session (untuk status login selama browser terbuka), aplikasi ini
 * juga menggunakan Cookie sungguhan agar user tetap login walau browser
 * ditutup dan dibuka kembali (mirip fitur "Ingat Saya" pada umumnya).
 *
 * Cookie TIDAK menyimpan password, hanya token acak (selector:validator)
 * yang divalidasi terhadap hash tersimpan di kolom remember_token pada
 * tabel users, mengikuti pola "selector-validator" yang umum dipakai
 * untuk keamanan fitur remember-me.
 * ========================================================================= */

const REMEMBER_COOKIE_NAME = 'remember_me';
const REMEMBER_COOKIE_DAYS = 30;

/** Buat & simpan token "Ingat Saya" baru, lalu kirim sebagai cookie ke browser. */
function createRememberMeToken(PDO $pdo, int $userId): void
{
    $selector  = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expiresAt = time() + (REMEMBER_COOKIE_DAYS * 24 * 60 * 60);

    $stmt = $pdo->prepare(
        'UPDATE users SET remember_selector = ?, remember_token = ?, remember_expires = ? WHERE id_user = ?'
    );
    $stmt->execute([$selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expiresAt), $userId]);

    setcookie(REMEMBER_COOKIE_NAME, $selector . ':' . $validator, [
        'expires'  => $expiresAt,
        'path'     => BASE_URL,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Hapus cookie & token "Ingat Saya" (dipanggil saat logout). */
function clearRememberMeToken(PDO $pdo, ?int $userId): void
{
    if ($userId) {
        $stmt = $pdo->prepare(
            'UPDATE users SET remember_selector = NULL, remember_token = NULL, remember_expires = NULL WHERE id_user = ?'
        );
        $stmt->execute([$userId]);
    }
    setcookie(REMEMBER_COOKIE_NAME, '', ['expires' => time() - 3600, 'path' => BASE_URL]);
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

/**
 * Jika session sudah tidak ada tapi cookie "Ingat Saya" valid ditemukan,
 * login-kan user secara otomatis. Dipanggil sekali di bawah ini setiap
 * halaman yang meng-include auth.php.
 */
function tryRememberMeLogin(PDO $pdo): void
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
        return;
    }

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME], 2);
    if (count($parts) !== 2) {
        return;
    }
    [$selector, $validator] = $parts;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE remember_selector = ? LIMIT 1');
    $stmt->execute([$selector]);
    $user = $stmt->fetch();

    if (!$user || empty($user['remember_token']) || empty($user['remember_expires'])) {
        return;
    }
    if (strtotime($user['remember_expires']) < time()) {
        return;
    }
    if (!hash_equals($user['remember_token'], hash('sha256', $validator))) {
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = (int) $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama']     = $user['nama_lengkap'];
    $_SESSION['role']     = $user['role'];

    // Rotasi token setiap kali dipakai, agar cookie lama otomatis tidak valid lagi.
    createRememberMeToken($pdo, (int) $user['id_user']);
}

if (isset($pdo) && $pdo instanceof PDO) {
    tryRememberMeLogin($pdo);
}
