<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConnectsToRouter;
use Illuminate\Http\Request;

/**
 * Selling report, user log, and resume chart — parsing RouterOS /system/script
 * records whose names are encoded as:
 *   date-|-time-|-user-|-price-|-address-|-mac-|-validity-|-profile-|-comment
 * with script.owner = monYYYY (e.g. jun2026) and script.comment = mikhmon.
 */
class ReportController extends Controller
{
    use ConnectsToRouter;

    private const MONTHS_SHORT = [
        1 => 'jan', 'feb', 'mar', 'apr', 'may', 'jun',
        'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
    ];

    private const MONTHS_FULL = [
        1 => 'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    ];

    /** Selling report: list records + totals. */
    public function selling(Request $request)
    {
        $idhr = trim((string) $request->query('idhr', ''));  // daily  : mon/dd/yyyy
        $idbl = trim((string) $request->query('idbl', ''));  // monthly: monYYYY
        $prefix = trim((string) $request->query('prefix', ''));

        $this->bootRouter();
        $scripts = [];

        if ($this->connected) {
            $filter = $this->resolveFilter($idhr, $idbl);
            $scripts = $this->ros->comm('/system/script/print', $filter);
            $this->disconnectRouter();
        }

        $records = $this->parseScripts($scripts);

        if ($prefix !== '') {
            $records = array_filter($records, fn($r) => str_starts_with($r['user'], $prefix));
        }
        $records = array_values($records);

        $total   = array_sum(array_column($records, 'price'));
        $label   = $this->filterLabel($idhr, $idbl);
        $idbl2   = $idbl === '' ? $this->defaultMonthOwner() : '';

        return view('reports.selling', compact(
            'records', 'total', 'idhr', 'idbl', 'idbl2', 'prefix', 'label',
        ) + ['connected' => $this->connected, 'router' => $this->activeRouter]);
    }

    /** GET /reports/selling/export — download the current selling report as CSV. */
    public function sellingExport(Request $request)
    {
        $idhr = trim((string) $request->query('idhr', ''));
        $idbl = trim((string) $request->query('idbl', ''));
        $prefix = trim((string) $request->query('prefix', ''));

        $this->bootRouter();
        $scripts = [];
        if ($this->connected) {
            $scripts = $this->ros->comm('/system/script/print', $this->resolveFilter($idhr, $idbl));
            $this->disconnectRouter();
        }

        $records = $this->parseScripts($scripts);
        if ($prefix !== '') {
            $records = array_values(array_filter($records, fn($r) => str_starts_with($r['user'], $prefix)));
        }

        $label = preg_replace('/[^A-Za-z0-9]/', '-', $this->filterLabel($idhr, $idbl));
        $filename = 'laporan-penjualan-' . $label . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Tanggal', 'Jam', 'User', 'Harga', 'IP Address', 'MAC', 'Validity', 'Profile', 'Komentar']);
            foreach ($records as $r) {
                fputcsv($f, [
                    $r['date'], $r['time'], $r['user'], $r['price'],
                    $r['address'], $r['mac'], $r['validity'], $r['profile'], $r['comment'],
                ]);
            }
            fputcsv($f, []);
            fputcsv($f, ['TOTAL', '', '', array_sum(array_column($records, 'price'))]);
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    /** User log: same data source, different columns shown. */
    public function userlog(Request $request)
    {
        $idhr = trim((string) $request->query('idhr', ''));
        $idbl = trim((string) $request->query('idbl', ''));

        $this->bootRouter();
        $scripts = [];

        if ($this->connected) {
            $filter = $this->resolveFilter($idhr, $idbl);
            $scripts = $this->ros->comm('/system/script/print', $filter);
            $this->disconnectRouter();
        }

        $records = $this->parseScripts($scripts);
        $label   = $this->filterLabel($idhr, $idbl);

        return view('reports.userlog', compact('records', 'idhr', 'idbl', 'label') + [
            'connected' => $this->connected, 'router' => $this->activeRouter,
        ]);
    }

    /**
     * Resume chart: fetch all scripts for a month, group by day, return Chart.js data.
     * Works independently (no session state needed).
     */
    public function resume(Request $request)
    {
        $idbl = trim((string) $request->query('idbl', ''));
        if ($idbl === '') {
            $idbl = $this->defaultMonthOwner();
        }

        $thisM = strtolower(substr($idbl, 0, 3));
        $thisY = substr($idbl, 3, 4);
        $mn    = array_search($thisM, self::MONTHS_SHORT);

        $this->bootRouter();
        $scripts = [];
        if ($this->connected) {
            $scripts = $this->ros->comm('/system/script/print', ['?owner' => $idbl]);
            $this->disconnectRouter();
        }

        $records = $this->parseScripts($scripts);

        // Compute days in month
        $daysInMonth = $mn === 2
            ? ($thisY % 4 ? 28 : ($thisY % 100 ? 29 : ($thisY % 400 ? 28 : 29)))
            : ((($mn - 1) % 7 % 2) ? 30 : 31);

        $today = (int) date('d');
        $todayMonth = strtolower(date('M'));
        $maxDay = ($thisM === $todayMonth && $thisY === date('Y')) ? $today : $daysInMonth;

        // Group income by day
        $byDay = [];
        foreach ($records as $r) {
            $parts = explode('/', $r['date']);  // mon/dd/yyyy
            $d = (int) ($parts[1] ?? 0);
            if ($d > 0) {
                $byDay[$d] = ($byDay[$d] ?? 0) + $r['price'];
            }
        }

        $chartLabels = [];
        $chartData   = [];
        for ($d = 1; $d <= $maxDay; $d++) {
            $dd = str_pad($d, 2, '0', STR_PAD_LEFT);
            $chartLabels[] = "{$dd} " . ucfirst($thisM);
            $chartData[]   = $byDay[$d] ?? 0;
        }

        $totalVouchers = count($records);
        $totalIncome   = array_sum(array_column($records, 'price'));
        $monthLabel    = ucfirst($thisM) . ' ' . $thisY;

        return view('reports.resume', compact(
            'idbl', 'monthLabel', 'chartLabels', 'chartData', 'totalVouchers', 'totalIncome',
        ) + ['connected' => $this->connected, 'router' => $this->activeRouter]);
    }

    /** Delete scripts for a daily or monthly period. */
    public function destroy(Request $request)
    {
        $idhr = trim((string) $request->input('idhr', ''));
        $idbl = trim((string) $request->input('idbl', ''));

        $this->bootRouter();
        if ($this->connected) {
            $filter = $this->resolveFilter($idhr, $idbl);
            $ids    = $this->ros->comm('/system/script/print', array_merge($filter, ['=.proplist' => '.id']));
            foreach ($ids as $row) {
                if (isset($row['.id'])) {
                    $this->ros->comm('/system/script/remove', ['.id' => $row['.id']]);
                }
            }
            $this->disconnectRouter();
        }

        $back = $idhr !== '' ? "?idhr={$idhr}" : ($idbl !== '' ? "?idbl={$idbl}" : '');
        return redirect()->route('reports.selling') ->with('ok', 'Data laporan dihapus.');
    }

    // ─── helpers ──────────────────────────────────────────────────────────────

    private function resolveFilter(string $idhr, string $idbl): array
    {
        if ($idhr !== '') {
            return ['?source' => $idhr];
        }
        if ($idbl !== '') {
            return ['?owner' => $idbl];
        }
        return ['?comment' => 'mikhmon'];
    }

    private function parseScripts(array $scripts): array
    {
        $out = [];
        foreach ($scripts as $s) {
            $parts   = explode('-|-', $s['name'] ?? '');
            $out[] = [
                'date'     => $parts[0] ?? '',
                'time'     => $parts[1] ?? '',
                'user'     => $parts[2] ?? '',
                'price'    => (float) ($parts[3] ?? 0),
                'address'  => $parts[4] ?? '',
                'mac'      => $parts[5] ?? '',
                'validity' => $parts[6] ?? '',
                'profile'  => $parts[7] ?? '',
                'comment'  => $parts[8] ?? '',
            ];
        }
        return $out;
    }

    private function filterLabel(string $idhr, string $idbl): string
    {
        if ($idhr !== '') {
            $p = explode('/', $idhr);
            $m = array_search($p[0] ?? '', self::MONTHS_SHORT);
            return ucfirst($p[0] ?? '') . ' ' . ($p[1] ?? '') . ' ' . ($p[2] ?? '');
        }
        if ($idbl !== '') {
            $m = array_search(substr($idbl, 0, 3), self::MONTHS_SHORT);
            $label = $m ? self::MONTHS_FULL[$m] : ucfirst(substr($idbl, 0, 3));
            return $label . ' ' . substr($idbl, 3);
        }
        return 'Semua';
    }

    private function defaultMonthOwner(): string
    {
        return strtolower(date('M')) . date('Y');
    }
}
