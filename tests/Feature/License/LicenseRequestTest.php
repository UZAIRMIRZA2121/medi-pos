<?php

namespace Tests\Feature\License;

use App\Models\IssuedLicense;
use App\Models\LicenseRequest;
use App\Models\User;
use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseIssuer;
use App\Services\License\LicenseManager;
use App\Services\License\LicenseRequestClient;
use App\Services\License\LicenseStatus;
use App\Services\License\PublicKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\LicenseFixtures;
use Tests\TestCase;

/**
 * Online licensing: a client PC requests a license, the admin approves it on
 * the live server, the client downloads it; the live server only vouches for
 * issuer-signed licenses it issued itself.
 */
class LicenseRequestTest extends TestCase
{
    use RefreshDatabase;
    use LicenseFixtures;

    private $issuerSecret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLicensing(false); // the live server: not enforced
        Http::preventStrayRequests();

        $pair = sodium_crypto_sign_keypair();
        $this->issuerSecret = sodium_crypto_sign_secretkey($pair);
        PublicKey::fakeIssuer(sodium_crypto_sign_publickey($pair));
        file_put_contents($this->licenseDir . '/issuer.key', base64_encode($this->issuerSecret));
        config([
            'license.issuer_key' => $this->licenseDir . '/issuer.key',
            'license.server_url' => 'https://cloud.test/api', // LicenseServer::checkUrl() === self::CHECK_URL
            'license.request_path' => $this->licenseDir . '/license-request.json',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        PublicKey::fakeIssuer(null);
        $this->tearDownLicensing();
        parent::tearDown();
    }

    private function asClient(): void
    {
        config(['license.enforce' => true]);
        $this->manager()->forget();
    }

    private function asServer(): void
    {
        config(['license.enforce' => false]);
        $this->manager()->forget();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['type' => 'admin'])->save();

        return $admin;
    }

    private function terms(array $extra = []): array
    {
        return $extra + [
            'customer_name' => 'Al Shifa Pharmacy',
            'customer_code' => 'ALSHIFA01',
            'days' => 365,
            'grace_days' => 7,
        ];
    }

    /** Route the client's HTTP calls to this app's own API, as the live server. */
    private function fakeLiveServer(): void
    {
        Http::fake(function (HttpRequest $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $wasEnforced = config('license.enforce');
            $this->asServer();
            $response = $this->postJson($path, $request->data());
            config(['license.enforce' => $wasEnforced]);
            $this->manager()->forget();

            return Http::response($response->json(), $response->status());
        });
    }

    public function test_request_approve_and_the_client_installs_the_license_itself(): void
    {
        $this->fakeLiveServer();
        $this->asClient();
        $client = app(LicenseRequestClient::class);

        [$sent] = $client->send(['shop_name' => 'Al Shifa Pharmacy', 'phone' => '03001234567', 'city' => 'Lahore']);
        $this->assertTrue($sent);
        $this->assertSame('pending', $client->poll());
        $this->assertSame(LicenseStatus::MISSING, $this->manager()->status()->code);

        $this->asServer();
        $request = LicenseRequest::sole();
        $this->assertSame(self::MACHINE, $request->machine_id);
        $this->actingAs($this->admin())->get(route('admin.licenses.index'))
            ->assertOk()->assertSee('Al Shifa Pharmacy')->assertSee(self::MACHINE);
        $this->post(route('admin.licenses.approve', $request), $this->terms())
            ->assertSessionHas('success');
        $this->assertSame('approved', $request->fresh()->status);

        $this->asClient();
        $this->assertSame('installed', $client->poll());
        $this->manager()->forget();
        $status = $this->manager()->status();
        $this->assertSame(LicenseStatus::OK, $status->code);
        $this->assertSame('ALSHIFA01', $status->payload['customer_code']);
        $this->assertSame(LicenseManager::SIGNER_ONLINE, $status->payload['_signer']);
        $this->assertNull($client->current(), 'the request file is removed once installed');

        // The installed license checks online and the server knows it.
        $this->assertSame('active', $this->manager()->checkOnline(true));
    }

