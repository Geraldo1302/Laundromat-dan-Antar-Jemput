<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        return view('customer.dashboard', [
            'activeOrders' => $user->orders()->active()->with(['items.service', 'logs'])->latest()->get(),
            'history' => $user->orders()->with('zone')->latest()->paginate(8),
            'totalOrders' => $user->orders()->count(),
            'totalSpent' => (int) $user->orders()->where('payment_status', 'paid')->sum('total_price'),
        ]);
    }
}
