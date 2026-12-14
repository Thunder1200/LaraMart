<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AdminAnalyticsService $analytics): View
    {
        return view('admin.dashboard', [
            'stats' => $analytics->summary(),
            'topProducts' => $analytics->topSellingProducts(10),
            'salesSeries' => $analytics->last30DaysSales(),
        ]);
    }
}