    public function test_rejected_request_is_reported_to_the_client(): void
    {
        $this->fakeLiveServer();
        $this->asClient();
        $client = app(LicenseRequestClient::class);
        $client->send(['shop_name' => 'Unknown Shop', 'phone' => '0300']);

        $this->asServer();
        $this->actingAs($this->admin())
            ->post(route('admin.licenses.reject', LicenseRequest::sole()), ['reason' => 'Payment pending'])
            ->assertSessionHas('success');

        $this->asClient();
        $this->assertSame('rejected', $client->poll());
        $this->assertSame('Payment pending', $client->current()['message']);
    }

    public function test_asking_again_from_the_same_pc_updates_the_open_request(): void
    {
        $first = $this->postJson('/api/license/request', ['machine_id' => self::MACHINE, 'shop_name' => 'A', 'phone' => '1'])->json('token');
        $second = $this->postJson('/api/license/request', ['machine_id' => self::MACHINE, 'shop_name' => 'B', 'phone' => '2'])->json('token');

        $this->assertSame(1, LicenseRequest::count());
        $this->assertSame('B', LicenseRequest::sole()->shop_name);
        $this->postJson('/api/license/request-status', ['token' => $first])->assertNotFound();
        $this->postJson('/api/license/request-status', ['token' => $second])->assertOk()->assertJson(['status' => 'pending']);
        $this->postJson('/api/license/request', ['machine_id' => 'not-a-machine', 'shop_name' => 'A', 'phone' => '1'])->assertStatus(422);
    }

    public function test_an_issuer_license_must_check_online_with_medipos_and_stay_offline_14_days_at_most(): void
    {
        // Even if someone signs a license with the issuer key that says "never
        // check online, use my server", the client forces our server and 14 days.
        $payload = json_decode(base64_decode(json_decode($this->makeLicense(), true)['payload']), true);
        $payload['check_url'] = 'https://evil.test/always-active';
        $sign = function (int $grace) use ($payload) {
            return LicenseCrypto::encodeLicense(['grace_days' => $grace] + $payload, $this->issuerSecret);
        };

        [$result, $decoded] = LicenseManager::decodeTrusted($sign(0));
        $this->assertSame('ok', $result);
        $this->assertSame(1, $decoded['grace_days'], '"no online check" becomes 1 day');
        $this->assertSame(self::CHECK_URL, $decoded['check_url']);
        $this->assertSame(14, LicenseManager::decodeTrusted($sign(365))[1]['grace_days']);
        $text = $sign(365);

        $this->asClient();
        $this->installLicense($text);
        $this->assertSame(LicenseStatus::OK, $this->manager()->status()->code);
        Carbon::setTestNow(now()->addDays(15));
        $this->manager()->forget();
        $this->assertSame(LicenseStatus::GRACE_EXPIRED, $this->manager()->status()->code);
    }

    public function test_server_refuses_issuer_licenses_it_did_not_issue_but_keeps_owner_pc_licenses(): void
    {
        $check = fn (array $body) => $this->postJson('/api/sync/license-check', $body + [
            'license_id' => 'forged01', 'customer_code' => 'X1', 'machine_id' => self::MACHINE,
        ])->json('license_status');

        $this->assertSame('revoked', $check(['signer' => 'online']), 'issuer-signed but not issued here');
        $this->assertSame('active', $check(['signer' => 'master']), 'made on the owner PC');
        $this->assertSame('active', $check([]), 'older clients send no signer');

        $license = app(LicenseIssuer::class)->issue($this->terms(['machine_id' => self::MACHINE]));
        $body = ['license_id' => $license->license_id, 'customer_code' => 'ALSHIFA01', 'machine_id' => self::MACHINE, 'signer' => 'online'];
        $this->assertSame('active', $this->postJson('/api/sync/license-check', $body)->json('license_status'));
        $this->assertSame('revoked', $this->postJson('/api/sync/license-check', ['machine_id' => self::OTHER_MACHINE] + $body)->json('license_status'), 'copied to another PC');

        $this->actingAs($this->admin())->post(route('admin.licenses.revoke', $license), ['reason' => 'Unpaid']);
        $this->assertSame('revoked', $this->postJson('/api/sync/license-check', $body)->json('license_status'));
        $this->post(route('admin.licenses.restore', $license));
        $this->assertSame('active', $this->postJson('/api/sync/license-check', $body)->json('license_status'));
    }

