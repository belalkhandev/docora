<?php

use Illuminate\Support\Arr;

test('a bangla reader is told in bangla what is wrong with a form', function (): void {
    $this->withHeader('Accept-Language', 'bn')
        ->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'ইমেইল দিতে হবে।')
        ->assertJsonPath('errors.password.0', 'পাসওয়ার্ড দিতে হবে।')
        ->assertJsonPath('message', fn (string $message): bool => preg_match('/[A-Za-z]/', $message) === 0);
});

test('a wrong password is explained in the language of the reader', function (string $language, string $message): void {
    $this->withHeader('Accept-Language', $language)
        ->postJson('/api/v1/auth/login', ['email' => 'nobody@docora.test', 'password' => 'wrong', 'device_name' => 'Phone'])
        ->assertUnprocessable()
        ->assertJsonPath('message', $message);
})->with([
    'bangla' => ['bn', 'ইমেইল, ফোন অথবা পাসওয়ার্ড ভুল।'],
    'english' => ['en', 'These credentials do not match our records.'],
]);

test('every general message of the framework has a bangla one with the same placeholders', function (string $file): void {
    $placeholders = function (string $text): array {
        preg_match_all('/:[a-z]+/', $text, $found);

        return collect($found[0])->unique()->sort()->values()->all();
    };
    $english = Arr::dot(Arr::except(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php"), ['custom', 'attributes']));
    $bangla = Arr::dot(Arr::except(require lang_path("bn/{$file}.php"), ['attributes']));

    expect(array_diff_key($english, $bangla))->toBe([]);

    foreach ($english as $key => $text) {
        expect($placeholders($bangla[$key]))->toBe($placeholders($text), $key);
    }
})->with(['validation', 'auth', 'passwords']);
