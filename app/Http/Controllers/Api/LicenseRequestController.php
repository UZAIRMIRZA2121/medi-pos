<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LicenseRequest;
use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseIssuer;
use App\Services\License\LicenseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Live server: license requests from client PCs.
 *
 * A client sends its machine id and shop details and gets a secret token.
 * With that token it asks for the result; once the admin approves, the answer
 * carries the signed license, which only works on that machine anyway.
 */
class LicenseRequestController extends Controller
{
    public function store(Request $request)
    {
        abort_if(app(LicenseManager::class)->enforced(), 404);

        $data = $request->validate([
            'machine_id' => 'required|string|max:64',
            'shop_name' => 'required|string|max:120',
            'contact_name' => 'nullable|string|max:120',
            'phone' => 'required|string|max:32',
            'city' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:1000',
            'app_version' => 'nullable|string|max:32',
        ]);
        $machine = LicenseCrypto::normalizeMachineId($data['machine_id']);
        if (!LicenseIssuer::validMachineId($machine)) {
            return response()->json(['message' => 'Invalid machine id.'], 422);
        }

        $token = Str::random(48);
        $fields = [
            'token_hash' => LicenseRequest::hashToken($token),
            'shop_name' => $data['shop_name'],
            'contact_name' => $data['contact_name'] ?? null,
            'phone' => $data['phone'],
            'city' => $data['city'] ?? null,
            'note' => $data['note'] ?? null,
            'app_version' => $data['app_version'] ?? null,
            'ip' => $request->ip(),
        ];

        // One open request per machine: asking again updates it (and replaces the token).
        $open = LicenseRequest::where('machine_id', $machine)->where('status', 'pending')->first();
        if ($open) {
            $open->update($fields);
        } else {
            if (LicenseRequest::where('status', 'pending')->count() >= 500) {
                return response()->json(['message' => 'Too many open requests. Please contact MediPOS.'], 429);
            }
            LicenseRequest::create($fields + ['machine_id' => $machine, 'status' => 'pending']);
        }

        return response()->json(['token' => $token, 'status' => 'pending']);
    }

    public function status(Request $request)
    {
        abort_if(app(LicenseManager::class)->enforced(), 404);

        $data = $request->validate(['token' => 'required|string|max:100']);
        $row = LicenseRequest::with('issuedLicense')
            ->where('token_hash', LicenseRequest::hashToken($data['token']))
            ->first();
        if (!$row) {
            return response()->json(['status' => 'unknown', 'message' => 'Request not found. Please send it again.'], 404);
        }

        $answer = ['status' => $row->status];
        if ($row->status === 'approved' && $row->issuedLicense) {
            $answer['license'] = $row->issuedLicense->license_text;
            if (!$row->issuedLicense->isActive()) {
                $answer['status'] = 'rejected';
                $answer['message'] = $row->issuedLicense->revoke_reason ?: 'License revoked.';
                unset($answer['license']);
            }
        }
        if ($row->status === 'rejected') {
            $answer['message'] = $row->reject_reason ?: 'Request rejected.';
        }

        return response()->json($answer);
    }
}
