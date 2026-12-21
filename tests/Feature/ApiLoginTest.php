<?php

use App\Mail\LoginCodeMail;
use App\Models\LoginToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('emails a one-time code to any address', function () {
    Mail::fake();

    $this->postJson(route('auth.code'), ['email' => 'someone@example.com'])
        ->assertOk()
        ->assertJsonPath('message', __('auth.login.code_sent'));

    Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail): bool => $mail->hasTo('someone@example.com'));

    expect(LoginToken::query()->where('identifier', 'someone@example.com')->count())->toBe(1);
});

it('carries the code and address in the emailed link', function () {
    Mail::fake();

    $this->postJson(route('auth.code'), ['email' => 'someone@example.com'])->assertOk();

    $mail = Mail::sent(LoginCodeMail::class)->first();

    expect($mail->link)->toBe(route('home', ['code' => $mail->code, 'email' => 'someone@example.com']));
});

it('exchanges a valid code for a token and creates the account', function () {
    Mail::fake();

    $this->postJson(route('auth.code'), ['email' => 'new@example.com'])->assertOk();

    $code = Mail::sent(LoginCodeMail::class)->first()->code;

    $response = $this->postJson(route('auth.verify'), [
        'email' => 'new@example.com',
        'code' => $code,
    ])
        ->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'expires_in', 'user' => ['name', 'email']])
        ->assertJsonPath('token_type', 'bearer')
        ->assertJsonPath('user.email', 'new@example.com')
        ->assertJsonPath('user.name', 'new');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();

    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
});

it('rejects an unknown code', function () {
    LoginToken::factory()->code('123456')->create(['identifier' => 'x@example.com']);

    $this->postJson(route('auth.verify'), ['email' => 'x@example.com', 'code' => '999999'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('rejects an expired code', function () {
    LoginToken::factory()->code('123456')->expired()->create(['identifier' => 'x@example.com']);

    $this->postJson(route('auth.verify'), ['email' => 'x@example.com', 'code' => '123456'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('cannot reuse a consumed code', function () {
    LoginToken::factory()->code('123456')->consumed()->create(['identifier' => 'x@example.com']);

    $this->postJson(route('auth.verify'), ['email' => 'x@example.com', 'code' => '123456'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('rejects a malformed address', function () {
    $this->postJson(route('auth.code'), ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('guards the authenticated endpoints', function () {
    $this->getJson(route('auth.me'))->assertUnauthorized();
});

it('returns the authenticated user for a valid token', function () {
    $user = User::factory()->create();

    $token = Auth::guard('api')->login($user);
    Auth::forgetGuards();

    $this->withToken($token)->getJson(route('auth.me'))
        ->assertOk()
        ->assertJsonPath('email', $user->email);
});

it('rotates the token on refresh', function () {
    $user = User::factory()->create();

    $token = Auth::guard('api')->login($user);
    Auth::forgetGuards();

    $response = $this->withToken($token)->postJson(route('auth.refresh'))
        ->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'expires_in']);

    expect($response->json('token'))->toBeString()->not->toBeEmpty()
        ->not->toBe($token);
});

it('invalidates the token on logout', function () {
    $user = User::factory()->create();

    $token = Auth::guard('api')->login($user);
    Auth::forgetGuards();

    $this->withToken($token)->postJson(route('auth.logout'))->assertOk();

    $this->withToken($token)->getJson(route('auth.me'))->assertUnauthorized();
});
