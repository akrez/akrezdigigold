<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

it('issues and resolves a jwt through the api guard', function () {
    $user = User::factory()->create();

    $token = Auth::guard('api')->login($user);

    expect($token)->toBeString()
        ->and(Auth::guard('api')->setToken($token)->user()?->getAuthIdentifier())
        ->toBe($user->getAuthIdentifier());
});
