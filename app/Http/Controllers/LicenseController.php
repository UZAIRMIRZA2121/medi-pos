<?php

namespace App\Http\Controllers;

use App\Services\License\LicenseManager;
use App\Services\License\LicenseStatus;
use Illuminate\Http\Request;

/**
 * Activation page: shows this machine's id and accepts a pasted or uploaded
 * .lic file. Reachable while the app is locked. Where the license is not
 * enforced (the live cloud server, development) these pages do not exist.
 */
class LicenseController extends Controller
{
    public function show(LicenseManager $manager)
    {
        abort_unless($manager->enforced(), 404);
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
        ), $status->ok() ? 200 : 403);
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
