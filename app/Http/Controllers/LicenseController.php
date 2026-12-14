<?php

namespace App\Http\Controllers;

use App\Services\License\LicenseManager;
use App\Services\License\LicenseRequestClient;
use App\Services\License\LicenseStatus;
use Illuminate\Http\Request;

/**
 * Activation page: shows this machine's id and accepts a pasted or uploaded
 * .lic file. Reachable while the app is locked. Where the license is not
 * enforced (the live cloud server, development) these pages do not exist.
 */
class LicenseController extends Controller
{
    public function show(LicenseManager $manager, LicenseRequestClient $requests)
    {
        abort_unless($manager->enforced(), 404);

        // A request is waiting for the admin: ask the server (at most every 20 s).
        $pending = $requests->current();
        if ($pending && ($pending['status'] ?? '') === 'pending' && time() - (int) ($pending['checked_at'] ?? 0) >= 20) {
            if ($requests->poll() === 'installed') {
                $manager->forget();

                return redirect('/home')->with('success', 'License approve ho gaya aur lag gaya. Shukriya!');
            }
            $pending = $requests->current();
        }

        $status = $manager->status();
        $payload = $manager->payload();

        // Locked by revoke / grace: try the cloud again after this response.
        if (in_array($status->code, array(LicenseStatus::REVOKED, LicenseStatus::GRACE_EXPIRED), true)) {
            app()->terminating(function () use ($manager) {
                $manager->checkOnline(false);
            });
        }

        return response()->view('license.activate', array(
            'status' => $status,
            'payload' => $payload,
            'machineId' => $manager->machineId(),
            'licenseRequest' => $pending,
        ), $status->ok() ? 200 : 403);
    }

    /** Send a license request to MediPOS's live server. */
    public function requestLicense(Request $request, LicenseManager $manager, LicenseRequestClient $requests)
    {
        abort_unless($manager->enforced(), 404);
        $details = $request->validate(array(
            'shop_name' => 'required|string|max:120',
            'contact_name' => 'nullable|string|max:120',
            'phone' => 'required|string|max:32',
            'city' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:1000',
        ));

        list($ok, $message) = $requests->send($details);

        return $ok
            ? redirect()->route('license.show')->with('license_check', $message)
            : back()->withInput()->withErrors(array('license' => $message));
    }

    /** Ask the server whether the request was approved; installs the license if so. */
    public function fetchLicense(LicenseManager $manager, LicenseRequestClient $requests)
    {
        abort_unless($manager->enforced(), 404);
        $result = $requests->poll();
        if ($result === 'installed') {
            $manager->forget();

            return redirect('/home')->with('success', 'License approve ho gaya aur lag gaya. Shukriya!');
        }
        $messages = array(
            'none' => 'Koi request nahi bheji gayi.',
            'pending' => 'Request abhi admin ke paas hai. Approve hone ke baad dobara "Check karein" dabayein.',
            'rejected' => 'Request mana kar di gayi.',
            'invalid' => 'Server se license mila lekin is PC par nahi laga.',
            'failed' => 'Server se rabta nahi ho saka. Internet check kar ke dobara koshish karein.',
        );

        return redirect()->route('license.show')->with('license_check', $messages[$result] ?? $result);
    }

    public function cancelRequest(LicenseManager $manager, LicenseRequestClient $requests)
    {
        abort_unless($manager->enforced(), 404);
        $requests->forget();

        return redirect()->route('license.show');
    }

    public function activate(Request $request, LicenseManager $manager)
    {
        abort_unless($manager->enforced(), 404);
        $request->validate(array(
            'license_text' => 'nullable|string|max:65535',
            'license_file' => 'nullable|file|max:64',
        ));

        $text = (string) $request->input('license_text', '');
        if ($request->hasFile('license_file')) {
            $text = (string) file_get_contents($request->file('license_file')->getRealPath());
        }
        if (trim($text) === '') {
            return back()->withErrors(array('license' => 'License file select karein ya text paste karein. (Paste or upload a license.)'));
        }

        $status = $manager->install($text);
        if (!$status->ok()) {
            return back()->withErrors(array('license' => $status->urdu() . ' (' . $status->message() . ')'));
        }

        return redirect('/home')->with('success', 'License activate ho gaya. Shukriya!');
    }

    public function checkOnline(LicenseManager $manager)
    {
        abort_unless($manager->enforced(), 404);
        $result = $manager->checkOnline(true);
        $messages = array(
            'active' => 'Online check kamyab: license active hai.',
            'revoked' => 'Online check: yeh license revoke ho chuka hai.',
            'skipped' => 'Is license mein online check nahi hai.',
            'failed' => 'Server se rabta nahi ho saka. Internet check karein aur dobara koshish karein.',
        );

        return redirect()->route('license.show')->with('license_check', $messages[$result] ?? $result);
    }
}
