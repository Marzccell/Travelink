<?php
declare(strict_types=1);

function requireCustomer(?array $user, string $returnTo): void
{
    if (!$user) {
        $_SESSION['after_login'] = $returnTo;
        redirect('masuk');
    }
    if ($user['role'] !== 'customer') {
        redirect('admin');
    }
}

function signIn(array $account): never
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['id'];
    $_SESSION['_token'] = bin2hex(random_bytes(32));
    $next = $_SESSION['after_login'] ?? 'beranda';
    unset($_SESSION['after_login']);
    redirect($account['role'] === 'admin' ? 'admin' : $next);
}

function authenticate(PDO $db, bool $register): string
{
    $email = strtolower(trim(input($_POST, 'email')));
    $password = input($_POST, 'password');
    if (strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Masukkan email yang valid.';
    }
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 6 ||
        strlen($password) > 72 || str_contains($password, "\0")) {
        return 'Gunakan kata sandi minimal 6 karakter dan maksimal 72 byte.';
    }
    $account = query($db, 'SELECT id, email, password_hash, role FROM users WHERE email = ?', [$email])->fetch();
    if (!$register) {
        if ($account && password_verify($password, $account['password_hash'])) {
            signIn($account);
        }
        return 'Email atau kata sandi salah.';
    }

    $name = trim(input($_POST, 'name'));
    if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 80) {
        return 'Masukkan nama lengkap, maksimal 80 karakter.';
    }
    if ($account) {
        return 'Email sudah terdaftar. Silakan masuk.';
    }
    try {
        query($db, 'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)', [
            $name, $email, password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1062) {
            return 'Email sudah terdaftar. Silakan masuk.';
        }
        throw $exception;
    }
    signIn(['id' => $db->lastInsertId(), 'role' => 'customer']);
}

function stayFrom(array $source): array
{
    return [
        'check_in' => input($source, 'check_in'),
        'check_out' => input($source, 'check_out'),
        'guests' => input($source, 'guests'),
    ];
}

function selectStay(): array
{
    if (isset($_GET['check_in']) || isset($_GET['check_out'])) {
        $stay = stayFrom($_GET);
        $error = stayError($stay);
        if (!$error) {
            $_SESSION['stay'] = $stay;
        }
        return [$stay, $error];
    }
    $stay = $_SESSION['stay'] ?? defaultStay();
    return [stayError($stay) ? defaultStay() : $stay, null];
}

function startBooking(PDO $db, ?array $user, string $hotelSlug): string
{
    if ($user && $user['role'] !== 'customer') {
        redirect('admin');
    }
    $stay = stayFrom($_POST);
    if ($error = stayError($stay)) {
        return $error;
    }
    $_SESSION['stay'] = $stay;
    $room = roomById($db, (int) input($_POST, 'room_type_id'));
    if (!$room || $room['slug'] !== $hotelSlug) {
        return 'Tipe kamar tidak ditemukan untuk hotel ini.';
    }
    $ranges = occupiedRanges($db, [$room['id']], $stay);
    if (!freeUnits($room, $stay, $ranges[$room['id']] ?? [])) {
        return 'Kamar sudah tidak tersedia. Pilih tipe kamar atau tanggal lain.';
    }
    $_SESSION['draft'] = $stay + [
        'key' => bin2hex(random_bytes(16)),
        'room_type_id' => (int) $room['id'],
        'arrival' => '',
        'discount_code' => '',
    ];
    requireCustomer($user, 'ringkasan');
    redirect('ringkasan');
}

function checkoutAction(PDO $db, array $user): string
{
    $key = input($_POST, 'draft_key');
    $intent = input($_POST, 'intent');
    $draft = $_SESSION['draft'] ?? null;
    $matchesDraft = $draft && hash_equals($draft['key'], $key);
    if ($intent === 'confirm' && preg_match('/^[a-f0-9]{32}$/D', $key)) {
        $code = query($db, 'SELECT code FROM bookings WHERE request_key = ? AND user_id = ?', [$key, $user['id']])->fetchColumn();
        if ($code !== false) {
            if ($matchesDraft) {
                unset($_SESSION['draft']);
            }
            redirect('konfirmasi', ['code' => $code]);
        }
    }
    if (!$matchesDraft) {
        return 'Pilihan pesanan sudah berubah. Periksa ringkasan sebelum melanjutkan.';
    }
    if ($error = stayError($draft)) {
        return $error;
    }
    $room = roomById($db, $draft['room_type_id']);
    if (!$room) {
        unset($_SESSION['draft']);
        redirect('destinasi');
    }
    if ($intent === 'discard') {
        unset($_SESSION['draft']);
        redirect('detail', ['id' => $room['slug']]);
    }
    if (!in_array($intent, ['update', 'confirm'], true)) {
        return 'Pilih tindakan untuk pesanan ini.';
    }
    $arrival = input($_POST, 'arrival', $draft['arrival']);
    $discount = input($_POST, 'discount_code', $draft['discount_code']);
    if ($arrival !== '' && !in_array($arrival, arrivalTimes(), true)) {
        return 'Pilih jam kedatangan yang tersedia.';
    }
    if ($discount !== '' && !isset(discountsFor($room, $draft)[$discount])) {
        return 'Diskon tidak berlaku untuk pilihan kamar ini.';
    }
    $draft['arrival'] = $arrival;
    $draft['discount_code'] = $discount;
    $_SESSION['draft'] = $draft;
    if ($intent === 'update') {
        redirect('ringkasan');
    }
    try {
        $code = reserveRoom($db, (int) $user['id'], $draft);
    } catch (DomainException $exception) {
        return $exception->getMessage();
    }
    unset($_SESSION['draft']);
    redirect('konfirmasi', ['code' => $code]);
}