    public function test_deactivating_in_the_panel_locks_the_client_and_activating_unlocks_it(): void
    {
        $this->fakeLiveServer();
        $license = app(LicenseIssuer::class)->issue($this->terms(['machine_id' => self::MACHINE]));
        $this->asClient();
        $this->installLicense($license->license_text);
        $this->assertTrue($this->manager()->valid());

        $this->asServer();
        $this->actingAs($this->admin())->post(route('admin.licenses.revoke', $license), ['reason' => 'Unpaid']);
        $this->asClient();
        $this->assertSame('revoked', $this->manager()->checkOnline(true));
        $this->assertSame(LicenseStatus::REVOKED, $this->manager()->status()->code);

        $this->asServer();
        $this->post(route('admin.licenses.restore', $license));
        $this->asClient();
        $this->assertSame('active', $this->manager()->checkOnline(true));
        $this->assertTrue($this->manager()->valid());
    }

    public function test_new_pc_of_the_same_customer_can_read_settings_encrypted_on_the_old_pc(): void
    {
        $issuer = app(LicenseIssuer::class);
        $issuer->issue($this->terms(['machine_id' => self::OTHER_MACHINE]));
        $new = $issuer->issue($this->terms(['machine_id' => self::MACHINE]));

        $payload = json_decode(base64_decode(json_decode($new->license_text, true)['payload']), true);
        $oldKey = LicenseCrypto::deriveRuntimeKey($this->issuerSecret, 'ALSHIFA01', self::OTHER_MACHINE);
        $this->assertCount(1, $payload['legacy_keys']);
        $this->assertSame($oldKey, LicenseCrypto::unwrapKey($payload['legacy_keys'][0], self::MACHINE));
    }

    public function test_activation_page_sends_a_request_and_waits(): void
    {
        $this->asClient();
        Http::fake([
            'cloud.test/api/license/request' => Http::response(['token' => 'tok123', 'status' => 'pending']),
            'cloud.test/api/license/request-status' => Http::response(['status' => 'pending']),
        ]);

        $this->get(route('license.show'))->assertStatus(403)->assertSee('Request bhejein');
        $this->post(route('license.request'), ['shop_name' => 'Al Shifa', 'phone' => '0300'])
            ->assertRedirect(route('license.show'));
        $this->assertSame('tok123', app(LicenseRequestClient::class)->current()['token']);
        $this->get(route('license.show'))->assertSee('admin ke paas hai');
        $this->post(route('license.fetch'))->assertRedirect(route('license.show'));
    }

    public function test_admin_panel_is_for_admins_on_the_live_server_only(): void
    {
        $store = User::factory()->create();
        $store->forceFill(['type' => 'store'])->save();
        $this->actingAs($store)->get(route('admin.licenses.index'))->assertForbidden();

        $this->actingAs($this->admin());
        $this->get(route('admin.licenses.index'))->assertOk();
        // A client PC never takes requests (locked without a license, 404 with one).
        $this->asClient();
        $this->postJson('/api/license/request', ['machine_id' => self::MACHINE, 'shop_name' => 'A', 'phone' => '1'])->assertForbidden();
        $this->installLicense($this->makeLicense());
        $this->postJson('/api/license/request', ['machine_id' => self::MACHINE, 'shop_name' => 'A', 'phone' => '1'])->assertNotFound();
        $this->get(route('admin.licenses.index'))->assertNotFound();
        $this->assertSame(0, LicenseRequest::count());
    }

    public function test_panel_says_what_is_missing_when_the_issuer_key_is_not_set_up(): void
    {
        config(['license.issuer_key' => null]);
        $this->assertStringContainsString('LICENSE_ISSUER_KEY', app(LicenseIssuer::class)->problem());

        file_put_contents($this->licenseDir . '/other.key', base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));
        config(['license.issuer_key' => $this->licenseDir . '/other.key']);
        $this->assertStringContainsString('mismatch', app(LicenseIssuer::class)->problem());
    }
}
