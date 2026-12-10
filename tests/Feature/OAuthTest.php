<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class OAuthTest extends TestCase
{
    use RefreshDatabase;

    private function enableProviders(): void
    {
        config([
            'services.google.client_id' => 'gid', 'services.google.client_secret' => 'gsecret',
            'services.nikniq.client_id' => 'nid', 'services.nikniq.url' => 'https://nikniq.test',
            'services.nikniq.redirect' => 'http://localhost/auth/callback',
        ]);
    }

    public function test_buttons_hidden_until_configured_then_shown(): void
    {
        $this->get('/login')->assertDontSee('Continue with Google')->assertDontSee('Continue with nikniq.com');
        $this->enableProviders();
        $this->get('/login')->assertSee('Continue with Google')->assertSee('Continue with nikniq.com');
    }

    public function test_google_callback_creates_and_signs_in_user(): void
    {
        $this->enableProviders();
        $g = (new SocialiteUser)->map(['id' => 'g-123', 'name' => 'Grace', 'email' => 'Grace@Example.com', 'avatar' => 'https://img/a.png']);
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect(route('play'));

        $user = User::where('email', 'grace@example.com')->firstOrFail();
        $this->assertSame('g-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_links_existing_email_account(): void
    {
        $this->enableProviders();
        $existing = User::create(['name' => 'Grace', 'email' => 'grace@example.com']);
        $g = (new SocialiteUser)->map(['id' => 'g-9', 'name' => 'Grace H', 'email' => 'grace@example.com']);
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback');

        $this->assertSame(1, User::count());
        $this->assertSame('g-9', $existing->fresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_nikniq_redirect_uses_pkce_and_callback_signs_in(): void
    {
        $this->enableProviders();

        $res = $this->get('/auth/nikniq');
        $url = $res->headers->get('Location');
        $this->assertStringStartsWith('https://nikniq.test/sso/authorize?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame('nid', $q['client_id']);

        Http::fake(['nikniq.test/api/sso/token' => Http::response(['player' => ['id' => 'n-7', 'name' => 'Nik', 'email' => 'nik@example.com']])]);

        $this->get('/auth/callback?code=abc&state='.$q['state'])->assertRedirect(route('play'));

        $user = User::where('nikniq_id', 'n-7')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($r) => $r['code'] === 'abc' && filled($r['code_verifier']));
    }

    public function test_nikniq_callback_with_bad_state_is_rejected(): void
    {
        $this->enableProviders();
        $this->get('/auth/nikniq');
        $this->get('/auth/callback?code=abc&state=wrong')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
