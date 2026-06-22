<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', date('Y'));
        $years = range(date('Y'), max(2024, date('Y') - 4));

        // Monthly paid totals per gateway (tenant-scoped via the model's global scope)
        $rows = PaymentTransaction::query()
            ->select(
                DB::raw('DATE_FORMAT(paid_at, "%Y-%m") as ym'),
                DB::raw('MONTH(paid_at) as mo'),
                'gateway',
                DB::raw('COUNT(*) as cnt'),
                DB::raw('SUM(amount) as total')
            )
            ->where('status', TransactionStatus::Paid)
            ->whereNotNull('paid_at')
            ->whereYear('paid_at', $year)
            ->groupBy('ym', 'mo', 'gateway')
            ->orderBy('ym')
            ->get();

        // Build month-keyed totals for chart (12 months)
        $monthlyTotals = array_fill(1, 12, 0.0);
        $monthlyCounts = array_fill(1, 12, 0);
        $gatewayTotals = [];

        foreach ($rows as $row) {
            $mo = (int) $row->mo;
            $monthlyTotals[$mo] += (float) $row->total;
            $monthlyCounts[$mo] += (int) $row->cnt;
            $gw = strtoupper($row->gateway);
            $gatewayTotals[$gw] = ($gatewayTotals[$gw] ?? 0) + (float) $row->total;
        }

        // Grand total
        $grandTotal = array_sum($monthlyTotals);
        $grandCount = array_sum($monthlyCounts);

        // Pending (invoiced but not yet paid) — current year
        $pendingTotal = PaymentTransaction::query()
            ->where('status', TransactionStatus::Pending)
            ->whereYear('created_at', $year)
            ->sum('amount');

        return view('reports.financial', compact(
            'year', 'years',
            'monthlyTotals', 'monthlyCounts',
            'gatewayTotals',
            'grandTotal', 'grandCount',
            'pendingTotal'
        ));
    }

    public function export(Request $request)
    {
        $year = (int) $request->query('year', date('Y'));

        $rows = PaymentTransaction::query()
            ->select('paid_at', 'ppp_username', 'package_name', 'amount', 'gateway', 'order_id', 'status')
            ->where('status', TransactionStatus::Paid)
            ->whereNotNull('paid_at')
            ->whereYear('paid_at', $year)
            ->orderBy('paid_at')
            ->get();

        $filename = "laporan-keuangan-{$year}.csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Tanggal', 'Username', 'Paket', 'Jumlah', 'Gateway', 'Order ID']);
            foreach ($rows as $r) {
                fputcsv($f, [
                    $r->paid_at,
                    $r->ppp_username,
                    $r->package_name,
                    $r->amount,
                    strtoupper($r->gateway),
                    $r->order_id,
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }
}
