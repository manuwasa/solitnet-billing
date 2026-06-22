<?php

namespace App\Http\Controllers;

/**
 * Shows the tenant's ready-to-copy public customer links (with their slug
 * pre-filled), so the ISP admin never has to construct ?t=<slug> by hand.
 */
class CustomerLinkController extends Controller
{
    public function index()
    {
        $tenant = auth()->user()?->tenant;
        abort_unless($tenant, 404);

        $slug = $tenant->slug;

        $links = [
            [
                'label' => 'Cek Tagihan',
                'desc'  => 'Pelanggan PPPoE cek & bayar tagihan',
                'icon'  => 'bi-search',
                'url'   => route('cek-tagihan', ['t' => $slug]),
            ],
            [
                'label' => 'Status Voucher',
                'desc'  => 'Pelanggan hotspot cek sisa kuota & masa aktif',
                'icon'  => 'bi-ticket-perforated',
                'url'   => route('voucher.status', ['t' => $slug]),
            ],
            [
                'label' => 'Buka Tiket',
                'desc'  => 'Pelanggan kirim keluhan / minta bantuan',
                'icon'  => 'bi-headset',
                'url'   => route('tickets.create', ['t' => $slug]),
            ],
        ];

        return view('tenant.links', compact('tenant', 'slug', 'links'));
    }
}
