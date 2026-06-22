<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Concerns\ConnectsToRouter;
use App\Models\InventoryItem;
use App\Models\Partner;
use App\Models\PaymentCustomer;
use App\Models\PaymentTransaction;
use App\Models\Router;
use App\Models\Ticket;

class DashboardController extends Controller
{
    use ConnectsToRouter;

    public function index()
    {
        $stats = [
            'routers' => Router::count(),
            'customers' => PaymentCustomer::count(),
            'paid_today' => PaymentTransaction::where('status', TransactionStatus::Paid)
                ->whereDate('paid_at', today())->sum('amount'),
            'pending' => PaymentTransaction::where('status', TransactionStatus::Pending)->count(),
            'monthly_revenue' => PaymentTransaction::where('status', TransactionStatus::Paid)
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('amount'),
            'open_tickets' => Ticket::whereIn('status', [TicketStatus::Open, TicketStatus::InProgress])->count(),
            'partners' => Partner::where('is_active', true)->count(),
            'low_stock' => InventoryItem::where('quantity', '<', 5)->count(),
        ];

        $routers = Router::orderBy('session_name')->get();

        // Live data from the currently-selected router (best-effort).
        $live = null;
        $this->bootRouter();
        if ($this->connected) {
            $res = $this->ros->comm('/system/resource/print');
            $identity = $this->ros->comm('/system/identity/print');
            $live = [
                'identity' => $identity[0]['name'] ?? '',
                'uptime' => $res[0]['uptime'] ?? '',
                'version' => $res[0]['version'] ?? '',
                'board' => $res[0]['board-name'] ?? '',
                'cpu_load' => $res[0]['cpu-load'] ?? '',
                'free_memory' => $res[0]['free-memory'] ?? '',
                'total_memory' => $res[0]['total-memory'] ?? '',
                'ppp_secrets' => $this->countOnly('/ppp/secret/print'),
                'ppp_active' => $this->countOnly('/ppp/active/print'),
                'hotspot_users' => $this->countOnly('/ip/hotspot/user/print'),
                'hotspot_active' => $this->countOnly('/ip/hotspot/active/print'),
            ];
            $this->disconnectRouter();
        }

        return view('dashboard', compact('stats', 'routers', 'live') + ['activeRouter' => $this->activeRouter]);
    }

    /** RouterOS count-only returns a single value; normalise to an int. */
    private function countOnly(string $path): int
    {
        $r = $this->ros->comm($path, ['count-only' => '']);
        if (is_array($r)) {
            return isset($r[0]['ret']) ? (int) $r[0]['ret'] : count($r);
        }

        return (int) $r;
    }
}
