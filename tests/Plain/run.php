<?php
// Uji logika murni tanpa Laravel:  php tests/Plain/run.php
require __DIR__ . '/../../app/Services/RentalRules.php';
require __DIR__ . '/../../app/Services/Availability.php';
require __DIR__ . '/../../app/Services/Pricing.php';
require __DIR__ . '/../../app/Services/LateFee.php';
require __DIR__ . '/../../app/Support/Notify.php';
use App\Services\{RentalRules as R, Availability as A, Pricing as P, LateFee as L};
use App\Support\Notify as N;

$pass = 0; $fail = 0;
function t(string $name, $got, $want): void {
    global $pass, $fail;
    if ($got === $want) { $pass++; echo "  ok   $name\n"; }
    else { $fail++; echo "  FAIL $name  got=" . var_export($got, true) . " want=" . var_export($want, true) . "\n"; }
}

$today = R::today(); $d = fn($n) => R::addDays($today, $n);

echo "RentalRules\n";
t('hari ini ditolak', R::validate($d(0), $d(2)) !== null, true);
t('besok ok', R::validate($d(1), $d(3)), null);
t('selesai <= mulai ditolak', R::validate($d(2), $d(2)) !== null, true);
t('maks 14 hari ok', R::validate($d(1), $d(15)), null);
t('15 hari ditolak', R::validate($d(1), $d(16)) !== null, true);
t('terlalu jauh ditolak', R::validate($d(200), $d(202)) !== null, true);
t('format salah ditolak', R::validate('31-12-2026', '2027-01-02') !== null, true);
t('tanggal mustahil ditolak', R::validate('2026-02-30', '2026-03-02') !== null, true);
t('null ditolak', R::validate(null, null) !== null, true);
t('days', R::days('2026-11-10', '2026-11-13'), 3);
t('addDays lintas bulan', R::addDays('2026-12-30', 3), '2027-01-02');

echo "Availability (stok 1, booking 10-12 + jeda 1 hari)\n";
$b = [['start' => '2026-11-10', 'end' => '2026-11-12']];
t('bentrok tengah', A::free(1, $b, '2026-11-11', '2026-11-13'), 0);
t('mulai tepat saat booking selesai = bentrok (jeda cuci)', A::free(1, $b, '2026-11-12', '2026-11-14'), 0);
t('mulai hari setelah jeda = bebas', A::free(1, $b, '2026-11-13', '2026-11-15'), 1);
t('selesai 2 hari sebelum booking mulai = ok (jeda cuci)', A::free(1, $b, '2026-11-07', '2026-11-09'), 1);
t('selesai tepat saat booking mulai = bentrok (butuh jeda cuci)', A::free(1, $b, '2026-11-08', '2026-11-10'), 0);
t('selesai 1 hari setelah booking mulai = bentrok', A::free(1, $b, '2026-11-08', '2026-11-11'), 0);
t('stok 2 masih sisa 1', A::free(2, $b, '2026-11-11', '2026-11-13'), 1);
t('nextStart durasi 2', A::nextStart(1, $b, 2, '2026-11-10'), '2026-11-13');
t('nextStart tanpa booking', A::nextStart(1, [], 2, '2026-11-10'), '2026-11-10');
t('nextStart stok 0', A::nextStart(0, [], 2, '2026-11-10'), null);

echo "Pricing\n";
$items = [['price' => 150000, 'deposit' => 100000, 'days' => 3]];
$r = P::compute($items, null);
t('subtotal', $r['subtotal'], 450000); t('deposit', $r['deposit'], 100000); t('total tanpa voucher', $r['total'], 550000);
$v10 = ['code' => 'STYLERENT10', 'type' => 'percent', 'value' => 10, 'max_discount' => 50000, 'min_subtotal' => 200000];
$r = P::compute($items, $v10);
t('10% = 45.000', $r['discount'], 45000); t('total dengan voucher', $r['total'], 505000); t('voucher ok', $r['voucher_ok'], true);
$r = P::compute([['price' => 500000, 'deposit' => 0, 'days' => 2]], $v10);
t('10% kena batas maks 50.000', $r['discount'], 50000);
$r = P::compute([['price' => 50000, 'deposit' => 0, 'days' => 2]], $v10);
t('di bawah minimum: diskon 0', $r['discount'], 0); t('di bawah minimum: tidak ok', $r['voucher_ok'], false);
$flat = ['code' => 'HEMAT30', 'type' => 'flat', 'value' => 30000, 'max_discount' => null, 'min_subtotal' => 300000];
t('flat 30rb', P::compute([['price' => 200000, 'deposit' => 0, 'days' => 2]], $flat)['discount'], 30000);
$huge = ['code' => 'X', 'type' => 'flat', 'value' => 999999, 'min_subtotal' => 0];
t('diskon tak melebihi subtotal', P::compute([['price' => 10000, 'deposit' => 5000, 'days' => 1]], $huge)['total'], 5000);
t('keranjang kosong', P::compute([], null)['total'], 0);

echo "LateFee (50% harga harian per hari terlambat)\n";
$it = [['price' => 250000, 'end_date' => '2026-11-10']];
t('tepat waktu = 0', L::compute($it, '2026-11-10', 50)['fee'], 0);
t('lebih awal = 0', L::compute($it, '2026-11-08', 50)['fee'], 0);
t('telat 2 hari = 250rb', L::compute($it, '2026-11-12', 50)['fee'], 250000);
t('telat 2 hari: hari terlambat', L::compute($it, '2026-11-12', 50)['max_late_days'], 2);
$two = [['price' => 250000, 'end_date' => '2026-11-10'], ['price' => 100000, 'end_date' => '2026-11-11']];
t('dua barang berbeda tenggat', L::compute($two, '2026-11-12', 100)['fee'], 250000 * 2 + 100000 * 1);
t('persen 0 = tanpa denda', L::compute($it, '2026-11-20', 0)['fee'], 0);
t('lintas bulan', L::lateDays('2026-11-29', '2026-12-02'), 3);

echo "Notify::waNumber\n";
t('08xx -> 62', N::waNumber('0812-3456-7890'), '6281234567890');
t('+62 tetap', N::waNumber('+62 812 3456 7890'), '6281234567890');
t('8xx -> 62', N::waNumber('81234567890'), '6281234567890');
t('kosong', N::waNumber(''), '');
t('null', N::waNumber(null), '');

echo "\n$pass lulus, $fail gagal\n";
exit($fail ? 1 : 0);
