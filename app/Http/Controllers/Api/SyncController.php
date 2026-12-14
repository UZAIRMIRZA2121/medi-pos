<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    /**
     * Receive local changes and apply them to the cloud database
     */
    public function push(Request $request)
    {
        $request->validate(['user_id' => 'required']);
        $userId = $request->input('user_id');
        $payload = $request->input('payload', []);

        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user || !$user->sync_access) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized: Sync Access Revoked by Super Admin.'], 403);
        }
        
        DB::beginTransaction();
        try {
            foreach ($payload as $table => $records) {
                foreach ($records as $record) {
                    // Security: Enforce correct tenant ID
                    if (in_array($table, ['categories', 'medicines', 'suppliers', 'customers', 'shifts', 'sales', 'purchase_orders', 'staff', 'business_settings', 'print_settings', 'medicine_returns'])) {
                        $record['user_id'] = $userId;
                    } elseif ($table === 'expenses') {
                        $record['store_id'] = $userId;
                    }

                    if (in_array($table, ['business_settings', 'print_settings'])) {
                        $exists = DB::table($table)->where('user_id', $userId)->exists();
                        unset($record['id']); // Avoid ID conflicts for 1-to-1 tables
                        if ($exists) {
                            DB::table($table)->where('user_id', $userId)->update($record);
                        } else {
                            DB::table($table)->insert($record);
                        }
                    } else {
                        $exists = DB::table($table)->where('id', $record['id'])->exists();
                        if ($exists) {
                            DB::table($table)->where('id', $record['id'])->update($record);
                        } else {
                            DB::table($table)->insert($record);
                        }
                    }
                }
            }
            DB::commit();
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Check if user has sync access
     */
    public function checkAccess(Request $request)
    {
        $request->validate(['user_id' => 'required']);
        $userId = $request->input('user_id');

        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user || !$user->sync_access) {
            return response()->json([
                'status' => 'error', 
                'message' => 'Unauthorized: Sync Access Revoked by Super Admin.',
                'sync_access' => 0
            ], 403);
        }

        return response()->json([
            'status' => 'success', 
            'message' => 'User has sync access',
            'sync_access' => 1
        ]);
    }

    /**
     * Online license re-validation for offline client installs.
     * Records a check-in (to trace copied installs) and reports whether the
     * license was revoked with `php artisan license:cloud revoke`.
     */
    public function licenseCheck(Request $request)
    {
        $data = $request->validate([
            'license_id' => 'required|string|max:64',
            'customer_code' => 'required|string|max:64',
            'machine_id' => 'nullable|string|max:64',
            'store_user_id' => 'nullable|integer',
            'issued_at' => 'nullable|string|max:40',
            'app_version' => 'nullable|string|max:32',
            'signer' => 'nullable|string|max:16',
        ]);
        $code = strtoupper($data['customer_code']);
        $machine = $data['machine_id'] ?? 'unknown';
        $now = now();

        $existing = DB::table('license_checkins')
            ->where('license_id', $data['license_id'])
            ->where('machine_id', $machine)
            ->first();
        $row = [
            'customer_code' => $code,
            'store_user_id' => $data['store_user_id'] ?? null,
            'ip' => $request->ip(),
            'app_version' => $data['app_version'] ?? null,
            'last_seen_at' => $now,
            'updated_at' => $now,
        ];
        if ($existing) {
            DB::table('license_checkins')->where('id', $existing->id)->update($row + ['hits' => $existing->hits + 1]);
        } else {
            DB::table('license_checkins')->insert($row + [
                'license_id' => $data['license_id'],
                'machine_id' => $machine,
                'hits' => 1,
                'created_at' => $now,
            ]);
        }

        $issuedAt = !empty($data['issued_at']) ? \Illuminate\Support\Carbon::parse($data['issued_at']) : null;
        $revocation = DB::table('license_revocations')
            ->whereNull('restored_at')
            ->where('customer_code', $code)
            ->where(function ($q) use ($data, $issuedAt) {
                $q->where('license_id', $data['license_id'])
                  ->orWhere(function ($q) use ($issuedAt) {
                      $q->whereNull('license_id');
                      if ($issuedAt) {
                          $q->where('created_at', '>=', $issuedAt);
                      }
                  });
            })
            ->first();

        if ($revocation) {
            return response()->json([
                'license_status' => 'revoked',
                'message' => $revocation->reason ?: 'License revoked.',
                'server_time' => $now->toIso8601String(),
            ]);
        }

        // Licenses known to this server (admin panel). A license signed with
        // the online issuer key must be one of them: anything else was not
        // issued here (e.g. made with a stolen issuer key) and is refused.
        $issued = \App\Models\IssuedLicense::where('license_id', $data['license_id'])->first();
        if ($issued && !$issued->isActive()) {
            return response()->json([
                'license_status' => 'revoked',
                'message' => $issued->revoke_reason ?: 'License revoked.',
                'server_time' => $now->toIso8601String(),
            ]);
        }
        $issuedHere = $issued
            && strtoupper($issued->customer_code) === $code
            && \App\Services\License\LicenseCrypto::normalizeMachineId($issued->machine_id) === \App\Services\License\LicenseCrypto::normalizeMachineId($machine);
        if (($data['signer'] ?? 'master') === 'online' && !$issuedHere) {
            return response()->json([
                'license_status' => 'revoked',
                'message' => 'This license is not registered with MediPOS.',
                'server_time' => $now->toIso8601String(),
            ]);
        }

        return response()->json([
            'license_status' => 'active',
            'server_time' => $now->toIso8601String(),
        ]);
    }

    /**
     * Send cloud changes down to the local database
     */
    public function pull(Request $request)
    {
        $request->validate(['user_id' => 'required']);
        $userId = $request->input('user_id');
        $lastSync = $request->input('last_sync', '1970-01-01 00:00:00');

        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user || !$user->sync_access) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized: Sync Access Revoked by Super Admin.'], 403);
        }
        
        $tables = ['categories', 'suppliers', 'customers', 'medicines', 'shifts', 'sales', 'expenses', 'purchase_orders', 'staff', 'business_settings', 'print_settings', 'medicine_returns'];
        $changes = [];

        foreach ($tables as $table) {
            $query = DB::table($table)->where(function($q) use ($lastSync) {
                $q->whereNull('last_synced_at')
                  ->orWhere('updated_at', '>', $lastSync);
            });

            if ($table === 'expenses') {
                $query->where('store_id', $userId);
            } else {
                $query->where('user_id', $userId);
            }

            $records = $query->get();
                
            if ($records->isNotEmpty()) {
                $changes[$table] = $records;
            }
        }

        // Handle items which depend on parent tables
        $saleItems = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('sale_items.last_synced_at')
                  ->orWhere('sale_items.updated_at', '>', $lastSync);
            })
            ->select('sale_items.*')
            ->get();
        if ($saleItems->isNotEmpty()) {
            $changes['sale_items'] = $saleItems;
        }

        $poItems = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->where('purchase_orders.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('purchase_order_items.last_synced_at')
                  ->orWhere('purchase_order_items.updated_at', '>', $lastSync);
            })
            ->select('purchase_order_items.*')
            ->get();
        if ($poItems->isNotEmpty()) {
            $changes['purchase_order_items'] = $poItems;
        }

        $custLedgers = DB::table('customer_ledgers')
            ->join('customers', 'customer_ledgers.customer_id', '=', 'customers.id')
            ->where('customers.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('customer_ledgers.last_synced_at')
                  ->orWhere('customer_ledgers.updated_at', '>', $lastSync);
            })
            ->select('customer_ledgers.*')
            ->get();
        if ($custLedgers->isNotEmpty()) {
            $changes['customer_ledgers'] = $custLedgers;
        }

        $suppLedgers = DB::table('supplier_ledgers')
            ->join('suppliers', 'supplier_ledgers.supplier_id', '=', 'suppliers.id')
            ->where('suppliers.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('supplier_ledgers.last_synced_at')
                  ->orWhere('supplier_ledgers.updated_at', '>', $lastSync);
            })
            ->select('supplier_ledgers.*')
            ->get();
        if ($suppLedgers->isNotEmpty()) {
            $changes['supplier_ledgers'] = $suppLedgers;
        }

        $custPayments = DB::table('customer_payments')
            ->join('customers', 'customer_payments.customer_id', '=', 'customers.id')
            ->where('customers.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('customer_payments.last_synced_at')
                  ->orWhere('customer_payments.updated_at', '>', $lastSync);
            })
            ->select('customer_payments.*')
            ->get();
        if ($custPayments->isNotEmpty()) {
            $changes['customer_payments'] = $custPayments;
        }

        $saleRefunds = DB::table('sale_refunds')
            ->join('sales', 'sale_refunds.sale_id', '=', 'sales.id')
            ->where('sales.user_id', $userId)
            ->where(function($q) use ($lastSync) {
                $q->whereNull('sale_refunds.last_synced_at')
                  ->orWhere('sale_refunds.updated_at', '>', $lastSync);
            })
            ->select('sale_refunds.*')
            ->get();
        if ($saleRefunds->isNotEmpty()) {
            $changes['sale_refunds'] = $saleRefunds;
        }

        return response()->json([
            'status' => 'success',
            'changes' => $changes,
            'timestamp' => now()->toDateTimeString()
        ]);
    }

    /**
     * Verify credentials against the cloud database for new local logins
     */
    public function verifyLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $user = \App\Models\User::where('email', $request->email)->first();

        if ($user && \Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            $userData = $user->toArray();
            $userData['password'] = $user->password; // Explicitly include hashed password

            return response()->json([
                'status' => 'success',
                'user' => $userData
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Invalid credentials on live server.'
        ], 401);
    }

    /**
     * Verify staff credentials against the cloud database for new local logins
     */
    public function verifyStaff(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required'
        ]);

        $staff = \App\Models\Staff::where('email', $request->email)
            ->where('otp', $request->otp)
            ->first();

        if ($staff) {
            $user = \App\Models\User::find($staff->user_id);
            if ($user) {
                $userData = $user->toArray();
                $userData['password'] = $user->password;

                return response()->json([
                    'status' => 'success',
                    'staff' => $staff->toArray(),
                    'user' => $userData
                ]);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Invalid staff credentials on live server.'
        ], 401);
    }
}
