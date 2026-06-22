<?php

namespace App\Http\Controllers;

class SubscriptionController extends Controller
{
    /** Shown when a tenant is suspended or its subscription expired. */
    public function blocked()
    {
        $tenant = auth()->user()?->tenant;
        return view('tenant.blocked', compact('tenant'));
    }
}
