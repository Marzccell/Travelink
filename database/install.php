<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/support.php';
require __DIR__ . '/../app/database.php';

function installHotel(PDO $db, array $hotel): void
{
    query($db, 'INSERT INTO hotels (slug, name, city, area, stars, description, amenities, photo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', [
        $hotel['id'], $hotel['name'], $hotel['city'], $hotel['area'], $hotel['stars'],
        $hotel['description'], json_encode($hotel['amenities'], JSON_THROW_ON_ERROR), $hotel['photo'],
    ]);
    $hotelId = (int) $db->lastInsertId();
    foreach ($hotel['rooms'] as $room) {
        query($db, 'INSERT INTO room_types (hotel_id, name, capacity, nightly_rate, inventory)
            VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [
            $hotelId, $room['name'], $room['guests'], $room['rate'], $room['units'],
        ]);
    }
}

function destinationDemoHotel(string $city): array
{
    $hash = hash('sha256', $city);
    $variant = hexdec(substr($hash, 0, 4));
    $rate = 300000 + ($variant % 7) * 25000;
    return [
        'id' => 'demo-' . substr($hash, 0, 16),
        'name' => 'Hotel Singgah ' . $city,
        'city' => $city,
        'area' => 'Pusat kota',
        'stars' => 3,
        'description' => 'Hotel contoh di ' . $city . ' untuk simulasi reservasi Travelink.',
        'amenities' => ['Wi-Fi', 'Sarapan', 'Resepsionis'],
        'photo' => $variant % 4,
        'rooms' => [
            ['name' => 'Kamar Standar', 'guests' => 2, 'rate' => $rate, 'units' => 3],
            ['name' => 'Kamar Keluarga', 'guests' => 4, 'rate' => $rate + 125000, 'units' => 2],
        ],
    ];
}

try {
    $db = connect(false);
    $database = databaseName();
    $db->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->exec("USE `$database`");
    foreach (explode(';', file_get_contents(__DIR__ . '/schema.sql')) as $statement) {
        if (trim($statement) !== '') {
            $db->exec($statement);
        }
    }

    $catalog = json_decode(file_get_contents(__DIR__ . '/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    $db->beginTransaction();
    foreach ($catalog as $hotel) {
        installHotel($db, $hotel);
    }
    $existingCities = array_fill_keys(array_map('mb_strtolower', $db->query('SELECT DISTINCT city FROM hotels')->fetchAll(PDO::FETCH_COLUMN)), true);
    foreach (array_keys(cityDestinations()) as $city) {
        if (!isset($existingCities[mb_strtolower($city)])) {
            installHotel($db, destinationDemoHotel($city));
        }
    }

    $accounts = [
        ['Rania Putri', 'rania@contoh.id', 'demo123', 'customer'],
        ['Bima Santoso', 'bima@contoh.id', 'demo123', 'customer'],
        ['Admin Travelink', 'admin@travelink.id', 'admin123', 'admin'],
    ];
    foreach ($accounts as [$name, $email, $password, $role]) {
        query($db, 'INSERT INTO users (name, email, password_hash, role)
            VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [
            $name, $email, password_hash($password, PASSWORD_DEFAULT), $role,
        ]);
    }

    $samples = [
        ['TLK-3H8P1', 'bima@contoh.id', 'wd', 'Classic Queen', -4, -2, CONFIRMED],
        ['TLK-9C2D6', 'rania@contoh.id', 'rk', 'Kamar Taman', -6, -5, COMPLETED],
        ['TLK-5N7R3', 'bima@contoh.id', 'pt', 'Superior Twin', 5, 6, CANCELLED],
    ];
    foreach ($samples as [$code, $email, $hotel, $room, $start, $end, $status]) {
        query($db, 'INSERT INTO bookings
            (code, request_key, user_id, room_type_id, check_in, check_out, guests, nightly_rate, total, status)
            SELECT ?, ?, u.id, r.id, ?, ?, 2, r.nightly_rate, r.nightly_rate * ?, ?
            FROM users u JOIN hotels h ON h.slug = ?
            JOIN room_types r ON r.hotel_id = h.id AND r.name = ?
            WHERE u.email = ? ON DUPLICATE KEY UPDATE bookings.id = bookings.id', [
            $code, substr(hash('sha256', $code), 0, 32), shiftDate(today(), $start), shiftDate(today(), $end),
            $end - $start, $status, $hotel, $room, $email,
        ]);
    }
    $db->commit();
    echo "Database $database siap dipakai.\n";
} catch (Throwable $exception) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Setup Travelink gagal. " . $exception->getMessage() . "\n");
    exit(1);
}
