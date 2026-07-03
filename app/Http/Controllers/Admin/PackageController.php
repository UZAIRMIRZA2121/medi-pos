<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public function index()
    {
        $packages = Package::orderBy('sort_order', 'asc')->get();
        return view('admin.packages.index', compact('packages'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePackage($request);
        $data['slug'] = Str::slug($data['name']);
        
        if ($request->hasFile('qr_code')) {
            $data['qr_code'] = $request->file('qr_code')->store('packages', 'public');
        }

        Package::create($data);

        return redirect()->route('admin.packages.index')->with('success', 'Package created successfully.');
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validatePackage($request, $package->id);
        $data['slug'] = Str::slug($data['name']);

        if ($request->hasFile('qr_code')) {
            if ($package->qr_code) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($package->qr_code);
            }
            $data['qr_code'] = $request->file('qr_code')->store('packages', 'public');
        }

        $package->update($data);

        return redirect()->route('admin.packages.index')->with('success', 'Package updated successfully.');
    }

    public function destroy(Package $package)
    {
        $package->delete();
        return redirect()->route('admin.packages.index')->with('success', 'Package deleted successfully.');
    }

    private function validatePackage(Request $request, $id = null)
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_type' => 'required|in:monthly,yearly,one_time',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'active_days' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            'sort_order' => 'required|integer',
            'is_cloud' => 'boolean',
            'is_offline' => 'boolean',
            'lifetime_license' => 'boolean',
            'hosting_included' => 'boolean',
            'support_included' => 'boolean',
            'free_updates' => 'boolean',
            'commission' => 'nullable|numeric|min:0',
            'hosting_fee' => 'nullable|numeric|min:0',
            'hosting_fee_type' => 'nullable|in:none,mandatory,optional',
            'qr_code' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
        ]);
    }
}
