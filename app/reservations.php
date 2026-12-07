<?php
declare(strict_types=1);

function catalog(PDO $db, string $city, string $stars = ''): array
{
    $sql = 'SELECT * FROM hotels WHERE city = ?';
    $values = [$city];
    if ($stars !== '') {
        $sql .= ' AND stars = ?';
        $values[] = $stars;
    }
    $hotels = query($db, $sql . ' ORDER BY stars DESC, id', $values)->fetchAll();
    $roomsByHotel = query($db, 'SELECT r.hotel_id, r.id, r.name, r.capacity, r.nightly_rate, r.inventory
        FROM room_types r JOIN hotels h ON h.id = r.hotel_id
        WHERE h.city = ? ORDER BY r.id', [$city])->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    foreach ($hotels as &$hotel) {
        $hotel['rooms'] = $roomsByHotel[$hotel['id']] ?? [];
    }
    unset($hotel);
    return $hotels;
}

function hotelBySlug(PDO $db, string $slug): ?array
{
    $hotel = query($db, 'SELECT * FROM hotels WHERE slug = ?', [$slug])->fetch();
    if (!$hotel) {
        return null;
    }
    $hotel['rooms'] = query($db, 'SELECT * FROM room_types WHERE hotel_id = ? ORDER BY id', [$hotel['id']])->fetchAll();
    return $hotel;
}

