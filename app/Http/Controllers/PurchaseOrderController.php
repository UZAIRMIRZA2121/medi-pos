<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    /** The batch made from an order line (older batches only share the batch number). */
    private function batchOf($order, $item, ?string $batchNumber) {
        return \App\Models\MedicineBatch::where('purchase_order_item_id', $item->id)->first()
            ?? \App\Models\MedicineBatch::where('medicine_id', $item->medicine_id)
                ->whereNull('purchase_order_item_id')
                ->where('batch_number', $batchNumber ?: $order->order_number . '-' . $item->id)
                ->first();
    }

    /** Pack prices typed on the order => batch prices (pack and single unit). */
    private function batchPrices($medicine, $packPurchase, $packSale): array {
        $perPack = $medicine->items_per_pack > 0 ? $medicine->items_per_pack : 1;
        $prices = [];
        if ($packPurchase !== null && $packPurchase !== '') {
            $prices += ['pack_purchase_price' => $packPurchase, 'purchase_price' => $packPurchase / $perPack];
        }
        if ($packSale > 0) {
            $prices += ['pack_sale_price' => $packSale, 'sale_price' => $packSale / $perPack];
        }
        return $prices;
    }

    public function index(Request $request) {
        $query = \App\Models\PurchaseOrder::with('supplier')
            ->where('user_id', auth()->id());
            
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }
            
        $orders = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $suppliers = \App\Models\Supplier::where('user_id', auth()->id())->orderBy('name')->get();
            
        return view('purchase_orders.index', compact('orders', 'suppliers'));
    }

    public function show($id) {
        $order = \App\Models\PurchaseOrder::with(['supplier', 'items.medicine'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);
            
        // The edit form must show the price of this order's batch, not the price being sold now.
        foreach ($order->items as $item) {
            $batch = $this->batchOf($order, $item, $item->batch_number);
            $item->setAttribute('batch_sale_price', $batch ? $batch->pack_sale_price : null);
        }

        return response()->json($order);
    }

    public function receive(Request $request, $id) {
        $order = \App\Models\PurchaseOrder::with(['items.medicine', 'supplier'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        if ($order->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Order is already processed.']);
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            foreach ($order->items as $item) {
                if ($item->medicine) {
                    $units = ($item->quantity + $item->bonus_quantity) * ($item->medicine->items_per_pack ?: 1);
                    $stock = new \App\Services\Stock\BatchStock();
                    $medicine = $stock->lock($item->medicine_id);

                    // Sale price typed while the order was pending waits in an empty batch.
                    $draft = \App\Models\MedicineBatch::where('purchase_order_item_id', $item->id)->where('quantity', 0)->first();
                    $packSale = $draft ? $draft->pack_sale_price : null;
                    if ($draft) $draft->delete();

                    $stock->receive($medicine, (int) $units, [
                        'batch_number' => $item->batch_number ?: $order->order_number . '-' . $item->id,
                        'expiry_date' => $item->expiry_date ?: $medicine->expiry_date,
                        'purchase_order_item_id' => $item->id,
                    ] + $this->batchPrices($medicine, $item->purchase_price > 0 ? $item->purchase_price : null, $packSale));

                    if ($medicine->pack_stock_quantity !== null) {
                        $medicine->increment('pack_stock_quantity', $item->quantity + $item->bonus_quantity);
                    }
                }
            }
            $order->update(['status' => 'received']);

            $activeShiftId = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->value('id');

            $details = [];
            foreach ($order->items as $item) {
                if ($item->medicine) {
                    $details[] = $item->quantity . 'x ' . $item->medicine->name;
                }
            }
            $descStr = 'Items: ' . implode(', ', $details);

            // \App\Models\Expense::create([
            //     'store_id' => auth()->id(),
            //     'shift_id' => $activeShiftId,
            //     'name' => 'Purchase Order ' . $order->order_number . ' (' . ($order->supplier->name ?? 'Supplier') . ')',
            //     'amount' => $order->total_amount,
            //     'desc' => $descStr,
            //     'status' => 'pending'
            // ]);

            if ($order->supplier_id) {
                $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $order->supplier_id)
                    ->orderBy('id', 'desc')->first();
                $prevBalance = $lastLedger ? $lastLedger->balance : 0;

                $paidAmount = $request->input('paid_amount', 0);
                $creditAmount = $order->net_total > 0 ? $order->net_total : $order->total_amount; // amount owed to supplier for purchase
                $newBalance = $prevBalance + $creditAmount;

                \App\Models\SupplierLedger::create([
                    'supplier_id' => $order->supplier_id,
                    'shift_id' => $activeShiftId,
                    'date' => date('Y-m-d'),
                    'type' => 'purchase',
                    'reference_id' => $order->order_number,
                    'credit' => $creditAmount,
                    'debit' => 0,
                    'balance' => $newBalance,
                    'notes' => 'Purchase Order Received'
                ]);

                if ($paidAmount > 0) {
                    $newBalance = $newBalance - $paidAmount;
                    \App\Models\SupplierLedger::create([
                        'supplier_id' => $order->supplier_id,
                        'shift_id' => $activeShiftId,
                        'date' => date('Y-m-d'),
                        'type' => 'payment',
                        'reference_id' => $order->order_number,
                        'credit' => 0,
                        'debit' => $paidAmount,
                        'balance' => $newBalance,
                        'notes' => 'Paid for Purchase Order ' . $order->order_number
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => 'Order marked as received and ledger updated.']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    public function store(Request $request) {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'items' => 'required|array',
            'items.*.id' => 'required|exists:medicines,id',
            'items.*.qty' => 'required|numeric|min:0.01'
        ]);

        $supplier = \App\Models\Supplier::findOrFail($request->supplier_id);
        
        // Generate Order Number
        $latestOrder = \App\Models\PurchaseOrder::where('user_id', auth()->id())->orderBy('id', 'desc')->first();
        $nextId = $latestOrder ? (int)str_replace('PO-', '', $latestOrder->order_number) + 1 : 1;
        $orderNumber = 'PO-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);

        $withholdingTax = $request->input('withholding_tax_amount', 0);
        $discount = $request->input('discount_amount', 0);
        $paidAmount = $request->input('paid_amount', 0);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $order = \App\Models\PurchaseOrder::create([
                'user_id' => auth()->id(),
                'supplier_id' => $supplier->id,
                'order_number' => $orderNumber,
                'status' => 'received', // Immediately marked as received
                'total_items' => count($request->items),
                'total_amount' => 0,
                'withholding_tax_amount' => $withholdingTax,
                'discount_amount' => $discount,
                'net_total' => 0,
                'notes' => $request->notes
            ]);

            $totalAmount = 0;

            foreach ($request->items as $item) {
                $stock = new \App\Services\Stock\BatchStock();
                $medicine = $stock->lock($item['id']);
                if ($medicine) {
                    $price = isset($item['purchase_price']) ? $item['purchase_price'] : ($medicine->pack_purchase_price > 0 ? $medicine->pack_purchase_price : ($medicine->purchase_price * ($medicine->items_per_pack ?: 1)));
                    $subtotal = $price * $item['qty'];
                    $totalAmount += $subtotal;

                    $bonusQty = isset($item['bonus']) ? (int)$item['bonus'] : 0;
                    
                    $batchNumber = !empty($item['batch']) ? $item['batch'] : $order->order_number . '-' . $medicine->id . rand(100, 999);
                    $expiryDate = !empty($item['expiry_date']) ? $item['expiry_date'] : $medicine->expiry_date;
                    
                    $poItem = \App\Models\PurchaseOrderItem::create([
                        'purchase_order_id' => $order->id,
                        'medicine_id' => $medicine->id,
                        'quantity' => $item['qty'],
                        'bonus_quantity' => $bonusQty,
                        'purchase_price' => $price,
                        'subtotal' => $subtotal,
                        'batch_number' => $batchNumber,
                        'expiry_date' => $expiryDate
                    ]);

                    // The batch keeps the new prices and expiry. They reach the medicine when this
                    // batch starts selling: at once if nothing older is left, otherwise after it.
                    $units = ($item['qty'] + $bonusQty) * ($medicine->items_per_pack ?: 1);
                    $stock->receive($medicine, (int) $units, [
                        'batch_number' => $batchNumber,
                        'expiry_date' => $expiryDate,
                        'purchase_order_item_id' => $poItem->id,
                    ] + $this->batchPrices($medicine, $price, $item['sale_price'] ?? null));

                    if ($medicine->pack_stock_quantity !== null) {
                        $medicine->increment('pack_stock_quantity', $item['qty'] + $bonusQty);
                    }
                }
            }

            $netTotal = $totalAmount - $withholdingTax - $discount;
            $order->update([
                'total_amount' => $totalAmount,
                'net_total' => $netTotal
            ]);

            // --- LEDGER LOGIC ---
            if ($request->boolean('adjust_ledger', true)) {
                $activeShiftId = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->value('id');

                $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)
                    ->orderBy('id', 'desc')->first();
                $prevBalance = $lastLedger ? $lastLedger->balance : 0;

                $creditAmount = $netTotal > 0 ? $netTotal : $totalAmount;
                $newBalance = $prevBalance + $creditAmount;

                \App\Models\SupplierLedger::create([
                    'supplier_id' => $supplier->id,
                    'shift_id' => $activeShiftId,
                    'date' => date('Y-m-d'),
                    'type' => 'purchase',
                    'reference_id' => $order->order_number,
                    'credit' => $creditAmount,
                    'debit' => 0,
                    'balance' => $newBalance,
                    'notes' => 'Purchase Order ' . $order->order_number
                ]);

                if ($paidAmount > 0) {
                    $newBalance = $newBalance - $paidAmount;
                    \App\Models\SupplierLedger::create([
                        'supplier_id' => $supplier->id,
                        'shift_id' => $activeShiftId,
                        'date' => date('Y-m-d'),
                        'type' => 'payment',
                        'reference_id' => $order->order_number,
                        'credit' => 0,
                        'debit' => $paidAmount,
                        'balance' => $newBalance,
                        'notes' => 'Advance Paid for PO ' . $order->order_number
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'success' => true,
                'order_number' => $order->order_number,
                'message' => 'Purchase order created and received successfully.'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process purchase order: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id) {
        $order = \App\Models\PurchaseOrder::where('user_id', auth()->id())->findOrFail($id);
        
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:purchase_order_items,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.purchase_price' => 'nullable|numeric|min:0',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.expiry_date' => 'nullable|date'
        ]);
        
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $totalAmount = 0;
            
            foreach ($request->items as $itemData) {
                $item = \App\Models\PurchaseOrderItem::with('medicine')->where('purchase_order_id', $order->id)->find($itemData['id']);
                if ($item) {
                    $oldQty = $item->quantity;
                    $newQty = $itemData['qty'];
                    $oldBonusQty = $item->bonus_quantity;
                    $batch = $this->batchOf($order, $item, $item->batch_number);
                    $bonusQty = isset($itemData['bonus']) ? (int)$itemData['bonus'] : $item->bonus_quantity;
                    
                    $purchasePrice = isset($itemData['purchase_price']) && $itemData['purchase_price'] !== null ? $itemData['purchase_price'] : $item->purchase_price;
                    
                    $subtotal = $purchasePrice * $itemData['qty'];
                    $totalAmount += $subtotal;
                    
                    $newBatchNum = isset($itemData['batch']) ? $itemData['batch'] : $item->batch_number;
                    $newExpiryDate = isset($itemData['expiry_date']) ? $itemData['expiry_date'] : $item->expiry_date;
                    
                    $item->update([
                        'quantity' => $newQty,
                        'bonus_quantity' => $bonusQty,
                        'purchase_price' => $purchasePrice,
                        'subtotal' => $subtotal,
                        'batch_number' => $newBatchNum,
                        'expiry_date' => $newExpiryDate
                    ]);

                    if ($item->medicine) {
                        $stock = new \App\Services\Stock\BatchStock();
                        $medicine = $stock->lock($item->medicine_id);
                        $prices = $this->batchPrices($medicine, $itemData['purchase_price'] ?? null, $itemData['sale_price'] ?? null);

                        if ($order->status === 'received') {
                            $packsDiff = ($newQty - $oldQty) + ($bonusQty - $oldBonusQty);
                            $unitsDiff = (int) round($packsDiff * ($medicine->items_per_pack ?: 1));
                            if ($batch) {
                                // Only this batch changes; the medicine follows if it is the one being sold.
                                $stock->amend($medicine, $batch, $unitsDiff, $prices + array_filter([
                                    'batch_number' => $newBatchNum,
                                    'expiry_date' => $newExpiryDate,
                                ]));
                            } else {
                                $medicine->update($prices + ['stock_quantity' => $medicine->stock_quantity + $unitsDiff]);
                                $stock->settle($medicine);
                            }
                            if ($packsDiff != 0 && $medicine->pack_stock_quantity !== null) {
                                $medicine->increment('pack_stock_quantity', $packsDiff);
                            }
                        } elseif ($medicine->stock_quantity <= 0) {
                            $medicine->update($prices + array_filter(['expiry_date' => $itemData['expiry_date'] ?? null]));
                        } elseif ($prices) {
                            // Not received yet: old stock keeps its price, the new one waits in an empty batch.
                            \App\Models\MedicineBatch::updateOrCreate(
                                ['purchase_order_item_id' => $item->id],
                                $prices + ['medicine_id' => $medicine->id, 'quantity' => 0, 'status' => 'queued']
                            );
                        }
                    }
                }
            }
            
            $oldNetTotal = $order->net_total;
            $netTotal = $totalAmount - $order->withholding_tax_amount - $order->discount_amount;
            
            $order->update([
                'total_amount' => $totalAmount,
                'net_total' => $netTotal
            ]);
            
            if ($order->status === 'received' && $order->supplier_id && $oldNetTotal != $netTotal) {
                $activeShiftId = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->value('id');
                $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $order->supplier_id)
                    ->orderBy('id', 'desc')->first();
                $prevBalance = $lastLedger ? $lastLedger->balance : 0;
                
                $diff = $netTotal - $oldNetTotal;
                $newBalance = $prevBalance + $diff;
                
                \App\Models\SupplierLedger::create([
                    'supplier_id' => $order->supplier_id,
                    'shift_id' => $activeShiftId,
                    'date' => date('Y-m-d'),
                    'type' => $diff > 0 ? 'purchase' : 'reversal',
                    'reference_id' => $order->order_number,
                    'credit' => $diff > 0 ? $diff : 0,
                    'debit' => $diff < 0 ? abs($diff) : 0,
                    'balance' => $newBalance,
                    'notes' => 'Adjustment for Edited PO ' . $order->order_number
                ]);
            }
            
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => 'Purchase order updated successfully.']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to update order: ' . $e->getMessage()], 500);
        }
    }
    public function destroy($id)
    {
        $order = \App\Models\PurchaseOrder::with(['items.medicine'])->where('user_id', auth()->id())
            ->findOrFail($id);

        if ($order->status == 'received') {
            \Illuminate\Support\Facades\DB::beginTransaction();
            try {
                foreach ($order->items as $item) {
                    if ($item->medicine) {
                        $units = ($item->quantity + $item->bonus_quantity) * ($item->medicine->items_per_pack ?: 1);
                        $stock = new \App\Services\Stock\BatchStock();
                        $medicine = $stock->lock($item->medicine_id);
                        $batch = $this->batchOf($order, $item, $item->batch_number);
                        if ($batch) {
                            // The emptied batch is kept so a later refund can go back into it.
                            $stock->amend($medicine, $batch, -(int) $units, []);
                        } else {
                            $medicine->stock_quantity -= $units;
                            $medicine->save();
                            $stock->settle($medicine);
                        }
                        
                        if ($medicine->pack_stock_quantity !== null) {
                            $medicine->decrement('pack_stock_quantity', $item->quantity + $item->bonus_quantity);
                        }
                    }
                }

                // Revert Supplier Ledger if applicable
                if ($order->supplier_id) {
                    $activeShiftId = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->value('id');
                    $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $order->supplier_id)
                        ->orderBy('id', 'desc')->first();
                    $prevBalance = $lastLedger ? $lastLedger->balance : 0;
                    
                    $purchaseLedger = \App\Models\SupplierLedger::where('supplier_id', $order->supplier_id)
                        ->where('reference_id', $order->order_number)
                        ->where('type', 'purchase')
                        ->first();
                        
                    $paymentLedger = \App\Models\SupplierLedger::where('supplier_id', $order->supplier_id)
                        ->where('reference_id', $order->order_number)
                        ->where('type', 'payment')
                        ->first();
                        
                    $newBalance = $prevBalance;
                    
                    if ($purchaseLedger) {
                        $newBalance -= $purchaseLedger->credit;
                        \App\Models\SupplierLedger::create([
                            'supplier_id' => $order->supplier_id,
                            'shift_id' => $activeShiftId,
                            'date' => date('Y-m-d'),
                            'type' => 'reversal',
                            'reference_id' => $order->order_number,
                            'credit' => 0,
                            'debit' => $purchaseLedger->credit,
                            'balance' => $newBalance,
                            'notes' => 'Reversal of Deleted PO ' . $order->order_number
                        ]);
                    }
                    
                    if ($paymentLedger) {
                        $newBalance += $paymentLedger->debit;
                        \App\Models\SupplierLedger::create([
                            'supplier_id' => $order->supplier_id,
                            'shift_id' => $activeShiftId,
                            'date' => date('Y-m-d'),
                            'type' => 'reversal',
                            'reference_id' => $order->order_number,
                            'credit' => $paymentLedger->debit,
                            'debit' => 0,
                            'balance' => $newBalance,
                            'notes' => 'Reversal of Advance Payment for Deleted PO ' . $order->order_number
                        ]);
                    }
                }

                $order->items()->delete();
                $order->delete();
                
                \Illuminate\Support\Facades\DB::commit();
                return response()->json(['success' => true, 'message' => 'Purchase order and stock reversed successfully']);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Failed to delete order: ' . $e->getMessage()], 500);
            }
        } else {
            $order->items()->delete();
            $order->delete();
            return response()->json(['success' => true, 'message' => 'Purchase order deleted successfully']);
        }
    }
}
