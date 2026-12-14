<?php

namespace Tests\Feature\License;

use App\Models\PrintSetting;
use App\Models\User;
use App\Services\License\Checks\ReportSeal;
use App\Services\License\Checks\SaleSeal;
use App\Services\License\Checks\ShiftSeal;
use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseException;
use App\Services\License\LicenseStatus;
use App\Services\License\SettingsVault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\LicenseFixtures;
use Tests\TestCase;

class LicenseTest extends TestCase
{
    use RefreshDatabase;
    use LicenseFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLicensing(true);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        $this->tearDownLicensing();
        parent::tearDown();
    }

    public function test_fresh_install_redirects_to_activation_page_showing_machine_id()
    {
        $this->get('/login')->assertRedirect(route('license.show'));

        $this->get(route('license.show'))
            ->assertStatus(403)
            ->assertSee(self::MACHINE)
            ->assertSee('activate nahi hai');
    }

    public function test_api_routes_return_403_json_without_license()
    {
        $this->getJson('/api/sync/pull?user_id=1')
            ->assertStatus(403)
            ->assertJsonPath('license_status', LicenseStatus::MISSING);

        $user = User::factory()->create(['type' => 'store']);
        $this->actingAs($user)->get('/api/medicines')
            ->assertStatus(403)
            ->assertJsonPath('license_status', LicenseStatus::MISSING);
    }

    public function test_valid_license_activates_and_unlocks_the_app()
    {
        $this->post(route('license.activate'), ['license_text' => $this->makeLicense()])
            ->assertRedirect('/home');

        $this->assertSame(LicenseStatus::OK, $this->manager()->status()->code);
        $this->assertFileExists(config('license.path'));

        $this->get('/login')->assertOk();
        $user = User::factory()->create(['type' => 'store']);
        $this->actingAs($user)->get(route('pos.index'))->assertOk()->assertSee('Licensed: TEST01');
    }

    public function test_license_can_be_uploaded_as_a_file()
    {
        $path = $this->licenseDir . '/upload.lic';
        file_put_contents($path, $this->makeLicense());
        $file = new \Illuminate\Http\UploadedFile($path, 'client.lic', 'application/json', null, true);

        $this->post(route('license.activate'), ['license_file' => $file])->assertRedirect('/home');
        $this->assertTrue($this->manager()->valid());
    }

    public function test_license_for_another_machine_is_rejected()
    {
        $this->from(route('license.show'))
            ->post(route('license.activate'), ['license_text' => $this->makeLicense([], self::OTHER_MACHINE)])
            ->assertRedirect(route('license.show'))
            ->assertSessionHasErrors('license');
        $this->assertFileDoesNotExist(config('license.path'));

        // The same file copied by hand onto this machine still locks the app.
        $this->installLicense($this->makeLicense([], self::OTHER_MACHINE));
        $this->assertSame(LicenseStatus::WRONG_MACHINE, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));
    }

    public function test_copied_install_on_another_machine_locks()
    {
        $this->installLicense($this->makeLicense());
        $this->assertTrue($this->manager()->valid());

        $this->onMachine(self::OTHER_MACHINE);
        $this->assertSame(LicenseStatus::WRONG_MACHINE, $this->manager()->status()->code);
        $this->assertSame([], $this->manager()->runtimeKeys());
        $this->get('/login')->assertRedirect(route('license.show'));
    }

    public function test_expired_license_locks_the_app()
    {
        $this->installLicense($this->makeLicense([
            'issued_at' => gmdate('Y-m-d\TH:i:s\Z', time() - 400 * 86400),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', time() - 86400),
            'grace_days' => 0,
        ]));

        $this->assertSame(LicenseStatus::EXPIRED, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));
        $this->get(route('license.show'))->assertSee('muddat khatam');
    }

    public function test_tampered_license_is_rejected()
    {
        $text = $this->makeLicense();
        $outer = json_decode($text, true);
        $payload = json_decode(base64_decode($outer['payload']), true);
        $payload['expires_at'] = null;
        $payload['max_staff'] = 999;
        $outer['payload'] = base64_encode(json_encode($payload));
        $this->installLicense(json_encode($outer));

        $this->assertSame(LicenseStatus::BAD_SIGNATURE, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));

        // A license signed with somebody else's key is just as invalid.
        $foreign = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        $this->installLicense(LicenseCrypto::encodeLicense($payload, $foreign));
        $this->assertSame(LicenseStatus::BAD_SIGNATURE, $this->manager()->status()->code);
    }

    public function test_clock_rollback_locks_the_app()
    {
        $this->installLicense($this->makeLicense());

        Carbon::setTestNow(now()->addDays(3));
        $this->get('/login')->assertOk(); // records "last seen" three days ahead

        Carbon::setTestNow(now()->subDays(3));
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::CLOCK_ROLLBACK, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));

        // Correcting the clock unlocks again.
        Carbon::setTestNow(now()->addDays(3));
        $this->manager()->forget();
        $this->assertTrue($this->manager()->valid());
    }

    public function test_clock_before_the_newest_sale_locks_even_without_state()
    {
        $this->installLicense($this->makeLicense());
        $user = User::factory()->create(['type' => 'store']);
        DB::table('sales')->insert([
            'user_id' => $user->id,
            'invoice_number' => 'INV-1',
            'total_items' => 1,
            'subtotal' => 10,
            'grand_total' => 10,
            'created_at' => now()->addDays(5),
            'updated_at' => now()->addDays(5),
        ]);
        @unlink(config('license.state_path'));
        $this->manager()->forget();

        $this->assertSame(LicenseStatus::CLOCK_ROLLBACK, $this->manager()->status()->code);
    }

    public function test_integrity_failure_locks_the_app()
    {
        $this->installLicense($this->makeLicense());
        $files = [
            'app/Services/License/LicenseManager.php',
            'app/Services/License/PublicKey.php',
            'app/Services/License/LicenseServer.php',
            'app/Services/License/Edition.php',
            'app/Http/Middleware/EnsureLicensed.php',
            'app/Providers/LicenseServiceProvider.php',
            'app/Http/Controllers/PosController.php',
        ];
        $hashes = [];
        foreach ($files as $file) {
            $hashes[$file] = hash_file('sha256', base_path($file));
        }
        $manifestPath = base_path('app/Services/License/manifest.json');

        file_put_contents($manifestPath, LicenseCrypto::signManifest(['edition' => 'client', 'files' => $hashes], $this->secretKey));
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::OK, $this->manager()->status()->code);

        // Simulate an edited PosController (its recorded hash no longer matches).
        $hashes['app/Http/Controllers/PosController.php'] = str_repeat('0', 64);
        file_put_contents($manifestPath, LicenseCrypto::signManifest(['edition' => 'client', 'files' => $hashes], $this->secretKey));
        $this->manager()->forget();
        $status = $this->manager()->status();
        $this->assertSame(LicenseStatus::INTEGRITY, $status->code);
        $this->assertSame('app/Http/Controllers/PosController.php', $status->detail);
        $this->assertSame([], $this->manager()->runtimeKeys());
        $this->get('/login')->assertRedirect(route('license.show'));

        // A manifest that was edited by hand fails its signature.
        $forged = json_decode(file_get_contents($manifestPath), true);
        $forged['payload'] = base64_encode(json_encode(['edition' => 'client', 'files' => []]));
        file_put_contents($manifestPath, json_encode($forged));
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::INTEGRITY, $this->manager()->status()->code);

        // A manifest anywhere also forces enforcement, whatever the env says.
        config(['license.enforce' => false]);
        $this->manager()->forget();
        $this->assertTrue($this->manager()->enforced());
    }

    public function test_online_revoke_locks_and_restore_unlocks()
    {
        $this->installLicense($this->makeLicense());

        $remote = ['license_status' => 'revoked', 'message' => 'Unpaid'];
        Http::fake([self::CHECK_URL => function () use (&$remote) {
            return Http::response($remote);
        }]);
        $this->assertSame('revoked', $this->manager()->checkOnline(true));
        $this->assertSame(LicenseStatus::REVOKED, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));

        $remote = ['license_status' => 'active'];
        $this->assertSame('active', $this->manager()->checkOnline(true));
        $this->assertTrue($this->manager()->valid());
    }

    public function test_offline_grace_period_expires_then_online_check_unlocks()
    {
        $this->installLicense($this->makeLicense());
        Carbon::setTestNow(now()->addDays(29));
        $this->manager()->forget();
        $this->assertTrue($this->manager()->valid(), 'still inside the 30 day grace period');

        Carbon::setTestNow(now()->addDays(2));
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::GRACE_EXPIRED, $this->manager()->status()->code);
        $this->get('/login')->assertRedirect(route('license.show'));

        Http::fake([self::CHECK_URL => Http::response(['license_status' => 'active'])]);
        $this->post(route('license.check'))->assertRedirect(route('license.show'));
        $this->assertTrue($this->manager()->valid());
    }

    public function test_offline_only_license_never_needs_internet()
    {
        $this->installLicense($this->makeLicense(['grace_days' => 0, 'expires_at' => null]));
        Carbon::setTestNow(now()->addYears(3));
        $this->manager()->forget();
        $this->assertTrue($this->manager()->valid());
    }

    public function test_failed_online_check_keeps_working_offline()
    {
        $this->installLicense($this->makeLicense());
        Http::fake([self::CHECK_URL => Http::failedConnection()]);
        $this->assertSame('failed', $this->manager()->checkOnline(true));
        $this->assertTrue($this->manager()->valid());
    }

    public function test_critical_settings_are_encrypted_and_survive_renewal()
    {
        $user = User::factory()->create(['type' => 'store']);
        // Plaintext from before activation (or from the cloud).
        DB::table('print_settings')->insert(['user_id' => $user->id, 'name' => 'Shifa Pharmacy', 'footer' => 'Thanks', 'created_at' => now(), 'updated_at' => now()]);

        $this->post(route('license.activate'), ['license_text' => $this->makeLicense()])->assertRedirect('/home');

        $raw = DB::table('print_settings')->where('user_id', $user->id)->first();
        $this->assertTrue(LicenseCrypto::isSealed($raw->name), 'activation encrypts existing settings');
        $this->assertTrue(LicenseCrypto::isSealed($raw->footer));
        $this->actingAs($user);
        $this->assertSame('Shifa Pharmacy', PrintSetting::first()->name);

        // Saving through the model encrypts too.
        $setting = PrintSetting::first();
        $setting->address = 'Main Bazar';
        $setting->save();
        $this->assertTrue(LicenseCrypto::isSealed(DB::table('print_settings')->value('address')));

        // Renewal for the same customer and machine keeps every value readable.
        $this->post(route('license.activate'), ['license_text' => $this->makeLicense(['expires_at' => gmdate('Y-m-d\TH:i:s\Z', time() + 800 * 86400)])])
            ->assertRedirect('/home');
        $this->manager()->forget();
        $fresh = PrintSetting::first();
        $this->assertSame('Shifa Pharmacy', $fresh->name);
        $this->assertSame('Main Bazar', $fresh->address);

        // The sync sends plaintext to the cloud.
        $row = SettingsVault::exportRow('print_settings', DB::table('print_settings')->first());
        $this->assertSame('Shifa Pharmacy', $row->name);
    }

    public function test_machine_move_carries_settings_with_legacy_key()
    {
        $user = User::factory()->create(['type' => 'store']);
        $this->installLicense($this->makeLicense());
        $this->actingAs($user);
        PrintSetting::create(['user_id' => $user->id, 'name' => 'Old PC Pharmacy']);

        // New PC: the owner issues a license with --carry-from-machine.
        $this->onMachine(self::OTHER_MACHINE);
        $legacy = LicenseCrypto::wrapKey(LicenseCrypto::deriveRuntimeKey($this->secretKey, 'TEST01', self::MACHINE), self::OTHER_MACHINE);
        $status = $this->manager()->install($this->makeLicense(['legacy_keys' => [$legacy]], self::OTHER_MACHINE));
        $this->assertSame(LicenseStatus::OK, $status->code);
        $this->assertSame('Old PC Pharmacy', PrintSetting::first()->name);
    }

    public function test_removing_the_license_breaks_encrypted_settings_instead_of_unlocking()
    {
        $user = User::factory()->create(['type' => 'store']);
        $this->installLicense($this->makeLicense());
        $this->actingAs($user);
        PrintSetting::create(['user_id' => $user->id, 'name' => 'Licensed Pharmacy']);

        // Even with enforcement switched off, a copy without the license can't read them.
        unlink(config('license.path'));
        config(['license.enforce' => false]);
        $this->manager()->forget();

        $this->expectException(LicenseException::class);
        PrintSetting::first()->name;
    }

    public function test_each_independent_check_blocks_without_a_license()
    {
        $checks = [
            'sale' => function () { SaleSeal::verify(); },
            'report' => function () { ReportSeal::verify(); },
            'shift' => function () { ShiftSeal::verify(); },
            'gate' => function () { $gate = app('license.gate'); $gate(); },
        ];
        foreach ($checks as $name => $check) {
            try {
                $check();
                $this->fail("{$name} check let an unlicensed request through");
            } catch (LicenseException $e) {
                $this->assertNotSame('', $e->licenseStatus());
            }
        }
        $this->assertTrue(\Illuminate\Support\Facades\Gate::denies('license.active'));

        $this->installLicense($this->makeLicense());
        SaleSeal::verify();
        ReportSeal::verify();
        ShiftSeal::verify();
        $this->assertTrue(\Illuminate\Support\Facades\Gate::allows('license.active'));
    }

    public function test_sale_checkout_is_blocked_even_without_the_middleware()
    {
        $user = User::factory()->create(['type' => 'store']);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureLicensed::class);
        $this->actingAs($user)->postJson(route('pos.checkout'), ['items' => [['medicine_id' => 1]]])
            ->assertStatus(403)
            ->assertJsonPath('license_status', LicenseStatus::MISSING);
    }

    public function test_staff_limit_from_license_is_enforced()
    {
        $this->installLicense($this->makeLicense(['max_staff' => 1]));
        $owner = User::factory()->create(['type' => 'store']);
        DB::table('staff')->insert(['user_id' => $owner->id, 'name' => 'A', 'email' => 'a@x.test', 'role' => 'cashier', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($owner)->postJson('/api/staff', ['name' => 'B', 'email' => 'b@x.test', 'role' => 'cashier'])
            ->assertStatus(422);
    }

    public function test_not_enforced_source_tree_is_unaffected()
    {
        config(['license.enforce' => false]);
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::NOT_ENFORCED, $this->manager()->status()->code);
        $this->get('/login')->assertOk();

        // Live cloud server: the activation pages do not exist there.
        $this->get(route('license.show'))->assertNotFound();
        $this->post(route('license.activate'), ['license_text' => $this->makeLicense()])->assertNotFound();
        $this->post(route('license.check'))->assertNotFound();
        $this->assertFileDoesNotExist(config('license.path'));
    }

    public function test_cloud_license_check_endpoint_reports_revocations()
    {
        config(['license.enforce' => false]);
        $this->manager()->forget();
        $issued = now()->subDay()->toIso8601String();
        $body = ['license_id' => 'abc123', 'customer_code' => 'TEST01', 'machine_id' => self::MACHINE, 'issued_at' => $issued];

        $this->postJson('/api/sync/license-check', $body)->assertOk()->assertJsonPath('license_status', 'active');
        $this->assertDatabaseHas('license_checkins', ['license_id' => 'abc123', 'customer_code' => 'TEST01', 'hits' => 1]);

        $this->artisan('license:cloud', ['action' => 'revoke', 'customer_code' => 'test01', '--reason' => 'Copied'])->assertExitCode(0);
        $this->postJson('/api/sync/license-check', $body)->assertOk()
            ->assertJsonPath('license_status', 'revoked')
            ->assertJsonPath('message', 'Copied');

        // A license issued after the revocation is not affected.
        $this->postJson('/api/sync/license-check', ['issued_at' => now()->addMinute()->toIso8601String(), 'license_id' => 'new1'] + $body)
            ->assertJsonPath('license_status', 'active');

        $this->artisan('license:cloud', ['action' => 'restore', 'customer_code' => 'TEST01'])->assertExitCode(0);
        $this->postJson('/api/sync/license-check', $body)->assertJsonPath('license_status', 'active');
    }

    public function test_owner_generator_cli_issues_a_license_the_app_accepts()
    {
        $keyPath = $this->licenseDir . '/owner.key';
        $out = $this->licenseDir . '/client.lic';
        $php = escapeshellarg(PHP_BINARY);
        $tool = escapeshellarg(base_path('tools/license-generator/license.php'));

        exec("{$php} {$tool} keygen --key=" . escapeshellarg($keyPath) . ' 2>&1', $lines, $code);
        $this->assertSame(0, $code, implode("\n", $lines));
        exec("{$php} {$tool} issue --key=" . escapeshellarg($keyPath) . ' --machine=' . self::MACHINE
            . ' --customer-name="CLI Pharmacy" --customer-code=cli01 --days=30 --out=' . escapeshellarg($out) . ' 2>&1', $lines, $code);
        $this->assertSame(0, $code, implode("\n", $lines));

        $secret = base64_decode(trim(file_get_contents($keyPath)));
        \App\Services\License\PublicKey::fake(sodium_crypto_sign_publickey_from_secretkey($secret));
        $status = $this->manager()->install(file_get_contents($out));
        $this->assertSame(LicenseStatus::OK, $status->code);
        $this->assertSame('CLI01', $this->manager()->watermark());
    }
}
