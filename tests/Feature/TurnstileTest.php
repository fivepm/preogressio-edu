<?php

namespace Tests\Feature;

use App\Rules\Turnstile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    public function test_turnstile_rule_passes_when_siteverify_returns_success(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);

        $validator = Validator::make(
            ['cf-turnstile-response' => 'valid-token'],
            ['cf-turnstile-response' => ['required', new Turnstile('127.0.0.1')]]
        );

        $this->assertTrue($validator->passes());

        Http::assertSent(function (Request $request) {
            return $request->url() === Turnstile::VERIFY_URL
                && $request->isForm()
                && $request['secret'] === 'test-secret'
                && $request['response'] === 'valid-token'
                && $request['remoteip'] === '127.0.0.1';
        });
    }

    public function test_turnstile_rule_fails_when_siteverify_returns_false(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => false], 200),
        ]);

        $validator = Validator::make(
            ['cf-turnstile-response' => 'invalid-token'],
            ['cf-turnstile-response' => ['required', new Turnstile('127.0.0.1')]]
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('cf-turnstile-response'));
    }

    public function test_turnstile_rule_fails_on_http_or_connection_error(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response([], 500),
        ]);

        $serverErrorValidator = Validator::make(
            ['cf-turnstile-response' => 'token'],
            ['cf-turnstile-response' => ['required', new Turnstile('127.0.0.1')]]
        );

        $this->assertTrue($serverErrorValidator->fails());

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $connectionErrorValidator = Validator::make(
            ['cf-turnstile-response' => 'token'],
            ['cf-turnstile-response' => ['required', new Turnstile('127.0.0.1')]]
        );

        $this->assertTrue($connectionErrorValidator->fails());
    }

    public function test_turnstile_blade_component_renders_widget(): void
    {
        config()->set('progressio.turnstile.site_key', '1x00000000000000000000AA');

        $view = $this->withViewErrors([])->blade('<x-turnstile />');

        $view->assertSee('cf-turnstile', false);
        $view->assertSee('data-sitekey="1x00000000000000000000AA"', false);
        $view->assertSee('data-response-field-name="cf-turnstile-response"', false);
    }
}
