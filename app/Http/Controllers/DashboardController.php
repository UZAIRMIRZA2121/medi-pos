<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Medicine;
use App\Models\Category;
use App\Models\Sale;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        \App\Services\License\Checks\ReportSeal::verify();

        $settings = \App\Models\BusinessSetting::where('user_id', auth()->id())->first();
        $dayOpening = $settings->day_opening ?? 1;

        if ($request->has('start_date') && $request->has('end_date')) {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
        } else {
            $endDate = Carbon::now()->endOfDay();
            if (Carbon::now()->day >= $dayOpening) {
                $startDate = Carbon::now()->startOfMonth()->addDays($dayOpening - 1)->startOfDay();
            } else {
                $startDate = Carbon::now()->subMonth()->startOfMonth()->addDays($dayOpening - 1)->startOfDay();
            }
        }
        
        $filterStartDate = $startDate->format('Y-m-d');
        $filterEndDate = $endDate->format('Y-m-d');
        $totalMedicines = Medicine::where('user_id', auth()->id())->count();
        $totalCategories = Category::where('user_id', auth()->id())->count();
        
        $lowStockCount = Medicine::where('user_id', auth()->id())->whereColumn('stock_quantity', '<=', 'low_stock_level')->count();
        $expiredCount = Medicine::where('user_id', auth()->id())->whereDate('expiry_date', '<', Carbon::today())->count();
        
        $totalInvoices = Sale::where('user_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->count();
        
        $totalSales = Sale::where('user_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->sum('grand_total');
        $totalRefund = Sale::where('user_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->where('status' , 'refunded')->sum('return_amount');
        $actualSale = $totalSales - $totalRefund;
        $totalEarning = Sale::where('user_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->where('status', '!=', 'refunded')->sum('profit');
        
        $totalExpense = \App\Models\Expense::where('store_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->where('status' , 'paid')->sum('amount');
        $actualEarning = $totalEarning - $totalExpense;
      
        $recentSales = Sale::with('customer')->where('user_id', auth()->id())->whereBetween('created_at', [$startDate, $endDate])->orderBy('created_at', 'desc')->take(8)->get();
        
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
        
        // Waiting batches are worth their own price, not the price being sold now.
        $queued = \App\Models\MedicineBatch::join('medicines', 'medicines.id', '=', 'medicine_batches.medicine_id')
            ->where('medicines.user_id', auth()->id())->whereNull('medicines.deleted_at')
            ->where('medicine_batches.status', 'queued')->where('medicine_batches.quantity', '>', 0)
            ->selectRaw('
                SUM(medicine_batches.quantity * (COALESCE(medicine_batches.purchase_price, medicines.purchase_price) - medicines.purchase_price)) as purchase_diff,
                SUM(medicine_batches.quantity * (COALESCE(medicine_batches.sale_price, medicines.sale_price) - medicines.sale_price)) as sale_diff
            ')->first();
        $totalStockValuePurchase = ($stockValue->total_purchase_value ?? 0) + ($queued->purchase_diff ?? 0);
        $totalStockValueSale = ($stockValue->total_sale_value ?? 0) + ($queued->sale_diff ?? 0);
            
        return view('dashboard.index', compact(
            'totalMedicines', 'totalCategories', 'lowStockCount', 'expiredCount',
            'totalInvoices', 'recentSales', 'lowStockItems', 'expiringItems',
            'subscription', 'totalSales', 'totalRefund', 'actualSale', 'totalEarning', 'totalExpense', 'actualEarning', 'totalStockValuePurchase', 'totalStockValueSale', 'filterStartDate', 'filterEndDate'
        ));
    }
}
