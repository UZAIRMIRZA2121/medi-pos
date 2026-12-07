<?php

namespace App\Services\License;

/**
 * Result of a license evaluation.
 */
class LicenseStatus
{
    const OK = 'ok';
    const NOT_ENFORCED = 'not_enforced';
    const MISSING = 'missing';
    const MALFORMED = 'malformed';
    const BAD_SIGNATURE = 'bad_signature';
    const WRONG_MACHINE = 'wrong_machine';
    const EXPIRED = 'expired';
    const CLOCK_ROLLBACK = 'clock_rollback';
    const INTEGRITY = 'integrity';
    const REVOKED = 'revoked';
    const GRACE_EXPIRED = 'grace_expired';

    public $code;
    public $payload;
    public $detail;

    public function __construct($code, $payload = null, $detail = '')
    {
        $this->code = $code;
        $this->payload = $payload;
        $this->detail = (string) $detail;
    }

    /** Usable: valid license, or enforcement switched off (cloud/dev source tree). */
    public function ok()
    {
        return $this->code === self::OK || $this->code === self::NOT_ENFORCED;
    }

    public function message()
    {
        return self::describe($this->code);
    }

    public function urdu()
    {
        return self::describeUrdu($this->code);
    }

    public static function describe($code)
    {
        $map = array(
            self::OK => 'License is valid.',
            self::NOT_ENFORCED => 'License enforcement is off for this build.',
            self::MISSING => 'This copy of MediPOS is not activated.',
            self::MALFORMED => 'The license file is damaged or not a MediPOS license.',
            self::BAD_SIGNATURE => 'The license signature is invalid (the file was changed or not issued by MediPOS).',
            self::WRONG_MACHINE => 'This license was issued for a different computer.',
            self::EXPIRED => 'This license has expired.',
            self::CLOCK_ROLLBACK => 'The system clock was moved back. Correct the date and time.',
            self::INTEGRITY => 'Application files were modified. Reinstall MediPOS.',
            self::REVOKED => 'This license has been revoked.',
            self::GRACE_EXPIRED => 'The license could not be verified online for too long. Connect to the internet and check again.',
        );

        return isset($map[$code]) ? $map[$code] : 'The license is not valid.';
    }

    public static function describeUrdu($code)
    {
        $map = array(
            self::OK => 'License theek hai.',
            self::NOT_ENFORCED => 'Is build mein license check band hai.',
            self::MISSING => 'Yeh MediPOS activate nahi hai. License file lagayein.',
            self::MALFORMED => 'License file kharab hai ya MediPOS ki nahi hai.',
            self::BAD_SIGNATURE => 'License file badli gayi hai ya asli nahi hai.',
            self::WRONG_MACHINE => 'Yeh license kisi aur computer ke liye bana tha.',
            self::EXPIRED => 'License ki muddat khatam ho gayi hai. Renew karwayein.',
            self::CLOCK_ROLLBACK => 'Computer ki date/time peeche ki gayi hai. Sahi date/time lagayein.',
            self::INTEGRITY => 'Software ki files badli gayi hain. MediPOS dobara install karwayein.',
            self::REVOKED => 'Yeh license band (revoke) kar diya gaya hai.',
            self::GRACE_EXPIRED => 'Kaafi dino se online verify nahi hua. Internet connect kar ke "Check online" dabayein.',
        );

        return isset($map[$code]) ? $map[$code] : 'License theek nahi hai.';
    }
}
