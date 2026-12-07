<?php

namespace App\Services\License;

use RuntimeException;

/**
 * Thrown by license checks. Renders as a redirect to the activation page
 * (web) or a 403 JSON response (API / AJAX).
 */
class LicenseException extends RuntimeException
{
    private $statusCode;

    public function __construct($statusCode = 'invalid', $message = '')
    {
        $this->statusCode = (string) $statusCode;
        parent::__construct($message !== '' ? $message : LicenseStatus::describe($this->statusCode));
    }

    public function licenseStatus()
    {
        return $this->statusCode;
    }

    public function report()
    {
        return false;
    }

    public function render($request)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(array(
                'message' => $this->getMessage(),
                'license_status' => $this->statusCode,
            ), 403);
        }

        return redirect()->route('license.show');
    }
}