function roomById(PDO $db, int $id): ?array
{
    return query($db, 'SELECT r.*, h.slug, h.name AS hotel_name, h.city
        FROM room_types r JOIN hotels h ON h.id = r.hotel_id WHERE r.id = ?', [$id])->fetch() ?: null;
}

function occupiedRanges(PDO $db, array $roomIds, array $stay, bool $lock = false): array
{
    if (!$roomIds) {
        return [];
    }
    $markers = implode(', ', array_fill(0, count($roomIds), '?'));
    return query($db, "SELECT room_type_id, check_in, check_out FROM bookings
        WHERE room_type_id IN ($markers) AND status IN (?, ?) AND check_in < ? AND check_out > ?" .
        ($lock ? ' FOR UPDATE' : ''), [...$roomIds, CONFIRMED, COMPLETED, $stay['check_out'], $stay['check_in']])
        ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
}

function freeUnits(array $room, array $stay, array $occupied): int
{
    if ($stay['guests'] > $room['capacity'] || $room['inventory'] == 0) {
        return 0;
    }
    $changes = [];
    foreach ($occupied as $interval) {
        $start = max($stay['check_in'], $interval['check_in']);
        $end = min($stay['check_out'], $interval['check_out']);
        $changes[$start] = ($changes[$start] ?? 0) + 1;
        $changes[$end] = ($changes[$end] ?? 0) - 1;
    }
    ksort($changes);
    $busy = 0;
    $peak = 0;
    foreach ($changes as $change) {
        $busy += $change;
        $peak = max($peak, $busy);
    }
    return max(0, $room['inventory'] - $peak);
}

function applyAvailability(PDO $db, array $hotels, array $stay): array
{
    $roomIds = [];
    foreach ($hotels as $hotel) {
        array_push($roomIds, ...array_column($hotel['rooms'], 'id'));
    }
    $ranges = occupiedRanges($db, $roomIds, $stay);
    foreach ($hotels as &$hotel) {
        $hotel['available'] = 0;
        foreach ($hotel['rooms'] as &$room) {
            $room['free'] = freeUnits($room, $stay, $ranges[$room['id']] ?? []);
            $hotel['available'] += (int) ($room['free'] > 0);
        }
        unset($room);
    }
    unset($hotel);
    return $hotels;
}

function customerBookings(PDO $db, int $userId): array
{
    return query($db, 'SELECT b.*, h.name AS hotel_name, r.name AS room_name
        FROM bookings b JOIN room_types r ON r.id = b.room_type_id
        JOIN hotels h ON h.id = r.hotel_id WHERE b.user_id = ? ORDER BY b.id DESC', [$userId])->fetchAll();
}

function bookingByCode(PDO $db, string $code, ?int $userId = null): ?array
{
    $sql = 'SELECT b.*, u.name AS customer_name, u.email, r.name AS room_name, h.name AS hotel_name
        FROM bookings b JOIN users u ON u.id = b.user_id JOIN room_types r ON r.id = b.room_type_id
        JOIN hotels h ON h.id = r.hotel_id WHERE b.code = ?';
    $values = [$code];
    if ($userId !== null) {
        $sql .= ' AND b.user_id = ?';
        $values[] = $userId;
    }
    return query($db, $sql, $values)->fetch() ?: null;
}

function adminBookings(PDO $db, array $filters): array
{
    $sql = 'SELECT b.*, u.name AS customer_name, r.name AS room_name, h.name AS hotel_name
        FROM bookings b JOIN users u ON u.id = b.user_id JOIN room_types r ON r.id = b.room_type_id
        JOIN hotels h ON h.id = r.hotel_id WHERE 1 = 1';
    $values = [];
    if ($filters['q'] !== '') {
        $sql .= ' AND (LOCATE(?, b.code) > 0 OR LOCATE(?, u.name) > 0)';
        array_push($values, $filters['q'], $filters['q']);
    }
    if ($filters['date'] !== '') {
        $sql .= ' AND b.check_in <= ? AND b.check_out > ?';
        array_push($values, $filters['date'], $filters['date']);
    }
    if ($filters['status'] !== '') {
        $sql .= ' AND b.status = ?';
        $values[] = $filters['status'];
    }
    return query($db, $sql . ' ORDER BY b.id DESC', $values)->fetchAll();
}

function reservationCounts(PDO $db): array
{
    $counts = [CONFIRMED => 0, COMPLETED => 0, CANCELLED => 0];
    foreach (query($db, 'SELECT status, COUNT(*) AS number FROM bookings GROUP BY status')->fetchAll() as $row) {
        $counts[$row['status']] = (int) $row['number'];
    }
    return ['Semua pesanan' => array_sum($counts)] + $counts;
}

function reserveRoom(PDO $db, int $userId, array $draft): string
{
    if ($error = stayError($draft)) {
        throw new DomainException($error);
    }
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        // Reservasi dan tindakan admin selalu mengunci tipe kamar sebelum membaca baris booking.
        $room = query($db, 'SELECT * FROM room_types WHERE id = ? FOR UPDATE', [$draft['room_type_id']])->fetch();
        if (!$room) {
            throw new DomainException('Tipe kamar sudah tidak tersedia.');
        }
        $room['city'] = query($db, 'SELECT city FROM hotels WHERE id = ?', [$room['hotel_id']])->fetchColumn();
        $occupied = occupiedRanges($db, [$room['id']], $draft, true);
        if (!freeUnits($room, $draft, $occupied[$room['id']] ?? [])) {
            throw new DomainException('Kamar sudah tidak tersedia. Pilih tipe kamar atau tanggal lain.');
        }
        $cost = quote($room, $draft);
        $code = 'TLK-' . strtoupper(bin2hex(random_bytes(6)));
        query($db, 'INSERT INTO bookings
            (code, request_key, user_id, room_type_id, check_in, check_out, guests, nightly_rate, arrival, discount_code, discount, total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $code, $draft['key'], $userId, $room['id'], $draft['check_in'], $draft['check_out'], $draft['guests'],
            $room['nightly_rate'], $draft['arrival'] ?: null, $draft['discount_code'] ?: null, $cost['discount'], $cost['total'],
        ]);
        $db->commit();
        return $code;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function updateBookingStatus(PDO $db, string $code, string $target, ?int $ownerId = null): bool
{
    if ($ownerId !== null && $target !== CANCELLED) {
        return false;
    }
    $roomId = query($db, 'SELECT room_type_id FROM bookings WHERE code = ?', [$code])->fetchColumn();
    if ($roomId === false) {
        return false;
    }
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        query($db, 'SELECT id FROM room_types WHERE id = ? FOR UPDATE', [$roomId])->fetchColumn();
        $booking = query($db, 'SELECT id, user_id, status, check_in, check_out FROM bookings WHERE code = ? FOR UPDATE', [$code])->fetch();
        $allowed = $booking && ($ownerId === null || (int) $booking['user_id'] === $ownerId) && canChangeStatus($booking, $target);
        if ($allowed) {
            query($db, 'UPDATE bookings SET status = ? WHERE id = ?', [$target, $booking['id']]);
        }
        $db->commit();
        return (bool) $allowed;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
