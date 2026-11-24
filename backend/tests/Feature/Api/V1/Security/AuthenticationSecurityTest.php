<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    Http::fake(); // The breached-password check answers "not found" instead of calling out.
});

const STRONG_PASSWORD = 'Correct-Horse-Battery-9!';

test('passwords are stored hashed and never returned', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@example.edu',
        'approved_at' => '2026-01-01', 'workload_hours' => 100,
        'password' => STRONG_PASSWORD, 'password_confirmation' => STRONG_PASSWORD,
    ])->assertOk();

    $stored = DB::table('users')->where('email', 'ana@example.edu')->value('password');
    expect($stored)->not->toBe(STRONG_PASSWORD)
        ->and(Hash::info($stored)['algoName'])->not->toBe('unknown')
        ->and(Hash::check(STRONG_PASSWORD, $stored))->toBeTrue()
        ->and($response->content())->not->toContain(STRONG_PASSWORD)
        ->and($response->content())->not->toContain($stored);

    $this->withToken($response->json('data.access_token'))->getJson('/api/v1/auth/me')
        ->assertOk()->assertJsonPath('data.name', 'Ana Reyes')->assertJsonMissingPath('data.password');
    $this->assertDatabaseHas('users', ['email' => 'ana@example.edu', 'workload_hours' => 0, 'approved_at' => null]);
    expect(User::query()->where('email', 'ana@example.edu')->first()->toArray())->not->toHaveKey('password');
});

test('sign-in is throttled per email and every attempt is audited without the password', function (): void {
    User::factory()->create(['email' => 'ana@example.edu', 'password' => STRONG_PASSWORD]);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.edu', 'password' => "wrong-{$attempt}"])->assertUnauthorized();
    }
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.edu', 'password' => STRONG_PASSWORD])
        ->assertTooManyRequests()->assertHeader('Retry-After');

    // Another account from the same address is not locked out by the first one.
    User::factory()->create(['email' => 'ben@example.edu', 'password' => STRONG_PASSWORD]);
    $this->postJson('/api/v1/auth/login', ['email' => 'ben@example.edu', 'password' => STRONG_PASSWORD])->assertOk();

    expect(DB::table('audit_logs')->where('action', 'auth.login_failed')->count())->toBe(5)
        ->and(DB::table('audit_logs')->where('action', 'auth.login_throttled')->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('action', 'auth.login')->count())->toBe(1)
        ->and(DB::table('audit_logs')->pluck('context')->implode(' '))->not->toContain('wrong-')
        ->and(DB::table('audit_logs')->pluck('context')->implode(' '))->not->toContain(STRONG_PASSWORD);
});

test('tokens expire after the configured lifetime', function (): void {
    config(['sanctum.expiration' => 60]);
    User::factory()->create(['email' => 'ana@example.edu', 'password' => STRONG_PASSWORD]);

    $login = $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.edu', 'password' => STRONG_PASSWORD])->assertOk();
    $token = $login->json('data.access_token');

    expect($login->json('data.expires_at'))->not->toBeNull()
        ->and(DB::table('personal_access_tokens')->value('expires_at'))->not->toBeNull();
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

    $this->travel(61)->minutes();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('password recovery mails an SPA link, hides which emails exist, and signs every device out', function (): void {
    Notification::fake();
    config(['app.frontend_url' => 'https://acadence.test']);
    $user = User::factory()->create(['email' => 'ana@example.edu', 'password' => STRONG_PASSWORD]);
    $user->createToken('laptop');

    $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@example.edu'])->assertOk()->json('message');
    $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.edu'])->assertOk()->json('message');
    expect($known)->toBe($unknown);

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$token): bool {
        $token = $notification->token;
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, 'https://acadence.test/reset-password?token=') && str_contains($url, 'email=ana%40example.edu');
    });

    $newPassword = 'Another-Strong-Pass-42';
    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'not-the-token', 'email' => 'ana@example.edu',
        'password' => $newPassword, 'password_confirmation' => $newPassword,
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token, 'email' => 'ana@example.edu',
        'password' => $newPassword, 'password_confirmation' => $newPassword,
    ])->assertOk();

    expect(Hash::check($newPassword, $user->refresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and(DB::table('audit_logs')->where('action', 'auth.password_reset')->where('actor_id', $user->id)->exists())->toBeTrue();
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.edu', 'password' => $newPassword])->assertOk();
});

test('password reset requests are throttled', function (): void {
    Notification::fake();
    foreach (range(1, 3) as $attempt) {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@example.edu'])->assertOk();
    }
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@example.edu'])->assertTooManyRequests();
    expect(DB::table('audit_logs')->where('action', 'auth.password_throttled')->count())->toBe(1);
});

test('the API only answers browsers from the allowed SPA origin', function (): void {
    config(['cors.allowed_origins' => ['https://acadence.test']]);
    $preflight = fn (string $origin) => $this->call('OPTIONS', '/api/v1/auth/login', server: [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ]);

    // With one allowed origin the header always names that origin, so a browser on any
    // other origin sees a mismatch and blocks the response.
    expect($preflight('https://acadence.test')->headers->get('Access-Control-Allow-Origin'))->toBe('https://acadence.test')
        ->and($preflight('https://evil.example')->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});
