<?php

namespace Tests\Support;

use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseManager;
use App\Services\License\MachineId;
use App\Services\License\PublicKey;
use Illuminate\Support\Facades\File;

/**
 * Throw-away key pair, isolated license paths and a mocked machine id.
 */
trait LicenseFixtures
{
    protected $secretKey;
    protected $publicKey;
    protected $licenseDir;

    const MACHINE = 'AAAAA-BBBBB-CCCCC-DDDDD';
    const OTHER_MACHINE = 'EEEEE-FFFFF-11111-22222';
    const CHECK_URL = 'https://cloud.test/api/sync/license-check';

    protected function setUpLicensing($enforce = true)
    {
        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        $this->publicKey = sodium_crypto_sign_publickey($pair);
        PublicKey::fake($this->publicKey);

        $this->licenseDir = storage_path('framework/testing/license-' . bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->licenseDir);
        config([
            'license.enforce' => $enforce,
            'license.path' => $this->licenseDir . '/license.lic',
            'license.state_path' => $this->licenseDir . '/license.state',
        ]);
        $this->onMachine(self::MACHINE);
    }

    protected function tearDownLicensing()
    {
        PublicKey::fake(null);
        if ($this->licenseDir) {
            File::deleteDirectory($this->licenseDir);
        }
        @unlink(base_path('app/Services/License/manifest.json'));
    }

    protected function onMachine($id)
    {
        $this->app->instance(MachineId::class, new FixedMachineId($id));
        $this->app->forgetInstance(LicenseManager::class);
    }

    protected function manager()
    {
        return $this->app->make(LicenseManager::class);
    }

    /** Same derivation as tools/license-generator/license.php issue. */
    protected function makeLicense(array $overrides = array(), $machine = self::MACHINE, $code = 'TEST01')
    {
        $payload = array_merge(array(
            'v' => 1,
            'license_id' => bin2hex(random_bytes(8)),
            'customer_name' => 'Test Pharmacy',
            'customer_code' => $code,
            'store_user_id' => 1,
            'machine_id' => $machine,
            'issued_at' => gmdate('Y-m-d\TH:i:s\Z', now()->getTimestamp() - 60),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', now()->getTimestamp() + 365 * 86400),
            'features' => array('*'),
            'max_staff' => 5,
            'grace_days' => 30,
            'check_url' => self::CHECK_URL,
            'runtime_key' => LicenseCrypto::wrapKey(LicenseCrypto::deriveRuntimeKey($this->secretKey, $code, $machine), $machine),
            'legacy_keys' => array(),
        ), $overrides);

        return LicenseCrypto::encodeLicense($payload, $this->secretKey);
    }

    protected function installLicense($text)
    {
        file_put_contents(config('license.path'), $text);
        $this->manager()->forget();
    }
}
