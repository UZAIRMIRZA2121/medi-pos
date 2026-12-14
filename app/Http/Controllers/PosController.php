<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Medicine;
use App\Models\Customer;

class PosController extends Controller
{
    public function index() {
        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        if (!$activeShift) {
            return view('pos.open-shift');
        }
        $settings = auth()->user()->businessSetting;
        return view('pos.billing', compact('settings', 'activeShift'));
    }
    
    public function checkout(Request $request) {
        \App\Services\License\Checks\SaleSeal::verify();

        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        if (!$activeShift) {
            return response()->json(['message' => 'No active shift found. Please open a shift first.'], 422);
        }

        $data = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'discount_percent' => 'numeric|min:0|max:100',
            'tax_percent' => 'numeric|min:0|max:100',
            'paid_amount' => 'numeric|min:0',
            'payment_method' => 'string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|integer',
            'items.*.name' => 'nullable|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.dosage' => 'nullable|string',
            'adjust_ledger' => 'nullable|boolean',
            'invoice_id' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();
            
            $isEditing = !empty($data['invoice_id']);
            $sale = null;
            $oldLedgerCharge = 0;
            $oldCustomerId = null;
            $invoice_number = null;
            
            if ($isEditing) {
                $sale = Sale::where('invoice_number', $data['invoice_id'])->first();
                if (!$sale) {
                    throw new \Exception("Invoice not found for editing");
                }
                
                $invoice_number = $sale->invoice_number;
                $oldLedgerCharge = $sale->grand_total - $sale->paid_amount - $sale->due_amount + $sale->return_amount;
                $oldCustomerId = $sale->customer_id;
                
                // Revert stock for old items
                foreach ($sale->items as $oldItem) {
                    $med = Medicine::find($oldItem->medicine_id);
                    if ($med) {
                        $med->stock_quantity += $oldItem->quantity;
                        $med->save();

                        // Restock Batch
                        $restockQty = $oldItem->quantity;
                        $activeBatch = \App\Models\MedicineBatch::where('medicine_id', $med->id)
                            ->where('status', 'active')
                            ->orderBy('expiry_date', 'asc')
                            ->first();

                        if ($activeBatch) {
                            $activeBatch->increment('quantity', $restockQty);
                        } else {
                            $exhaustedBatch = \App\Models\MedicineBatch::where('medicine_id', $med->id)
                                ->where('status', 'exhausted')
                                ->orderBy('updated_at', 'desc')
                                ->first();

                            if ($exhaustedBatch) {
                                $exhaustedBatch->increment('quantity', $restockQty);
                                $exhaustedBatch->update(['status' => 'active']);
                                $med->update([
                                    'batch_number' => $exhaustedBatch->batch_number,
                                    'expiry_date' => $exhaustedBatch->expiry_date
                                ]);
                            }
                        }
                    }
                }
                $sale->items()->delete();
            }
            
            $subtotal = 0;
            $total_items = 0;
            $total_purchase = 0;
            $items_details = [];
            
            foreach ($data['items'] as $item) {
                // Use lockForUpdate to prevent race conditions during concurrent checkouts
                $medicine = Medicine::lockForUpdate()->find($item['medicine_id']);
                if (!$medicine) {
                    $name = $item['name'] ?? 'ID ' . $item['medicine_id'];
                    throw new \Exception("Medicine '{$name}' is no longer available. Please remove it from the cart.");
                }
                
                if ($medicine->stock_quantity < $item['quantity']) {
                    throw new \Exception("Not enough stock for {$medicine->name}");
                }
                
                $medicine->stock_quantity -= $item['quantity'];
                $medicine->save();

                // Calculate old stock before deduction
                $batches = \App\Models\MedicineBatch::where('medicine_id', $medicine->id)
                    ->whereIn('status', ['active', 'queued'])
                    ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
                    ->orderBy('expiry_date', 'asc')
                    ->get();
                    
                $totalBatchQty = $batches->sum('quantity');
                $oldStock = max(0, ($medicine->stock_quantity + $item['quantity']) - $totalBatchQty);

                $qtyToDeduct = $item['quantity'];

                // Deduct from old stock first
                if ($oldStock > 0) {
                    $deductedFromOld = min($oldStock, $qtyToDeduct);
                    $qtyToDeduct -= $deductedFromOld;
                }

                // Deduct remaining from batches
                foreach ($batches as $batch) {
                    if ($qtyToDeduct <= 0) break;
                    
                    if ($batch->quantity <= $qtyToDeduct) {
                        $qtyToDeduct -= $batch->quantity;
                        $batch->update(['quantity' => 0, 'status' => 'exhausted']);
                    } else {
                        $batch->decrement('quantity', $qtyToDeduct);
                        $qtyToDeduct = 0;
                    }
                }
                
                // Recalculate remaining old stock
                $currentTotalBatchQty = \App\Models\MedicineBatch::where('medicine_id', $medicine->id)
                    ->whereIn('status', ['active', 'queued'])
                    ->sum('quantity');
                $currentOldStock = max(0, $medicine->stock_quantity - $currentTotalBatchQty);
                
                $nextActiveBatch = \App\Models\MedicineBatch::where('medicine_id', $medicine->id)
                    ->whereIn('status', ['active', 'queued'])
                    ->where('quantity', '>', 0)
                    ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
                    ->orderBy('expiry_date', 'asc')
                    ->first();
                    
                if ($currentOldStock <= 0 && $nextActiveBatch) {
                    $nextActiveBatch->update(['status' => 'active']);
                    $medicine->update([
                        'batch_number' => $nextActiveBatch->batch_number,
                        'expiry_date' => $nextActiveBatch->expiry_date
                    ]);
                } else if ($currentOldStock > 0) {
                    // Old stock is active, so no batch number
                    $medicine->update(['batch_number' => null]);
                } else {
                    $medicine->update(['batch_number' => null]);
                }
                
                $custom_price = $item['unit_price'];
                $item_subtotal = $item['quantity'] * $custom_price;
                $subtotal += $item_subtotal;
                $total_items += $item['quantity'];
                $total_purchase += $item['quantity'] * $medicine->purchase_price;
                
                $items_details[] = [
                    'medicine_id' => $medicine->id,
                    'name' => $medicine->name, // For the frontend format
                    'price' => $custom_price,
                    'purchase_price' => $medicine->purchase_price,
                    'qty' => $item['quantity'],
                    'sub' => $item_subtotal,
                    'dosage' => $item['dosage'] ?? null
                ];
            }
            
            $discount_percent = $data['discount_percent'] ?? 0;
            $tax_percent = $data['tax_percent'] ?? 0;
            
            $discAmt = $subtotal * ($discount_percent / 100);
            $taxAmt = ($subtotal - $discAmt) * ($tax_percent / 100);
            $grand = $subtotal - $discAmt + $taxAmt;
            
            $profit = $grand - $total_purchase;
            
            $paid = $data['paid_amount'] ?? 0;
            if (empty($data['customer_id']) && $paid <= 0) {
                $paid = $grand;
            }
            $due = max(0, $grand - $paid);
            $ret = max(0, $paid - $grand);
            
            $origDue = $due;
            $adjust_ledger = !empty($data['adjust_ledger']) && !empty($data['customer_id']);
            if ($adjust_ledger) {
                if ($ret > 0) $ret = 0; // Not returned in cash
                if ($due > 0) $due = 0; // Charged to ledger
            }
            
            // Generate Invoice ID e.g., INV1004
            if (!$isEditing) {
                $storeSaleCount = Sale::count();
                $nextId = 1001 + $storeSaleCount;
                $invoice_number = 'INV' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            }
            
            $saleData = [
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => !empty($data['customer_id']) ? null : ($data['customer_name'] ?? null),
                'staff_id' => session('staff_id'),
                'shift_id' => $activeShift->id,
                'total_items' => $total_items,
                'subtotal' => $subtotal,
                'discount_percent' => $discount_percent,
                'tax_percent' => $tax_percent,
                'grand_total' => $grand,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'return_amount' => $ret,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'notes' => $data['notes'] ?? '',
                'profit' => $profit
            ];
            
            if ($isEditing) {
                $sale->update($saleData);
            } else {
                $saleData['invoice_number'] = $invoice_number;
                $sale = Sale::create($saleData);
            }
            
            foreach ($items_details as $detail) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'medicine_id' => $detail['medicine_id'],
                    'quantity' => $detail['qty'],
                    'unit_price' => $detail['price'],
                    'purchase_price' => $detail['purchase_price'],
                    'sale_price' => $detail['price'],
                    'subtotal' => $detail['sub'],
                    'dosage' => $detail['dosage']
                ]);
            }
            
            if (!empty($data['customer_id'])) {
                $customer = Customer::find($data['customer_id']);
                
                if ($isEditing && $oldCustomerId == $data['customer_id']) {
                    // Same customer, differential charge
                    $newLedgerCharge = $grand - $paid - $due + $ret;
                    $diff = $newLedgerCharge - $oldLedgerCharge;
                    if ($customer && abs($diff) > 0.001) {
                        $custBalance = $customer->balance;
                        \App\Models\CustomerLedger::create([
                            'customer_id' => $customer->id,
                            'shift_id' => $activeShift ? $activeShift->id : null,
                            'date' => date('Y-m-d'),
                            'type' => 'adjustment',
                            'reference_id' => $invoice_number,
                            'debit' => $diff > 0 ? $diff : 0,
                            'credit' => $diff < 0 ? abs($diff) : 0,
                            'balance' => $custBalance + $diff,
                            'notes' => 'Invoice adjusted ' . $invoice_number
                        ]);
                    }
                } else {
                    // New invoice OR new customer on edited invoice
                    if ($isEditing && $oldCustomerId && abs($oldLedgerCharge) > 0.001) {
                        $oldCust = Customer::find($oldCustomerId);
                        if ($oldCust) {
                            \App\Models\CustomerLedger::create([
                                'customer_id' => $oldCustomerId,
                                'shift_id' => $activeShift ? $activeShift->id : null,
                                'date' => date('Y-m-d'),
                                'type' => 'adjustment',
                                'reference_id' => $invoice_number,
                                'debit' => 0,
                                'credit' => $oldLedgerCharge,
                                'balance' => $oldCust->balance - $oldLedgerCharge,
                                'notes' => 'Invoice re-assigned ' . $invoice_number
                            ]);
                        }
                    }
                    
                    if ($customer && $grand > 0) {
                        $prevBalance = $customer->balance;
                        $newBalance = $prevBalance + $grand;
                        
                        \App\Models\CustomerLedger::create([
                            'customer_id' => $customer->id,
                            'shift_id' => $activeShift ? $activeShift->id : null,
                            'date' => date('Y-m-d'),
                            'type' => 'sale',
                            'reference_id' => $invoice_number,
                            'debit' => $grand,
                            'credit' => 0,
                            'balance' => $newBalance,
                            'notes' => 'Sale Invoice ' . $invoice_number
                        ]);
                        
                        $basePaid = $grand - $origDue;
                        $origRet = max(0, $paid - $grand);
                        
                        if ($basePaid > 0) {
                            $newBalance = $newBalance - $basePaid;
                            \App\Models\CustomerLedger::create([
                                'customer_id' => $customer->id,
                                'shift_id' => $activeShift ? $activeShift->id : null,
                                'date' => date('Y-m-d'),
                                'type' => 'payment',
                                'reference_id' => $invoice_number,
                                'debit' => 0,
                                'credit' => $basePaid,
                                'balance' => $newBalance,
                                'notes' => 'Payment for Invoice ' . $invoice_number
                            ]);
                        }
                        
                        if ($adjust_ledger && $origRet > 0) {
                            $newBalance = $newBalance - $origRet;
                            \App\Models\CustomerLedger::create([
                                'customer_id' => $customer->id,
                                'shift_id' => $activeShift ? $activeShift->id : null,
                                'date' => date('Y-m-d'),
                                'type' => 'advance',
                                'reference_id' => $invoice_number,
                                'debit' => 0,
                                'credit' => $origRet,
                                'balance' => $newBalance,
                                'notes' => 'Adjusted Return (Advance) for Invoice ' . $invoice_number
                            ]);
                        }
                    }
                }
            } else if ($isEditing && $oldCustomerId && abs($oldLedgerCharge) > 0.001) {
                // Changed to walk-in customer! Reverse old customer.
                $oldCust = Customer::find($oldCustomerId);
                if ($oldCust) {
                    \App\Models\CustomerLedger::create([
                        'customer_id' => $oldCustomerId,
                        'shift_id' => $activeShift ? $activeShift->id : null,
                        'date' => date('Y-m-d'),
                        'type' => 'adjustment',
                        'reference_id' => $invoice_number,
                        'debit' => 0,
                        'credit' => $oldLedgerCharge,
                        'balance' => $oldCust->balance - $oldLedgerCharge,
                        'notes' => 'Invoice converted to walk-in ' . $invoice_number
                    ]);
                }
            }
            DB::commit();
            
            $settings = \App\Models\BusinessSetting::where('user_id', auth()->id())->first();
            if ($settings && $settings->fbr_enabled) {
                $fbrService = new \App\Services\FBRService($settings);
                $fbrService->submitInvoice($sale);
                $sale->refresh();
            }

            if ($settings && $settings->whatsapp_enabled) {
                \App\Jobs\SendWhatsAppInvoiceJob::dispatch($sale, $settings);
            }
            
            $customer = !empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
            
            // Format to match what script.js showInvoiceModal expects
            return response()->json([
                'id' => $invoice_number,
                'custId' => $sale->customer_id,
                'custName' => $customer ? $customer->name : (!empty($data['customer_name']) ? $data['customer_name'] : 'Walk-in Customer'),
                'items' => $items_details,
                'subtotal' => $subtotal,
                'discount' => $discount_percent,
                'tax' => $tax_percent,
                'discAmt' => $discAmt,
                'taxAmt' => $taxAmt,
                'grand' => $grand,
                'paid' => $paid,
                'due' => $due,
                'ret' => $ret,
                'ledger_deduction' => (isset($adjust_ledger) && $adjust_ledger && isset($origDue) && $origDue > 0) ? $origDue : 0,
                'ledger_advance' => (isset($adjust_ledger) && $adjust_ledger && isset($origRet) && $origRet > 0) ? $origRet : 0,
                'payment' => $data['payment_method'] ?? 'cash',
                'notes' => $data['notes'] ?? '',
                'date' => $sale->created_at->toISOString(),
                'cashier' => session()->has('staff_name') ? session('staff_name') : 'Admin',
                'fbr_invoice_number' => $sale->fbr_invoice_number

            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
