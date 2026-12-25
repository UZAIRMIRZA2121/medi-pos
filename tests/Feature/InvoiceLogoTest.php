<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckActiveSubscription;
use App\Models\PrintSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceLogoTest extends TestCase
{
    use RefreshDatabase;

    /** 1x1 PNG, so the test does not need the GD extension. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckActiveSubscription::class);
        Storage::fake('public');
        $user = User::factory()->create();
        $user->forceFill(['type' => 'store'])->save();
        $this->actingAs($user);
    }

    public function test_uploaded_logo_opens_and_shows_on_the_pages(): void
    {
        $file = UploadedFile::fake()->createWithContent('logo.png', base64_decode(self::PNG));
        $this->post('/settings/print', ['heading' => 'INVOICE', 'logo' => $file])->assertSessionHasNoErrors();

        $url = PrintSetting::first()->logo_url;
        $this->assertStringStartsWith('/storage/logos/', $url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/settings/store')->assertOk()->assertSee($url, false);
    }

    public function test_missing_file_shows_no_broken_image(): void
    {
        PrintSetting::create(['logo' => '/storage/logos/gone.png']);

        $this->assertNull(PrintSetting::first()->logo_url);
        $this->get('/settings/store')->assertOk()->assertDontSee('gone.png');
    }

    public function test_rejected_logo_says_why_and_unsigned_uploads_are_refused(): void
    {
        $this->from('/settings/store')->followingRedirects()
            ->post('/settings/print', ['logo' => UploadedFile::fake()->create('list.pdf', 10, 'application/pdf')])
            ->assertSee('The logo must be an image');

        $this->call('PUT', '/storage/logos/x.png?upload=1', [], [], [], [], 'x')->assertForbidden();
        $this->get('/storage/../.env')->assertNotFound();
        Storage::disk('public')->assertMissing('logos/x.png');
    }
}
