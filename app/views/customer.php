<?php if (in_array($page, ['masuk', 'daftar'], true)): ?>
    <?php $register = $page === 'daftar'; ?>
    <section class="wrap page auth-layout">
        <div class="panel">
            <h1><?= $register ? 'Daftar' : 'Masuk' ?></h1>
            <?php if ($pending && $pendingRoom): ?>
                <div class="booking-note"><strong>Pilihan kamarmu tersimpan</strong>
                    <div class="small"><?= h($pendingRoom['name']) ?> · <?= h($pendingRoom['hotel_name']) ?><br>
                        <?= dateText($pending['check_in']) ?> – <?= dateText($pending['check_out']) ?>
                    </div>
                </div>
            <?php endif; ?>
            <form class="stack" method="post" action="<?= h(url($page)) ?>">
                <?= csrfField() ?>
                <?php if ($register): ?>
                    <div class="field"><label for="name">Nama lengkap</label>
                        <input id="name" name="name" autocomplete="name" maxlength="80" value="<?= h(input($_POST, 'name')) ?>" required>
                    </div>
                <?php endif; ?>
                <div class="field"><label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="160"
                        value="<?= h(input($_POST, 'email', input($_GET, 'email'))) ?>" required>
                </div>
                <div class="field"><label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" minlength="6" required>
                </div>
                <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
                <button class="btn" type="submit"><?= $register ? 'Buat akun' : 'Masuk' ?></button>
            </form>
            <p><?php if ($register): ?>Sudah punya akun? <a class="underlink" href="<?= h(url('masuk')) ?>">Masuk</a>
                <?php else: ?>Belum punya akun? <a class="underlink" href="<?= h(url('daftar')) ?>">Daftar</a><?php endif; ?>
            </p>
        </div>
        <aside class="panel auth-aside">
            <h2>Akun demo</h2><p class="muted">Gunakan akun contoh untuk mencoba reservasi atau membuka dashboard admin.</p>
            <dl class="summary-list">
                <?php summaryRow('Customer', 'rania@contoh.id / demo123'); ?>
                <?php summaryRow('Admin', 'admin@travelink.id / admin123'); ?>
            </dl>
        </aside>
    </section>
<?php elseif ($page === 'ringkasan'): ?>
    <section class="wrap page">
        <a class="crumb" href="<?= h(url('detail', ['id' => $room['slug'], 'check_in' => $draft['check_in'], 'check_out' => $draft['check_out'], 'guests' => $draft['guests']])) ?>">Kembali ke pilihan kamar</a>
        <div class="intro"><h1>Ringkasan pesanan</h1><p class="muted">Periksa detail menginap sebelum mengonfirmasi reservasi.</p></div>
        <div class="checkout-layout">
            <section class="panel">
                <h2><?= h($room['hotel_name']) ?></h2><p class="muted"><?= h($room['name']) ?> · <?= h($draft['guests']) ?> tamu</p>
                <dl class="summary-list">
                    <?php
                    summaryRow('Check-in', dateText($draft['check_in']));
                    summaryRow('Check-out', dateText($draft['check_out']));
                    summaryRow('Durasi menginap', $cost['nights'] . ' malam');
                    summaryRow('Pembayaran', 'Bayar di hotel');
                    ?>
                </dl>
                <form class="stack" method="post" action="<?= h(url('ringkasan')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="draft_key" value="<?= h($draft['key']) ?>">
                    <div class="field"><label for="arrival">Jam kedatangan (waktu setempat)</label><select id="arrival" name="arrival">
                        <option value="">Belum ditentukan</option>
                        <?php foreach (arrivalTimes() as $time): ?>
                            <option value="<?= h($time) ?>"<?= $draft['arrival'] === $time ? ' selected' : '' ?>><?= h($time) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                    <div class="field"><label for="discount">Diskon</label><select id="discount" name="discount_code">
                        <option value="">Tanpa diskon</option>
                        <?php foreach (discountsFor($room, $draft) as $discount => $label): ?>
                            <option value="<?= h($discount) ?>"<?= $draft['discount_code'] === $discount ? ' selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                    <button class="btn outline" type="submit" name="intent" value="update">Perbarui ringkasan</button>
                </form>
            </section>
            <section class="panel">
                <h2>Rincian harga</h2>
                <dl class="summary-list">
                    <?php
                    summaryRow('Tarif per malam', rupiah($room['nightly_rate']));
                    summaryRow('Subtotal · ' . $cost['nights'] . ' malam', rupiah($cost['subtotal']));
                    if ($cost['discount'] > 0) {
                        summaryRow('Potongan ' . $draft['discount_code'], '−' . rupiah($cost['discount']));
                    }
                    summaryRow('Total', rupiah($cost['total']), 'total');
                    ?>
                </dl>
                <?php if ($error || !$canBook): ?>
                    <p class="error" role="alert"><?= h($error ?? stayError($draft) ?? 'Kamar ini sudah tidak tersedia. Pilih kamar atau tanggal lain.') ?></p>
                <?php endif; ?>
                <form method="post" action="<?= h(url('ringkasan')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="draft_key" value="<?= h($draft['key']) ?>">
                    <button class="btn checkout-button" type="submit" name="intent" value="confirm"<?= $canBook ? '' : ' disabled' ?>>Konfirmasi pesanan</button>
                </form>
            </section>
        </div>
    </section>
<?php elseif ($page === 'pesanan'): ?>
    <section class="wrap page narrow">
        <div class="intro"><h1>Pesanan Saya</h1><p class="muted">Lihat kode, tanggal menginap, dan status reservasimu.</p></div>
        <?php if ($bookings): ?>
            <div class="orders">
                <?php foreach ($bookings as $booking): ?>
                    <a class="card order" href="<?= h(url('pesanan-detail', ['code' => $booking['code']])) ?>">
                        <div><span class="muted small"><?= h($booking['code']) ?></span><h3><?= h($booking['hotel_name']) ?></h3>
                            <p class="muted small"><?= dateText($booking['check_in']) ?> – <?= dateText($booking['check_out']) ?></p>
                        </div>
                        <div class="order-price"><?= statusTag($booking['status']) ?><div><strong><?= rupiah($booking['total']) ?></strong></div></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty"><h2>Belum ada reservasi</h2><p class="muted">Pesanan yang kamu konfirmasi akan muncul di sini.</p>
                <a class="btn" href="<?= h(destinationUrl()) ?>">Jelajahi Destinasi</a>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php $confirmed = $page === 'konfirmasi' && $booking['status'] === CONFIRMED; ?>
    <section class="wrap page narrow">
        <a class="crumb" href="<?= h(url('pesanan')) ?>">Kembali ke Pesanan Saya</a>
        <div class="intro">
            <h1><?= $confirmed ? 'Pesanan terkonfirmasi' : 'Detail pesanan' ?></h1>
            <p class="muted"><?= $confirmed ? 'Simpan kode ini untuk check-in di hotel.' : 'Kode reservasi' ?></p>
            <strong class="reservation-code"><?= h($booking['code']) ?></strong>
        </div>
        <?php bookingInfo($booking); ?>
        <?php if ($confirmed): ?><div class="admin-actions"><a class="btn" href="<?= h(url('pesanan')) ?>">Lihat Pesanan Saya</a></div><?php endif; ?>
    </section>
<?php endif; ?>
