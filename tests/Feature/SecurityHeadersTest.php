<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<string, string>  $expectedHeaders
 */
function assertSecurityHeaders(TestResponse $response, array $expectedHeaders): void
{
    foreach ($expectedHeaders as $header => $value) {
        $response->assertHeader($header, $value);
    }
}

/**
 * @return array<string, string>
 */
function expectedSecurityHeaders(): array
{
    return [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];
}

test('security headers are added to public, guest and authenticated responses', function () {
    $expected = expectedSecurityHeaders();

    assertSecurityHeaders($this->get(route('home'))->assertOk(), $expected);
    assertSecurityHeaders($this->get(route('login'))->assertOk(), $expected);
    assertSecurityHeaders($this->get(route('dashboard'))->assertRedirect(route('login')), $expected);

    $owner = User::factory()->owner()->create();

    assertSecurityHeaders($this->actingAs($owner)->get(route('dashboard'))->assertOk(), $expected);
});

test('forwarded client addresses are ignored unless trusted proxies are configured', function () {
    Route::get('/_test/remote-address', fn (Request $request): string => (string) $request->ip());

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.20'])
        ->get('/_test/remote-address')
        ->assertOk()
        ->assertSeeText('203.0.113.10')
        ->assertDontSee('198.51.100.20');
});

test('processed client addresses are read from proxies listed in the trusted proxies config', function () {
    Route::get('/_test/remote-address', fn (Request $request): string => (string) $request->ip());

    config(['app.trusted_proxies' => '203.0.113.0/24, 10.0.0.1']);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.20'])
        ->get('/_test/remote-address')
        ->assertOk()
        ->assertSeeText('198.51.100.20');

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.20'])
        ->get('/_test/remote-address')
        ->assertOk()
        ->assertSeeText('192.0.2.99');
});

test('an explicit wildcard trusts the calling proxy address', function () {
    Route::get('/_test/remote-address', fn (Request $request): string => (string) $request->ip());

    config(['app.trusted_proxies' => '*']);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.20'])
        ->get('/_test/remote-address')
        ->assertOk()
        ->assertSeeText('198.51.100.20');
});
