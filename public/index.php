<?php
declare(strict_types=1);

require __DIR__ . '/../app/support.php';
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/reservations.php';
require __DIR__ . '/../app/actions.php';
require __DIR__ . '/../app/views/components.php';

$sessionDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travelink-sessions-' . substr(hash('sha256', __DIR__), 0, 12);
if (!is_dir($sessionDirectory)) {
    @mkdir($sessionDirectory, 0700);
}
session_name('TRAVELINKSESSID');
$sessionReady = is_dir($sessionDirectory) && @session_start([
    'save_path' => $sessionDirectory,
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$_SESSION['_token'] ??= bin2hex(random_bytes(32));
loadPreferences();
header('Content-Type: text/html; charset=utf-8');

$titles = [
    'beranda' => 'Jelajahi Nusantara', 'hotel' => 'Daftar Hotel', 'detail' => 'Detail Hotel', 'destinasi' => 'Destinasi',
    'masuk' => 'Masuk', 'daftar' => 'Daftar', 'ringkasan' => 'Ringkasan Pesanan', 'pesanan' => 'Pesanan Saya',
    'pesanan-detail' => 'Detail Pesanan', 'konfirmasi' => 'Konfirmasi', 'admin' => 'Dashboard Admin',
    'reservasi' => 'Detail Reservasi', 'error' => 'Travelink',
];

$page = input($_GET, 'page', 'beranda');
$error = null;
$user = null;
$message = null;
$code = input($_GET, 'code');
$slug = input($_GET, 'id');

if (!$sessionReady) {
    http_response_code(503);
    $page = 'error';
    $message = 'PHP gagal membuka sesi Travelink. Periksa izin direktori temporer.';
    require __DIR__ . '/../app/views/layout.php';
    exit;
}

try {
    $db = connect();
    if (isset($_SESSION['user_id'])) {
        $user = query($db, 'SELECT id, name, email, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
    }
    if (!isset($titles[$page]) && $page !== 'keluar') {
        http_response_code(404);
        $page = 'error';
        $message = 'Halaman tidak ditemukan.';
    }
    if (in_array($page, ['admin', 'reservasi'], true) && ($user['role'] ?? null) !== 'admin') {
        if (!$user && $_SERVER['REQUEST_METHOD'] === 'GET') {
            redirect('masuk');
        }
        http_response_code(403);
        $page = 'error';
        $message = 'Halaman ini hanya tersedia untuk admin.';
    }
    if (in_array($page, ['ringkasan', 'pesanan', 'pesanan-detail', 'konfirmasi'], true)) {
        requireCustomer($user, $page === 'ringkasan' ? 'ringkasan' : 'pesanan');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page !== 'error') {
        if (!hash_equals($_SESSION['_token'], input($_POST, '_token'))) {
            http_response_code(403);
            $page = 'error';
            $message = 'Sesi formulir habis. Buka halaman sebelumnya dan coba lagi.';
        } else {
            switch ($page) {
                case 'masuk':
                case 'daftar':
                    $error = authenticate($db, $page === 'daftar');
                    break;
                case 'keluar':
                    $_SESSION = [];
                    session_regenerate_id(true);
                    redirect('beranda');
                case 'detail':
                    $error = startBooking($db, $user, $slug);
                    break;
                case 'ringkasan':
                    $error = checkoutAction($db, $user);
                    break;
                case 'reservasi':
                    if (updateBookingStatus($db, $code, input($_POST, 'status'))) {
                        redirect('reservasi', ['code' => $code]);
                    }
                    $error = 'Perubahan status tidak tersedia untuk reservasi ini.';
                    break;
                case 'pesanan-detail':
                    if (updateBookingStatus($db, $code, CANCELLED, (int) $user['id'])) {
                        redirect('pesanan-detail', ['code' => $code]);
                    }
                    $error = 'Perubahan status tidak tersedia untuk reservasi ini.';
                    break;
                default:
                    http_response_code(405);
                    $page = 'error';
                    $message = 'Tindakan ini tidak tersedia.';
            }
        }
    }

    [$stay, $searchError] = selectStay();
    switch ($page) {
        case 'beranda':
            $featured = [];
            foreach (['Surabaya', 'Makassar', 'Denpasar'] as $featuredCity) {
                $hotel = catalog($db, $featuredCity)[0] ?? null;
                if ($hotel) {
                    $featured[] = $hotel;
                }
            }
            $recentHotels = array_filter(array_map(
                static fn (string $id) => hotelBySlug($db, $id),
                $_SESSION['recent_hotels'] ?? []
            ));
            $islands = destinationIslands();
            break;
        case 'hotel':
            $city = mb_substr(trim(input($_GET, 'city')), 0, 64);
            if ($city === '') {
                redirect('destinasi');
            }
            $cityDestination = cityDestinations()[$city] ?? [];
            $stars = input($_GET, 'stars');
            if (!in_array($stars, ['1', '2', '3', '4', '5'], true)) {
                $stars = '';
            }
            $hotels = catalog($db, $city, $stars);
            if (!$searchError) {
                $hotels = applyAvailability($db, $hotels, $stay);
                usort($hotels, static fn ($first, $second) => ($second['available'] > 0) <=> ($first['available'] > 0));
            }
            break;
        case 'detail':
            $hotel = hotelBySlug($db, $slug);
            if (!$hotel) {
                http_response_code(404);
                $page = 'error';
                $message = 'Hotel tidak ditemukan.';
                break;
            }
            if (!$searchError) {
                [$hotel] = applyAvailability($db, [$hotel], $stay);
            }
            $recent = $_SESSION['recent_hotels'] ?? [];
            $_SESSION['recent_hotels'] = array_slice(array_values(array_unique([$hotel['slug'], ...$recent])), 0, 3);
            $gallery = input($_GET, 'foto') === '2' ? 2 : 1;
            break;
        case 'destinasi':
            $islands = destinationIslands();
            $byId = array_column($islands, null, 'id');
            $island = $byId[input($_GET, 'pulau')] ?? null;
            $provinces = array_column($island['provinces'] ?? [], null, 'name');
            $province = $provinces[input($_GET, 'provinsi')] ?? null;
            break;
        case 'masuk':
        case 'daftar':
            $pending = ($_SESSION['after_login'] ?? '') === 'ringkasan' ? ($_SESSION['draft'] ?? null) : null;
            $pendingRoom = $pending ? roomById($db, $pending['room_type_id']) : null;
            break;
        case 'ringkasan':
            $draft = $_SESSION['draft'] ?? null;
            $room = $draft ? roomById($db, $draft['room_type_id']) : null;
            if (!$room) {
                redirect('destinasi');
            }
            $cost = quote($room, $draft);
            $ranges = occupiedRanges($db, [$room['id']], $draft);
            $canBook = !stayError($draft) && freeUnits($room, $draft, $ranges[$room['id']] ?? []) > 0;
            break;
        case 'pesanan':
            $bookings = customerBookings($db, (int) $user['id']);
            break;
        case 'pesanan-detail':
        case 'konfirmasi':
        case 'reservasi':
            $booking = bookingByCode($db, $code, $page === 'reservasi' ? null : (int) $user['id']);
            if (!$booking) {
                http_response_code(404);
                $page = 'error';
                $message = 'Reservasi tidak ditemukan.';
            }
            break;
        case 'admin':
            $filters = ['q' => mb_substr(trim(input($_GET, 'q')), 0, 120), 'date' => input($_GET, 'date'), 'status' => input($_GET, 'status')];
            $filters['date'] = dateValue($filters['date']) ? $filters['date'] : '';
            $filters['status'] = in_array($filters['status'], BOOKING_STATUSES, true) ? $filters['status'] : '';
            $bookings = adminBookings($db, $filters);
            $stats = reservationCounts($db);
            break;
        case 'keluar':
            redirect('beranda');
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    $page = 'error';
    $message = 'Database Travelink belum bisa diakses. Jalankan MySQL di XAMPP dan siapkan database proyek.';
}

require __DIR__ . '/../app/views/layout.php';
