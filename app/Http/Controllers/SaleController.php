<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Sale;

class SaleController extends Controller
{
    use \App\Services\License\Checks\GuardsLicense;

    public function index() { \App\Services\License\Checks\ReportSeal::verify(); return view('sales.index'); }
    public function invoices() { $this->guardLicense(); return view('sales.invoices'); }
    
    public function apiIndex(Request $request) {
        $this->guardLicense();
        // Plain query-builder rows (no Eloquent models) keep this fast for stores
        // with thousands of invoices. toBase() still applies the store tenant scope.
        $query = Sale::query()
            ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
            ->leftJoin('staff', 'staff.id', '=', 'sales.staff_id')
            ->select('sales.*', 'customers.name as rel_customer_name', 'staff.name as rel_staff_name')
            ->orderBy('sales.id', 'desc');

        // When a date range or search is requested, return every matching sale
        // (the 500-row cap would otherwise hide older invoices for busy stores).
        $from = $request->query('from');
        $to = $request->query('to');
        $search = trim((string) $request->query('q', ''));
        $tz = config('app.timezone');
        if ($from || $to) {
            try {
                if ($from) $query->where('sales.created_at', '>=', \Carbon\Carbon::parse($from)->setTimezone($tz));
                if ($to) $query->where('sales.created_at', '<=', \Carbon\Carbon::parse($to)->setTimezone($tz));
            } catch (\Exception $e) {
                return response()->json(['message' => 'Invalid date range'], 422);
            }
        }
        if ($search !== '') {
            // Same rule as the page's own filter: invoice number, or the displayed
            // customer name (linked customer, else typed name, else "Walk-in Customer").
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search) . '%';
            $matchesWalkIn = stripos('Walk-in Customer', $search) !== false;
            $query->where(function ($w) use ($like, $matchesWalkIn) {
                $w->where('sales.invoice_number', 'like', $like)
                  ->orWhere('customers.name', 'like', $like)
                  ->orWhere(function ($x) use ($like) {
                      $x->whereNull('customers.id')->where('sales.customer_name', 'like', $like);
                  });
                if ($matchesWalkIn) {
                    $w->orWhere(function ($x) {
                        $x->whereNull('customers.id')->where(function ($y) {
                            $y->whereNull('sales.customer_name')->orWhere('sales.customer_name', '');
                        });
                    });
                }
            });
        }
        if (!$from && !$to && $search === '') {
            $query->limit(500);
        }

        $sales = $query->toBase()->get();

        // Load all items for these sales in a few queries, grouped by sale.
        $itemsBySale = [];
        foreach (array_chunk($sales->pluck('id')->all(), 2000) as $saleIds) {
            // Deleted medicines keep their name on old invoices; medicines from
            // another store are never exposed.
            $rows = \DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->leftJoin('medicines', function ($join) {
                    $join->on('medicines.id', '=', 'sale_items.medicine_id')
                         ->on('medicines.user_id', '=', 'sales.user_id');
                })
                ->whereIn('sale_items.sale_id', $saleIds)
                ->orderBy('sale_items.id')
                ->get(['sale_items.sale_id', 'sale_items.medicine_id', 'sale_items.unit_price', 'sale_items.quantity',
                       'sale_items.subtotal', 'sale_items.dosage', 'medicines.name as medicine_name']);
            foreach ($rows as $item) {
                $itemsBySale[$item->sale_id][] = [
                    'medicine_id' => $item->medicine_id,
                    'name' => $item->medicine_name ?? 'Unknown Medicine',
                    'price' => $item->unit_price,
                    'qty' => $item->quantity,
                    'sub' => $item->subtotal,
                    'dosage' => $item->dosage
                ];
            }
        }

        // Plain DateTime with reused zones is ~10x faster than Carbon::parse per row.
        $appTz = new \DateTimeZone($tz);
        $utc = new \DateTimeZone('UTC');

        $formatted = $sales->map(function ($sale) use ($itemsBySale, $appTz, $utc) {
            $discAmt = $sale->subtotal * ($sale->discount_percent / 100);
            $taxAmt = ($sale->subtotal - $discAmt) * ($sale->tax_percent / 100);

            return [
                'id' => $sale->invoice_number,
                'custId' => $sale->customer_id,
                'custName' => $sale->rel_customer_name ?? (!empty($sale->customer_name) ? $sale->customer_name : 'Walk-in Customer'),
                'items' => $itemsBySale[$sale->id] ?? [],
                'subtotal' => (float)$sale->subtotal,
                'discount' => (float)$sale->discount_percent,
                'tax' => (float)$sale->tax_percent,
                'discAmt' => (float)$discAmt,
                'taxAmt' => (float)$taxAmt,
                'grand' => (float)$sale->grand_total,
                'paid' => (float)$sale->paid_amount,
                'due' => (float)$sale->due_amount,
                'ret' => (float)$sale->return_amount,
                'payment' => $sale->payment_method,
                'status' => $sale->status,
                'profit' => (float)$sale->profit,
                'notes' => $sale->notes,
                'date' => (new \DateTime($sale->created_at, $appTz))->setTimezone($utc)->format('Y-m-d\TH:i:s.u\Z'),
                'cashier' => $sale->rel_staff_name ?? 'Admin',
                'fbr_invoice_number' => $sale->fbr_invoice_number
            ];
        });

