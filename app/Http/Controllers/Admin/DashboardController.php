<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $now = now();
        $local = $now->copy()->setTimezone('Asia/Ho_Chi_Minh');
        $today = $local->copy()->startOfDay()->utc();
        $week = $local->copy()->startOfWeek()->utc();
        $month = $local->copy()->startOfMonth()->utc();
        $trendStart = $today->copy()->subDays(6);
        $windowStart = min($trendStart, $month, $week);

        $statuses = Order::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $completed = Order::confirmedCompletion()->selectRaw('COUNT(*) AS total, COALESCE(SUM(total_price), 0) AS revenue')->first();
        $dailyRevenue = Order::confirmedCompletion()->where('completed_at', '>=', $trendStart)
            ->selectRaw("DATE(CONVERT_TZ(completed_at,'+00:00','+07:00')) AS day, SUM(total_price) AS total")->groupBy('day')->pluck('total', 'day');
        $viewCounts = DB::table('visitor_page_views')->where('created_at', '>=', $windowStart)
            ->selectRaw('SUM(created_at >= ?) AS today, SUM(created_at >= ?) AS week, SUM(created_at >= ?) AS month', [$today, $week, $month])->first();
        $audience = DB::table('visitor_page_views as views')->join('visitor_sessions as visits', 'views.visit_id', '=', 'visits.id')
            ->where('views.created_at', '>=', $month)
            ->selectRaw('COUNT(DISTINCT visits.visitor_id) AS visitors, COUNT(DISTINCT views.visit_id) AS visits')
            ->selectRaw('COUNT(DISTINCT CASE WHEN views.user_id IS NULL THEN visits.visitor_id END) AS guests')
            ->selectRaw('COUNT(DISTINCT CASE WHEN views.user_id IS NOT NULL THEN views.user_id END) AS customers')->first();
        $dailyViews = DB::table('visitor_page_views')->where('created_at', '>=', $trendStart)
            ->selectRaw("DATE(CONVERT_TZ(created_at,'+00:00','+07:00')) AS day, COUNT(*) AS total")->groupBy('day')->pluck('total', 'day');
        $pages = DB::table('visitor_page_views')->where('created_at', '>=', $month)
            ->selectRaw('path, COUNT(*) AS total')->groupBy('path')->orderByDesc('total')->limit(5)->get();
        $products = DB::table('visitor_page_views as views')->join('products', 'views.product_id', '=', 'products.id')
            ->where('views.created_at', '>=', $month)->whereNull('products.deleted_at')
            ->selectRaw('products.id, products.name, COUNT(*) AS total')
            ->groupBy('products.id', 'products.name')->orderByDesc('total')->limit(5)->get();
        $labels = $revenueData = $visitTrend = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $trendStart->copy()->addDays($i)->setTimezone('Asia/Ho_Chi_Minh');
            $labels[] = $date->format('d/m');
            $revenueData[] = (int) ($dailyRevenue[$date->toDateString()] ?? 0);
            $visitTrend[] = (int) ($dailyViews[$date->toDateString()] ?? 0);
        }
        $orderCounts = [
            'Chờ xác nhận' => $statuses['pending'] ?? 0,
            'Đã xác nhận' => $statuses['confirmed'] ?? 0,
            'Đang xử lý' => $statuses['processing'] ?? 0,
            'Đang giao' => $statuses['shipping'] ?? 0,
            'Chờ khách xác nhận' => $statuses['delivered'] ?? 0,
            'Đã giao · hoàn thành' => $completed->total,
            'Đã hủy' => $statuses['cancelled'] ?? 0,
        ];
        $cards = [
            'Doanh thu hoàn thành' => number_format($completed->revenue).'₫',
            'Tổng đơn hàng' => $statuses->sum(),
            'Sản phẩm' => Product::count(),
            'Người dùng' => User::count(),
            'Khách mới tháng này' => User::where('is_admin', false)->where('created_at', '>=', $month)->count(),
            'Hội thoại chưa xử lý' => SupportConversation::whereNull('resolved_at')->count(),
            'Khách đã tích lũy' => DB::table('loyalty_ledger')->select('user_id')->distinct()->count('user_id'),
            'Khuyến mãi đang hoạt động' => Promotion::available($now)
                ->where(fn ($rows) => $rows->whereNull('usage_limit')->orWhereColumn('redeemed_count', '<', 'usage_limit'))->count(),
        ];
        $recentOrders = Order::latest()->orderByDesc('id')->take(5)->get();

        return view('admin.dashboard', compact('cards', 'orderCounts', 'labels', 'revenueData', 'visitTrend', 'viewCounts', 'audience', 'pages', 'products', 'recentOrders'));
    }
}
