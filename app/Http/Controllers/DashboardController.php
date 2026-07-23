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
        $totalMedicines = Medicine::where('user_id', auth()->id())->count();
        $totalCategories = Category::where('user_id', auth()->id())->count();
        
        $lowStockCount = Medicine::where('user_id', auth()->id())->whereColumn('stock_quantity', '<=', 'low_stock_level')->count();
        $expiredCount = Medicine::where('user_id', auth()->id())->whereDate('expiry_date', '<', Carbon::today())->count();
        
        $todaySalesSum = Sale::where('user_id', auth()->id())->whereDate('created_at', Carbon::today())->sum('grand_total');
        $totalInvoices = Sale::where('user_id', auth()->id())->count();
        
        $totalSales = Sale::where('user_id', auth()->id())->sum('grand_total');
        $totalRefund = Sale::where('user_id', auth()->id())->where('status' , 'refunded')->sum('return_amount');
        $actualSale = $totalSales - $totalRefund;
        $totalEarning = Sale::where('user_id', auth()->id())->where('status', '!=', 'refunded')->sum('profit');
        
        $totalExpense = \App\Models\Expense::where('store_id', auth()->id())->where('status' , 'paid')->sum('amount');
        $actualEarning = $totalEarning - $totalExpense;
      
        $recentSales = Sale::with('customer')->where('user_id', auth()->id())->orderBy('created_at', 'desc')->take(8)->get();
        
        $lowStockItems = Medicine::where('user_id', auth()->id())->whereColumn('stock_quantity', '<=', 'low_stock_level')->take(5)->get();
        
        $expiringItems = Medicine::where('user_id', auth()->id())->whereDate('expiry_date', '>=', Carbon::today())
            ->whereDate('expiry_date', '<=', Carbon::today()->addDays(30))
            ->take(5)
            ->get();
            
        $subscription = \App\Models\Subscription::with('package')
            ->where('user_id', auth()->id())
            ->where('status', 'active')
            ->latest()
            ->first();
            
        $stockValue = Medicine::selectRaw('
            SUM(stock_quantity * purchase_price) as total_purchase_value,
            SUM(stock_quantity * sale_price) as total_sale_value
        ')->where('user_id', auth()->id())->first();
        
        $totalStockValuePurchase = $stockValue->total_purchase_value ?? 0;
        $totalStockValueSale = $stockValue->total_sale_value ?? 0;
            
        return view('dashboard.index', compact(
            'totalMedicines', 'totalCategories', 'lowStockCount', 'expiredCount',
            'totalInvoices', 'recentSales', 'lowStockItems', 'expiringItems',
            'subscription', 'totalSales', 'totalRefund', 'actualSale', 'totalEarning', 'totalExpense', 'actualEarning', 'totalStockValuePurchase', 'totalStockValueSale'
        ));
    }
}
