<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index()
    {
        // Get non-seller users
        $users = User::with(['package', 'parent', 'subscriptions', 'businessSetting'])
            ->where('type', '!=', 'admin')
            ->where('type', '!=', 'seller')
            ->latest()
            ->get();
        $packages = \App\Models\Package::orderBy('name')->get();
        return view('admin.users.index', compact('users', 'packages'));
    }

    public function sellers()
    {
        $sellers = User::with(['package', 'parent', 'subscriptions'])
            ->where('type', 'seller')
            ->latest()
            ->get();
        $packages = \App\Models\Package::orderBy('name')->get();
        return view('admin.users.sellers', compact('sellers', 'packages'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'type' => ['required', 'string', 'in:admin,store,pharmacist,cashier'], // Adjust roles as per your system
            'password' => ['nullable', 'string', 'min:8'],
            'package_id' => ['nullable', 'integer'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'type' => $validated['type'],
            'package_id' => $validated['package_id'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $oldPackageId = $user->package_id;
        $user->update($data);

        // Manage subscription if package changed
        if ($oldPackageId != $user->package_id && $user->package_id) {
            $package = \App\Models\Package::find($user->package_id);
            if ($package) {
                // Mark previous active subscriptions as inactive
                \App\Models\Subscription::where('user_id', $user->id)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive']);

                // Determine end_date
                $endDate = null;
                if (!$package->lifetime_license && $package->billing_type !== 'one_time') {
                    if ($package->billing_type === 'monthly') {
                        $endDate = now()->addMonth();
                    } elseif ($package->billing_type === 'yearly') {
                        $endDate = now()->addYear();
                    }
                }

                \App\Models\Subscription::create([
                    'user_id' => $user->id,
                    'package_id' => $package->id,
                    'start_date' => now(),
                    'end_date' => $endDate,
                    'amount' => $package->price,
                    'status' => 'active',
                ]);
            }
        } elseif ($oldPackageId != $user->package_id && is_null($user->package_id)) {
            // Package was removed, cancel active subscriptions
            \App\Models\Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Toggle the active subscription via AJAX.
     */
    public function toggleSubscription(Request $request, User $user)
    {
        $subscription = \App\Models\Subscription::where('user_id', $user->id)->latest()->first();
        
        if ($subscription) {
            $newStatus = $subscription->status === 'active' ? 'inactive' : 'active';
            
            // Ensure only one active subscription
            if ($newStatus === 'active') {
                \App\Models\Subscription::where('user_id', $user->id)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive']);
            }
            
            $subscription->status = $newStatus;
            $subscription->save();
            
            return response()->json([
                'success' => true, 
                'status' => $newStatus,
                'message' => 'Subscription status updated to ' . $newStatus
            ]);
        }
        
        return response()->json(['success' => false, 'message' => 'No subscription found for this user'], 404);
    }

    /**
     * Toggle the sync_access boolean via AJAX.
     */
    public function toggleSync(Request $request, User $user)
    {
        $user->sync_access = !$user->sync_access;
        $user->save();
        
        return response()->json([
            'success' => true, 
            'status' => $user->sync_access,
            'message' => 'Sync access updated to ' . ($user->sync_access ? 'Active' : 'Inactive')
        ]);
    }

    /**
     * Toggle the whatsapp_enabled boolean via AJAX.
     */
    public function toggleWhatsApp(Request $request, User $user)
    {
        $setting = \App\Models\BusinessSetting::firstOrCreate(
            ['user_id' => $user->id]
        );

        $setting->whatsapp_enabled = !$setting->whatsapp_enabled;
        $setting->save();
        
        return response()->json([
            'success' => true, 
            'status' => $setting->whatsapp_enabled,
            'message' => 'WhatsApp integration updated to ' . ($setting->whatsapp_enabled ? 'Enabled' : 'Disabled')
        ]);
    }

    /**
     * Reset the whatsapp_message_count via AJAX.
     */
    public function resetWhatsAppCount(Request $request, User $user)
    {
        $setting = \App\Models\BusinessSetting::where('user_id', $user->id)->first();
        
        if ($setting) {
            $setting->whatsapp_message_count = 0;
            $setting->save();
        }
        
        return response()->json([
            'success' => true, 
            'message' => 'WhatsApp message count has been reset to 0'
        ]);
    }
    /**
     * Direct login as the specified user.
     */
    public function loginAs(User $user)
    {
        \Illuminate\Support\Facades\Auth::login($user);
        return redirect()->route('dashboard')->with('success', 'Logged in as ' . $user->name);
    }

    /**
     * Update WhatsApp configuration for a specific store.
     */
    public function updateWhatsApp(Request $request, User $user)
    {
        $validated = $request->validate([
            'whatsapp_enabled' => 'nullable|boolean',
            'whatsapp_api_url' => 'nullable|url',
            'whatsapp_instance_id' => 'nullable|string',
            'whatsapp_access_token' => 'nullable|string',
            'whatsapp_message_cost' => 'nullable|numeric|min:0',
        ]);

        $setting = \App\Models\BusinessSetting::firstOrCreate(
            ['user_id' => $user->id]
        );

        $setting->whatsapp_enabled = $request->has('whatsapp_enabled') ? 1 : 0;
        if (isset($validated['whatsapp_message_cost'])) {
            $setting->whatsapp_message_cost = $validated['whatsapp_message_cost'];
        }
        if (isset($validated['whatsapp_api_url'])) {
            $setting->whatsapp_api_url = $validated['whatsapp_api_url'];
        }
        if (isset($validated['whatsapp_instance_id'])) {
            $setting->whatsapp_instance_id = $validated['whatsapp_instance_id'];
        }
        if (isset($validated['whatsapp_access_token'])) {
            $setting->whatsapp_access_token = $validated['whatsapp_access_token'];
        }

        $setting->save();

        return redirect()->back()->with('success', 'WhatsApp configuration updated for ' . $user->name);
    }
}
