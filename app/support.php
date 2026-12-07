<?php
declare(strict_types=1);

require_once __DIR__ . '/geography.php';
require_once __DIR__ . '/preferences.php';

date_default_timezone_set('Asia/Jakarta');

const CONFIRMED = 'Terkonfirmasi';
const COMPLETED = 'Selesai';
const CANCELLED = 'Dibatalkan';
const BOOKING_STATUSES = [CONFIRMED, COMPLETED, CANCELLED];

function input(array $source, string $key, string $default = ''): string
{
    return is_string($source[$key] ?? null) ? $source[$key] : $default;
}

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $parameters = []): string
{
    return '?' . http_build_query(['page' => $page] + $parameters, '', '&', PHP_QUERY_RFC3986);
}

function destinationUrl(array $selection = []): string
{
    return url('destinasi', $selection) . ($selection ? '#jelajah-pulau' : '');
}

function redirect(string $page, array $parameters = []): never
{
    header('Location: ' . url($page, $parameters), true, 303);
    exit;
}

function csrfField(): string
{
    return '<input type="hidden" name="_token" value="' . h($_SESSION['_token']) . '">';
}

function rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function dateText(string $date): string
{
    $months = preference('lang') === 'en'
        ? ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        : ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    [$year, $month, $day] = explode('-', $date);
    return (int) $day . ' ' . $months[(int) $month] . ' ' . $year;
}

function dateValue(string $date): ?DateTimeImmutable
{
    if (!preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date)) {
        return null;
    }
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $value && $value->format('Y-m-d') === $date ? $value : null;
}

function today(): string
{
    return date('Y-m-d');
}

function shiftDate(string $date, int $offset): string
{
    return (new DateTimeImmutable($date))->modify(sprintf('%+d days', $offset))->format('Y-m-d');
}

function nightCount(string $checkIn, string $checkOut): int
{
    return (new DateTimeImmutable($checkIn))->diff(new DateTimeImmutable($checkOut))->days;
}

function defaultStay(): array
{
    return ['check_in' => shiftDate(today(), 1), 'check_out' => shiftDate(today(), 3), 'guests' => 2];
}

function stayError(array $stay): ?string
{
    if (!dateValue($stay['check_in']) || $stay['check_in'] < today()) {
        return 'Pilih check-in mulai hari ini.';
    }
    if (!dateValue($stay['check_out']) || $stay['check_out'] <= $stay['check_in']) {
        return 'Check-out harus sesudah check-in.';
    }
    if (!in_array((string) $stay['guests'], ['1', '2', '3', '4'], true)) {
        return 'Pilih antara 1 dan 4 tamu.';
    }
    return null;
}

function discountsFor(array $room, array $stay): array
{
    $discounts = ['HEMAT10' => 'HEMAT10 · Potongan 10%'];
    if ((cityDestinations()[$room['city']]['pulau'] ?? null) === 'jawa') {
        $discounts['JAWA15'] = 'JAWA15 · Potongan 15% di Jawa';
    }
    if (nightCount($stay['check_in'], $stay['check_out']) >= 3) {
        $discounts['MALAM3'] = 'MALAM3 · Potongan Rp100.000 untuk 3+ malam';
    }
    return $discounts;
}

function arrivalTimes(): array
{
    return ['12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00'];
}

function quote(array $room, array $stay): array
{
    $nights = nightCount($stay['check_in'], $stay['check_out']);
    $subtotal = $nights * $room['nightly_rate'];
    $code = $stay['discount_code'] ?? '';
    $discount = isset(discountsFor($room, $stay)[$code]) ? match ($code) {
        'HEMAT10' => intdiv($subtotal * 10 + 50, 100),
        'JAWA15' => intdiv($subtotal * 15 + 50, 100),
        'MALAM3' => min(100000, $subtotal),
    } : 0;
    return ['nights' => $nights, 'subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount];
}

function canChangeStatus(array $booking, string $status): bool
{
    return $booking['status'] === CONFIRMED && match ($status) {
        CANCELLED => today() < $booking['check_in'],
        COMPLETED => today() >= $booking['check_out'],
        default => false,
    };
}
