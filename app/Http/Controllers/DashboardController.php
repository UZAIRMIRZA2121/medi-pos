<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\Category;
use App\Models\Sale;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalMedicines = Medicine::count();
        $totalCategories = Category::count();
        
        $lowStockCount = Medicine::whereColumn('stock_quantity', '<=', 'low_stock_level')->count();
        $expiredCount = Medicine::whereDate('expiry_date', '<', Carbon::today())->count();
        
        $todaySalesSum = Sale::whereDate('created_at', Carbon::today())->sum('grand_total');
        $totalInvoices = Sale::count();
        
        $totalSales = Sale::sum('grand_total');
        $totalRefund = Sale::where('status' , 'refunded')->sum('return_amount');
        $actualSale = $totalSales - $totalRefund;
        $totalEarning = Sale::where('status', '!=', 'refunded')->sum('profit');
        
        $recentSales = Sale::with('customer')->orderBy('created_at', 'desc')->take(8)->get();
        
        $lowStockItems = Medicine::whereColumn('stock_quantity', '<=', 'low_stock_level')->take(5)->get();
        
        $expiringItems = Medicine::whereDate('expiry_date', '>=', Carbon::today())
            ->whereDate('expiry_date', '<=', Carbon::today()->addDays(30))
            ->take(5)
            ->get();
            
        $subscription = \App\Models\Subscription::with('package')
            ->where('user_id', auth()->id())
            ->where('status', 'active')
            ->latest()
            ->first();
            
        $stockValue = Medicine::selectRaw('SUM(stock_quantity * purchase_price) as loose_value, SUM(pack_stock_quantity * pack_purchase_price) as pack_value')->first();
        $totalStockValue = ($stockValue->loose_value ?? 0) + ($stockValue->pack_value ?? 0);
            
        return view('dashboard.index', compact(
            'totalMedicines', 'totalCategories', 'lowStockCount', 'expiredCount',
            'totalInvoices', 'recentSales', 'lowStockItems', 'expiringItems',
            'subscription', 'totalSales', 'totalRefund', 'actualSale', 'totalEarning', 'totalStockValue'
        ));
    }
}