        return response()->json($formatted);
    }
    public function refund(Request $request, $id) {
        \App\Services\License\Checks\SaleSeal::verify();
        $sale = Sale::where('invoice_number', $id)->firstOrFail();
        $type = $request->input('type');
        
        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();

        \DB::beginTransaction();
        try {
            $oldGrandTotal = $sale->grand_total;
            $oldPaid = $sale->paid_amount;
            $oldDue = $sale->due_amount;
            $oldRet = $sale->return_amount;
            $oldLedgerCharge = $oldGrandTotal - $oldPaid - $oldDue + $oldRet;
            $wasLedgerInvolved = (abs($oldLedgerCharge) > 0.001);

            if ($type === 'full') {
                foreach ($sale->items as $item) {
                    $med = \App\Models\Medicine::find($item->medicine_id);
                    if ($med) {
                        $med->increment('stock_quantity', $item->quantity);

                        // Restock Batch
                        $restockQty = $item->quantity;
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
                
                $sale->status = 'refunded';
                
                // For full refund, if ledger was involved, credit back the entire original grand total
                $ledgerAdjustment = $wasLedgerInvolved ? $oldGrandTotal : 0;
                
                // Save cash refund record if it is a cash payment and not ledger
                $cashReturned = ($sale->payment_method === 'cash' && !$wasLedgerInvolved) ? ($oldPaid - $oldRet) : 0;
                if ($cashReturned > 0) {
                    \App\Models\SaleRefund::create([
                        'sale_id' => $sale->id,
                        'shift_id' => $activeShift ? $activeShift->id : null,
                        'amount' => $cashReturned
                    ]);
                    
                    $sale->return_amount = $sale->paid_amount;
                }
                
                $sale->save();
                
                $msg = 'Refund processed successfully. Invoice was fully refunded.';
            } else {
                $itemsToRefund = [];
                foreach ($request->input('items', []) as $reqItem) {
                    $originalItem = $sale->items()->where('medicine_id', $reqItem['medicine_id'])->first();
                    if ($originalItem && $reqItem['refund_qty'] > 0) {
                        $itemsToRefund[] = [
                            'medicine_id' => $originalItem->medicine_id,
                            'refund_qty' => min($reqItem['refund_qty'], $originalItem->quantity),
                            'unit_price' => $originalItem->unit_price
                        ];
                    }
                }

                if (count($itemsToRefund) === 0) {
                    return response()->json(['success' => false, 'message' => 'No items to refund.']);
                }

                $newPaidAmt = $request->input('paid_amount');
                if (!is_null($newPaidAmt) && $newPaidAmt !== '') {
                    $sale->paid_amount = $newPaidAmt;
                }

                foreach ($itemsToRefund as $refData) {
                    $med = \App\Models\Medicine::find($refData['medicine_id']);
                    if ($med) {
                        $med->increment('stock_quantity', $refData['refund_qty']);

                        // Restock Batch
                        $restockQty = $refData['refund_qty'];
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

                    $originalItem = $sale->items()->where('medicine_id', $refData['medicine_id'])->first();
                    if ($originalItem) {
                        $originalItem->quantity -= $refData['refund_qty'];
                        $originalItem->subtotal = $originalItem->quantity * $originalItem->unit_price;
                        $originalItem->save();

                        if ($originalItem->quantity <= 0) {
                            $originalItem->delete();
                        }
                    }
                }

                // Recalculate sale totals
                $newSubtotal = $sale->items()->sum('subtotal');
                $newTotalQty = $sale->items()->sum('quantity');

                $discAmt = $newSubtotal * ($sale->discount_percent / 100);
                $taxAmt = ($newSubtotal - $discAmt) * ($sale->tax_percent / 100);
                $newGrandTotal = $newSubtotal - $discAmt + $taxAmt;

                $sale->total_items = $newTotalQty;
                $sale->subtotal = $newSubtotal;
                $sale->grand_total = $newGrandTotal;
                
                $newPaid = $newPaidAmt !== null && $newPaidAmt !== '' ? (float)$newPaidAmt : (float)$oldPaid;
                $sale->paid_amount = $newPaid;

                if ($wasLedgerInvolved && $sale->customer_id) {
                    $newDue = 0;
                    $newRet = 0;
                } else {
                    $newDue = max(0, $newGrandTotal - $newPaid);
                    $newRet = max(0, $newPaid - $newGrandTotal);
                }
                
                $sale->due_amount = $newDue;
                $sale->return_amount = $newRet;
                
                $newLedgerCharge = $newGrandTotal - $newPaid - $newDue + $newRet;
                $ledgerAdjustment = $oldLedgerCharge - $newLedgerCharge;

                if ($newTotalQty <= 0) {
                    $sale->status = 'refunded';
                    $msg = 'Refund processed successfully. Invoice was fully refunded.';
                } else {
                    $msg = 'Refund processed successfully. Invoice updated.';
                }
                $sale->save();
                
                // Save cash refund record if it is a cash payment and not ledger
                $cashReturned = ($sale->payment_method === 'cash' && !$wasLedgerInvolved) ? ($newRet - $oldRet) : 0;
                if ($cashReturned > 0) {
                    \App\Models\SaleRefund::create([
                        'sale_id' => $sale->id,
                        'shift_id' => $activeShift ? $activeShift->id : null,
                        'amount' => $cashReturned
                    ]);
                }
            }

            if ($sale->customer_id && abs($ledgerAdjustment) > 0.001) {
                $customer = \App\Models\Customer::find($sale->customer_id);
                if ($customer) {
                    $prevBalance = $customer->balance;
                    $newBalance = $prevBalance - $ledgerAdjustment;
                    
                    \App\Models\CustomerLedger::create([
                        'customer_id' => $customer->id,
                        'shift_id' => $activeShift ? $activeShift->id : null,
                        'date' => date('Y-m-d'),
                        'type' => 'refund',
                        'reference_id' => $sale->invoice_number,
                        'debit' => $ledgerAdjustment < 0 ? abs($ledgerAdjustment) : 0,
                        'credit' => $ledgerAdjustment > 0 ? $ledgerAdjustment : 0,
                        'balance' => $newBalance,
                        'notes' => 'Refund / Adjustment for Invoice ' . $sale->invoice_number
                    ]);
                }
            }
                
            \DB::commit();
            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error processing refund: ' . $e->getMessage()]);
        }
    }
    public function editInvoice(Request $request, $id) {
        \App\Services\License\Checks\SaleSeal::verify();
        $sale = Sale::where('invoice_number', $id)->firstOrFail();
        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();

        $request->validate([
            'discount_percent' => 'numeric|min:0|max:100',
            'tax_percent' => 'numeric|min:0|max:100',
            'paid_amount' => 'numeric|min:0'
        ]);

        $oldGrandTotal = $sale->grand_total;
        $oldPaidAmount = $sale->paid_amount;

        $sale->discount_percent = $request->input('discount_percent', $sale->discount_percent);
        $sale->tax_percent = $request->input('tax_percent', $sale->tax_percent);
        $sale->paid_amount = $request->input('paid_amount', $sale->paid_amount);

        // Recalculate totals
        $subtotal = $sale->subtotal;
        $discAmt = $subtotal * ($sale->discount_percent / 100);
        $taxAmt = ($subtotal - $discAmt) * ($sale->tax_percent / 100);
        $grandTotal = $subtotal - $discAmt + $taxAmt;

        $sale->grand_total = $grandTotal;

        if ($sale->paid_amount >= $grandTotal) {
            $sale->return_amount = $sale->paid_amount - $grandTotal;
            $sale->due_amount = 0;
        } else {
            $sale->due_amount = $grandTotal - $sale->paid_amount;
            $sale->return_amount = 0;
        }

        $sale->save();

        if ($sale->customer_id) {
            $customer = \App\Models\Customer::find($sale->customer_id);
            if ($customer) {
                // Handle Grand Total Change (Discount / Tax changed)
                $diffTotal = $grandTotal - $oldGrandTotal;
                if (abs($diffTotal) > 0.01) {
                    $prevBalance = $customer->balance;
                    $newBalance = $prevBalance + $diffTotal;
                    
                    \App\Models\CustomerLedger::create([
                        'customer_id' => $customer->id,
                        'shift_id' => $activeShift ? $activeShift->id : null,
                        'date' => date('Y-m-d'),
                        'type' => $diffTotal > 0 ? 'sale' : 'refund',
                        'reference_id' => $sale->invoice_number,
                        'debit' => $diffTotal > 0 ? $diffTotal : 0,
                        'credit' => $diffTotal < 0 ? abs($diffTotal) : 0,
                        'balance' => $newBalance,
                        'notes' => 'Invoice Adjustment ' . $sale->invoice_number
                    ]);
                }

                // Handle New Payment
                $newPayment = $sale->paid_amount - $oldPaidAmount;
                if ($newPayment > 0) {
                    // Only credit up to the actual due change if we need to avoid overpaying, 
                    // but since return_amount handles overpay, we just consider payment up to old due.
                    $actualPayment = min($newPayment, $oldGrandTotal - $oldPaidAmount);
                    if ($actualPayment > 0) {
                        $prevBalance = $customer->balance;
                        $newBalance = $prevBalance - $actualPayment;
                        \App\Models\CustomerLedger::create([
                            'customer_id' => $customer->id,
                            'shift_id' => $activeShift ? $activeShift->id : null,
                            'date' => date('Y-m-d'),
                            'type' => 'payment',
                            'reference_id' => $sale->invoice_number,
                            'debit' => 0,
                            'credit' => $actualPayment,
                            'balance' => $newBalance,
                            'notes' => 'Payment added to Invoice ' . $sale->invoice_number
                        ]);
                    }
                }
            }
        }

        return response()->json(['success' => true, 'message' => 'Invoice updated successfully.']);
    }
}
