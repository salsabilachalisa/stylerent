<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Laporan keuangan bulanan. Pesanan dihitung pada bulan pembayarannya diverifikasi (paid_at). */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$month, $start, $end] = $this->period($request);
        $data = $this->build($start, $end);

        // 12 bulan terakhir untuk pilihan cepat
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $months[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }

        return view('admin.report', $data + [
            'month' => $month,
            'monthLabel' => $start->translatedFormat('F Y'),
            'months' => $months,
        ]);
    }

    public function export(Request $request)
    {
        [$month, $start, $end] = $this->period($request);
        $data = $this->build($start, $end);
        $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : (string) $v;

        return response()->streamDownload(function () use ($data, $month, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['LAPORAN KEUANGAN', $month]);
            fputcsv($out, []);
            fputcsv($out, ['Ringkasan']);
            foreach ($data['summary'] as $label => $value) {
                fputcsv($out, [$label, $value]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Produk terlaris']);
            fputcsv($out, ['Produk', 'Jumlah sewa', 'Pendapatan sewa']);
            foreach ($data['top'] as $t) {
                fputcsv($out, [$safe($t['name']), $t['qty'], $t['revenue']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Rincian pesanan']);
            fputcsv($out, ['Kode', 'Tanggal bayar', 'Pelanggan', 'Status', 'Sewa', 'Diskon', 'Denda', 'Pendapatan', 'Deposit diterima', 'Deposit dikembalikan']);
            foreach ($data['orders'] as $o) {
                fputcsv($out, [
                    $o->code, $o->paid_at->format('Y-m-d H:i'), $safe($o->customer_name), $o->statusLabel(),
                    $o->subtotal, $o->discount, $o->late_fee, $o->subtotal - $o->discount + $o->late_fee,
                    $o->deposit_total, $o->deposit_refund ?? 0,
                ]);
            }
            fclose($out);
        }, 'laporan-keuangan-' . $month . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array [string 'Y-m', Carbon start, Carbon end] */
    private function period(Request $request): array
    {
        $month = (string) $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $month . '-01 00:00:00')->startOfMonth();
        return [$month, $start, $start->copy()->endOfMonth()];
    }

    private function build(Carbon $start, Carbon $end): array
    {
        $orders = Order::with('items')
            ->whereIn('status', Order::PAID)
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->get();

        $rental = (int) $orders->sum('subtotal');
        $discount = (int) $orders->sum('discount');
        $late = (int) $orders->sum('late_fee');
        $depositIn = (int) $orders->sum('deposit_total');
        $refunded = (int) $orders->where('status', 'selesai')->sum('deposit_refund');
        $held = (int) $orders->whereIn('status', ['dibayar', 'dikirim', 'disewa', 'dikembalikan'])->sum('deposit_total');
        $revenue = $rental - $discount + $late;

        $summary = [
            'Jumlah pesanan dibayar' => $orders->count(),
            'Pendapatan sewa (sebelum diskon)' => $rental,
            'Diskon voucher' => $discount,
            'Denda keterlambatan' => $late,
            'Pendapatan bersih' => $revenue,
            'Deposit diterima' => $depositIn,
            'Deposit sudah dikembalikan' => $refunded,
            'Deposit masih ditahan' => $held,
        ];

        // produk terlaris
        $top = [];
        foreach ($orders as $o) {
            foreach ($o->items as $i) {
                $key = $i->product_name;
                $top[$key] ??= ['name' => $key, 'qty' => 0, 'revenue' => 0];
                $top[$key]['qty']++;
                $top[$key]['revenue'] += $i->price * $i->days;
            }
        }
        usort($top, fn ($a, $b) => [$b['revenue'], $b['qty']] <=> [$a['revenue'], $a['qty']]);

        // pendapatan harian
        $daily = [];
        foreach ($orders as $o) {
            $d = $o->paid_at->format('Y-m-d');
            $daily[$d] = ($daily[$d] ?? 0) + ($o->subtotal - $o->discount + $o->late_fee);
        }
        ksort($daily);

        return ['summary' => $summary, 'top' => array_slice($top, 0, 10), 'daily' => $daily, 'orders' => $orders, 'revenue' => $revenue];
    }
}
