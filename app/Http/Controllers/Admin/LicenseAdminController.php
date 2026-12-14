<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssuedLicense;
use App\Models\LicenseRequest;
use App\Models\User;
use App\Services\License\LicenseIssuer;
use App\Services\License\LicenseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Live server admin panel: license requests from client PCs, issued
 * licenses, and licenses seen online that this server did not issue.
 * Not available on client installs (license enforced there).
 */
class LicenseAdminController extends Controller
{
    private function guard(): void
    {
        abort_if(app(LicenseManager::class)->enforced(), 404);
    }

    public function index(LicenseIssuer $issuer)
    {
        $this->guard();

        $pending = LicenseRequest::where('status', 'pending')->latest()->get();
        foreach ($pending as $req) {
            $req->suggestion = $this->suggestionFor($req);
        }
        $decided = LicenseRequest::with('issuedLicense')->where('status', '!=', 'pending')->latest('decided_at')->limit(30)->get();

        $licenses = IssuedLicense::with('storeUser')->latest()->paginate(50);
        $lastSeen = DB::table('license_checkins')
            ->whereIn('license_id', $licenses->pluck('license_id'))
            ->select('license_id', DB::raw('MAX(last_seen_at) as last_seen_at'), DB::raw('COUNT(DISTINCT machine_id) as machines'))
            ->groupBy('license_id')->get()->keyBy('license_id');

        // Seen online, but not issued here (licenses made on the owner PC).
        $unregistered = DB::table('license_checkins')
            ->whereNotIn('license_id', IssuedLicense::select('license_id'))
            ->orderByDesc('last_seen_at')->limit(100)->get();
        $revokedSeen = DB::table('license_revocations')->whereNull('restored_at')->whereNotNull('license_id')
            ->pluck('license_id')->flip();

        $stores = User::where('type', 'store')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.licenses.index', [
            'problem' => $issuer->problem(),
            'pending' => $pending,
            'decided' => $decided,
            'licenses' => $licenses,
            'lastSeen' => $lastSeen,
            'unregistered' => $unregistered,
            'revokedSeen' => $revokedSeen,
            'stores' => $stores,
        ]);
    }

    public function approve(Request $request, LicenseRequest $licenseRequest, LicenseIssuer $issuer)
    {
        $this->guard();
        if ($licenseRequest->status !== 'pending') {
            return back()->with('error', 'This request was already handled.');
        }
        $data = $this->validateTerms($request);

        try {
            $license = DB::transaction(function () use ($data, $licenseRequest, $issuer) {
                $license = $issuer->issue($data + ['machine_id' => $licenseRequest->machine_id], auth()->id());
                $licenseRequest->update([
                    'status' => 'approved',
                    'issued_license_id' => $license->id,
                    'decided_at' => now(),
                    'decided_by' => auth()->id(),
                ]);

                return $license;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "License {$license->customer_code} approved for {$license->customer_name}. The client gets it when they press \"Check\" on the activation page.");
    }

    public function reject(Request $request, LicenseRequest $licenseRequest)
    {
        $this->guard();
        $data = $request->validate(['reason' => 'nullable|string|max:255']);
        if ($licenseRequest->status !== 'pending') {
            return back()->with('error', 'This request was already handled.');
        }
        $licenseRequest->update([
            'status' => 'rejected',
            'reject_reason' => $data['reason'] ?? null,
            'decided_at' => now(),
            'decided_by' => auth()->id(),
        ]);

        return back()->with('success', 'Request rejected.');
    }

    /** Issue a license from a machine id sent by WhatsApp etc. (no request on the server). */
    public function issue(Request $request, LicenseIssuer $issuer)
    {
        $this->guard();
        $data = $this->validateTerms($request) + $request->validate(['machine_id' => 'required|string|max:64']);

        try {
            $license = $issuer->issue($data, auth()->id());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "License {$license->customer_code} issued. Download the .lic file and send it to the client.");
    }

    public function revoke(Request $request, IssuedLicense $issuedLicense)
    {
        $this->guard();
        $data = $request->validate(['reason' => 'nullable|string|max:255']);
        $issuedLicense->update([
            'status' => 'revoked',
            'revoke_reason' => $data['reason'] ?? null,
            'revoked_at' => now(),
        ]);

        return back()->with('success', "License {$issuedLicense->customer_code} deactivated. The client locks at its next online check (within a few hours when online).");
    }

    public function restore(IssuedLicense $issuedLicense)
    {
        $this->guard();
        $issuedLicense->update(['status' => 'active', 'revoke_reason' => null, 'revoked_at' => null]);

        return back()->with('success', "License {$issuedLicense->customer_code} active again. The client unlocks at its next online check (or with \"Check online now\").");
    }

    public function download(IssuedLicense $issuedLicense)
    {
        $this->guard();
        $name = $issuedLicense->customer_code . '-' . $issuedLicense->license_id . '.lic';

        return response((string) $issuedLicense->license_text, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /** Deactivate / re-activate a license seen online that this server did not issue. */
    public function toggleSeen(Request $request)
    {
        $this->guard();
        $data = $request->validate([
            'license_id' => 'required|string|max:64',
            'customer_code' => 'required|string|max:64',
            'action' => 'required|in:revoke,restore',
            'reason' => 'nullable|string|max:255',
        ]);
        if ($data['action'] === 'revoke') {
            DB::table('license_revocations')->insert([
                'customer_code' => strtoupper($data['customer_code']),
                'license_id' => $data['license_id'],
                'reason' => $data['reason'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('license_revocations')->where('license_id', $data['license_id'])->whereNull('restored_at')
                ->update(['restored_at' => now(), 'updated_at' => now()]);
        }

        return back()->with('success', $data['action'] === 'revoke' ? 'License deactivated.' : 'License active again.');
    }

    private function validateTerms(Request $request): array
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_code' => 'required|string|max:32',
            'store_user_id' => 'nullable|integer|exists:users,id',
            'days' => 'required|integer|min:0|max:3650',
            'grace_days' => 'required|integer|min:1|max:' . LicenseManager::ONLINE_MAX_GRACE_DAYS,
            'max_staff' => 'nullable|integer|min:1|max:1000',
        ]);
        $data['customer_code'] = LicenseIssuer::cleanCode($data['customer_code']);

        return $data;
    }

    /** Defaults for the approve form: reuse the customer of an earlier license for this PC or phone. */
    private function suggestionFor(LicenseRequest $req): array
    {
        $previous = IssuedLicense::where('machine_id', $req->machine_id)->latest()->first();
        if (!$previous) {
            $previous = IssuedLicense::whereIn('id', LicenseRequest::where('phone', $req->phone)
                ->whereNotNull('issued_license_id')->pluck('issued_license_id'))->latest()->first();
        }
        $store = $previous && $previous->store_user_id ? null
            : User::where('type', 'store')->where('name', $req->shop_name)->first();

        return [
            'customer_name' => $previous->customer_name ?? $req->shop_name,
            'customer_code' => $previous->customer_code ?? LicenseIssuer::suggestCode($req->shop_name),
            'store_user_id' => $previous->store_user_id ?? ($store->id ?? null),
            'previous' => $previous,
            'machine_has_active' => IssuedLicense::where('machine_id', $req->machine_id)->where('status', 'active')->exists(),
        ];
    }
}
