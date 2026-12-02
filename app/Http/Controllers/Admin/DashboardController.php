<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports)
    {
        $monthly = $reports->monthlyRevenue(6);

        return view('admin.dashboard', [
            'summary' => $reports->summary(),
            'topServices' => $reports->topServices(5),
            'monthly' => $monthly,
            'maxMonthly' => max(1, (int) $monthly->max('total')),
            'recentOrders' => Order::with('customer')->latest()->limit(6)->get(),
        ]);
    }
}
