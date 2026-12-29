<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public static function endpoints(): iterable
    {
        foreach (['invoice', 'invoice_status', 'work_services', 'payment_services'] as $resource) {
            yield "GET $resource" => ['GET', "/api/$resource"];
            yield "POST $resource" => ['POST', "/api/$resource"];
            yield "GET $resource/1" => ['GET', "/api/$resource/1"];
            yield "PUT $resource/1" => ['PUT', "/api/$resource/1"];
            yield "PATCH $resource/1" => ['PATCH', "/api/$resource/1"];
            yield "DELETE $resource/1" => ['DELETE', "/api/$resource/1"];
        }
    }

    #[DataProvider('endpoints')]
    public function test_endpoint_rejects_request_without_token(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_client_without_accept_header_still_gets_401_json(): void
    {
        $this->get('/api/invoice')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withToken('1|bukan-token')->getJson('/api/invoice')->assertUnauthorized();
    }

    public function test_command_issues_a_working_token_and_revoke_disables_it(): void
    {
        $token = $this->issueToken(['email' => 'klien@example.test']);

        $this->withToken($token)->getJson('/api/invoice')->assertOk();

        $this->artisan('api:token:revoke', ['email' => 'klien@example.test'])->assertSuccessful();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/invoice')->assertUnauthorized();
    }

    public function test_token_expires(): void
    {
        $token = $this->issueToken(['email' => 'klien@example.test', '--days' => 1]);

        $this->travel(2)->days();

        $this->withToken($token)->getJson('/api/invoice')->assertUnauthorized();
    }

    public function test_command_rejects_bad_input(): void
    {
        $this->artisan('api:token', ['email' => 'bukan-email'])->assertFailed();
        $this->artisan('api:token', ['email' => 'a@example.test', '--days' => 'x'])->assertFailed();
        $this->artisan('api:token:revoke', ['email' => 'tidak-ada@example.test'])->assertFailed();
        $this->assertSame(0, User::count());
    }

    private function issueToken(array $arguments): string
    {
        $this->assertSame(0, Artisan::call('api:token', $arguments));
        $this->assertSame(1, preg_match('/^\d+\|\S+$/m', Artisan::output(), $match), 'Token tidak tercetak.');

        return $match[0];
    }
}
