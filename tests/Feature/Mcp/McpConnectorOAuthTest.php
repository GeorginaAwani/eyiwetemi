<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

class McpConnectorOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'https://claude.ai/api/mcp/auth_callback';

    private const STATE = 'connector-state';

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->author()->create();
        Work::factory()->novel()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);
    }

    /**
     * A connector registers itself first (dynamic client registration), as Claude does.
     */
    private function registerConnector(): string
    {
        return $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => [self::CALLBACK],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
        ])->assertCreated()->json('client_id');
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * @return array{verifier: string, query: string}
     */
    private function authorizationRequest(string $clientId): array
    {
        $verifier = str_repeat('v', 64);

        return [
            'verifier' => $verifier,
            'query' => http_build_query([
                'response_type' => 'code',
                'client_id' => $clientId,
                'redirect_uri' => self::CALLBACK,
                'scope' => 'mcp:use',
                'state' => self::STATE,
                'code_challenge' => $this->base64Url(hash('sha256', $verifier, true)),
                'code_challenge_method' => 'S256',
            ]),
        ];
    }

    /**
     * Posts the consent screen's Allow form, as the browser would, with the values the screen carries.
     */
    private function allow(string $clientId): TestResponse
    {
        return $this->post('/oauth/authorize', [
            'state' => self::STATE,
            'client_id' => $clientId,
            'auth_token' => session('authToken'),
        ]);
    }

    public function test_the_discovery_documents_name_the_endpoints_a_connector_needs(): void
    {
        $protected = $this->getJson('/.well-known/oauth-protected-resource')->assertOk();
        $this->assertSame(url('/'), $protected->json('authorization_servers.0'));
        $this->assertSame(['mcp:use'], $protected->json('scopes_supported'));

        $server = $this->getJson('/.well-known/oauth-authorization-server')->assertOk();
        $this->assertStringEndsWith('/oauth/authorize', $server->json('authorization_endpoint'));
        $this->assertStringEndsWith('/oauth/token', $server->json('token_endpoint'));
        $this->assertStringEndsWith('/oauth/register', $server->json('registration_endpoint'));
        $this->assertSame(['S256'], $server->json('code_challenge_methods_supported'));
    }

    public function test_the_plan_server_answers_a_missing_token_with_the_challenge_a_connector_follows(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-11-25',
            'Mcp-Method' => 'tools/list',
        ])
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');
    }

    public function test_a_signed_out_visitor_is_sent_to_sign_in_and_then_back_to_the_consent_screen(): void
    {
        $clientId = $this->registerConnector();
        $request = $this->authorizationRequest($clientId);

        $this->get('/oauth/authorize?'.$request['query'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('url.intended', fn (string $intended): bool => str_contains($intended, '/oauth/authorize'));
    }

    public function test_the_author_sees_the_consent_screen_with_allow_and_cancel(): void
    {
        $clientId = $this->registerConnector();
        $request = $this->authorizationRequest($clientId);

        $this->actingAs($this->author)
            ->get('/oauth/authorize?'.$request['query'])
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/ConnectClaude')
                ->where('isAuthor', true)
                ->where('state', self::STATE)
                ->where('clientId', $clientId)
                ->has('authToken')
                ->has('csrfToken'));
    }

    public function test_a_reader_sees_the_refusal_and_cannot_approve_so_no_code_is_issued(): void
    {
        $reader = User::factory()->reader()->create();
        $clientId = $this->registerConnector();
        $request = $this->authorizationRequest($clientId);

        $this->actingAs($reader)
            ->get('/oauth/authorize?'.$request['query'])
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/ConnectClaude')
                ->where('isAuthor', false));

        $this->allow($clientId)->assertForbidden();

        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
        $this->assertSame(0, DB::table('oauth_access_tokens')->count());
    }

    public function test_cancel_sends_the_connector_back_with_access_denied_and_issues_nothing(): void
    {
        $clientId = $this->registerConnector();
        $request = $this->authorizationRequest($clientId);

        $this->actingAs($this->author)->get('/oauth/authorize?'.$request['query']);

        $this->call('DELETE', '/oauth/authorize', [
            'state' => self::STATE,
            'client_id' => $clientId,
            'auth_token' => session('authToken'),
        ])->assertRedirect()
            ->assertRedirectContains('error=access_denied');

        $this->assertSame(0, DB::table('oauth_auth_codes')->count());
    }

    public function test_the_author_allows_the_connector_and_it_opens_the_plan_server_with_the_token_it_gets(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('Tests', 'users');

        $clientId = $this->registerConnector();
        $request = $this->authorizationRequest($clientId);

        $this->actingAs($this->author)->get('/oauth/authorize?'.$request['query']);

        $callback = $this->allow($clientId)->assertRedirect();
        $this->assertStringStartsWith(self::CALLBACK, $callback->headers->get('Location'));

        parse_str((string) parse_url($callback->headers->get('Location'), PHP_URL_QUERY), $returned);
        $this->assertSame(self::STATE, $returned['state']);

        $token = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'code' => $returned['code'],
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => $request['verifier'],
        ])->assertOk()->json('access_token');

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'list_works', 'arguments' => []]], [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-11-25',
            'Mcp-Method' => 'tools/call',
            'Mcp-Name' => 'list_works',
            'Authorization' => 'Bearer '.$token,
        ])
            ->assertOk()
            ->assertJsonPath('result.structuredContent.works.0.slug', 'the-tide-house');
    }
}
