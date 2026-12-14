<?php

namespace App\Services\License;

use Illuminate\Support\Facades\Http;

/**
 * Client PC: asks MediPOS's live server for a license and, once the admin
 * approves, downloads and installs it. The pending request (server token)
 * is kept in storage/app/license-request.json.
 */
class LicenseRequestClient
{
    private $manager;

    public function __construct(LicenseManager $manager)
    {
        $this->manager = $manager;
    }

    public function path()
    {
        return config('license.request_path') ?: storage_path('app/license-request.json');
    }

    /** The saved request, or null. Keys: token, shop_name, phone, status, message, sent_at, checked_at. */
    public function current()
    {
        $raw = @file_get_contents($this->path());
        $data = $raw === false ? null : json_decode($raw, true);

        return is_array($data) && !empty($data['token']) ? $data : null;
    }

    public function forget()
    {
        @unlink($this->path());
    }

    /** @return array{0: bool, 1: string} */
    public function send(array $details)
    {
        try {
            $response = Http::timeout(10)->connectTimeout(5)->acceptJson()->post(LicenseServer::requestUrl(), array(
                'machine_id' => $this->manager->machineId(),
                'shop_name' => $details['shop_name'] ?? '',
                'contact_name' => $details['contact_name'] ?? null,
                'phone' => $details['phone'] ?? '',
                'city' => $details['city'] ?? null,
                'note' => $details['note'] ?? null,
                'app_version' => config('app.version', env('APP_VERSION')),
            ));
        } catch (\Throwable $e) {
            return array(false, 'Server se rabta nahi ho saka. Internet check kar ke dobara bhejein.');
        }
        $token = (string) ($response->json('token') ?? '');
        if (!$response->successful() || $token === '') {
            return array(false, 'Request nahi gayi: ' . ($response->json('message') ?: 'server error ' . $response->status()));
        }
        $this->save(array(
            'token' => $token,
            'shop_name' => $details['shop_name'] ?? '',
            'phone' => $details['phone'] ?? '',
            'status' => 'pending',
            'message' => '',
            'sent_at' => time(),
            'checked_at' => time(),
        ));

        return array(true, 'Request bhej di gayi. Admin approve kare to "Check karein" dabayein, license khud lag jayega.');
    }

    /**
     * Ask the server about the saved request; installs the license when approved.
     *
     * @return string none, pending, rejected, failed, installed or invalid
     */
    public function poll()
    {
        $saved = $this->current();
        if (!$saved) {
            return 'none';
        }
        $saved['checked_at'] = time();
        try {
            $response = Http::timeout(8)->connectTimeout(4)->acceptJson()->post(LicenseServer::requestStatusUrl(), array(
                'token' => $saved['token'],
            ));
        } catch (\Throwable $e) {
            $this->save($saved);

            return 'failed';
        }
        $status = (string) ($response->json('status') ?? '');
        $license = (string) ($response->json('license') ?? '');

        if ($status === 'approved' && $license !== '') {
            $result = $this->manager->install($license);
            if ($result->ok()) {
                $this->forget();

                return 'installed';
            }
            $saved['status'] = 'invalid';
            $saved['message'] = $result->urdu() . ' (' . $result->message() . ')';
            $this->save($saved);

            return 'invalid';
        }
        if ($status === 'rejected' || $status === 'unknown') {
            $saved['status'] = 'rejected';
            $saved['message'] = (string) ($response->json('message') ?? '');
            $this->save($saved);

            return 'rejected';
        }
        if ($status === 'pending') {
            $saved['status'] = 'pending';
            $this->save($saved);

            return 'pending';
        }
        $this->save($saved);

        return 'failed';
    }

    private function save(array $data)
    {
        $path = $this->path();
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }
}
