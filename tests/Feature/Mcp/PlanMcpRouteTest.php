<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

class PlanMcpRouteTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/mcp';

    protected function setUp(): void
    {
        parent::setUp();

        app(ClientRepository::class)->createPersonalAccessGrantClient('Tests', 'users');
    }

    /**
     * The headers a client sends with a JSON-RPC call, and the bearer token when there is one.
     *
     * @return array<string, string>
     */
    private function headers(string $method, ?string $token, ?string $name = null): array
    {
        $headers = [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-11-25',
            'Mcp-Method' => $method,
        ];

        if ($name !== null) {
            $headers['Mcp-Name'] = $name;
        }

        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $headers;
    }

    private function listTools(?string $token): TestResponse
    {
        return $this->postJson(
            self::ENDPOINT,
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'],
            $this->headers('tools/list', $token),
        );
    }

    /**
     * A token issued the way eyiwetemi:mcp-token issues one.
     */
    private function tokenFor(User $user): string
    {
        return $user->createToken('mcp-plans', ['mcp:use'])->accessToken;
    }

    public function test_a_request_with_no_token_is_refused(): void
    {
        $this->listTools(null)->assertUnauthorized();
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->listTools('not.a.token')->assertUnauthorized();
    }

    public function test_a_token_of_someone_who_is_not_the_author_is_forbidden(): void
    {
        $reader = User::factory()->reader()->create();

        $this->listTools($this->tokenFor($reader))->assertForbidden();
    }

    public function test_the_author_sees_the_plan_tools_with_read_tools_marked_read_only_and_no_delete_tool(): void
    {
        $author = User::factory()->author()->create();

        $tools = collect($this->listTools($this->tokenFor($author))
            ->assertOk()
            ->json('result.tools'));

        $this->assertSame(true, $tools->firstWhere('name', 'list_works')['annotations']['readOnlyHint']);
        $this->assertSame(true, $tools->firstWhere('name', 'read_plan')['annotations']['readOnlyHint']);
        $this->assertNotSame(true, $tools->firstWhere('name', 'add_character')['annotations']['readOnlyHint'] ?? false);
        $this->assertFalse($tools->pluck('name')->contains(fn (string $name): bool => str_contains($name, 'delete')));
    }

    public function test_the_author_can_call_a_tool_over_http(): void
    {
        $author = User::factory()->author()->create();
        Work::factory()->novel()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);

        $this->postJson(
            self::ENDPOINT,
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'list_works', 'arguments' => []]],
            $this->headers('tools/call', $this->tokenFor($author), 'list_works'),
        )
            ->assertOk()
            ->assertJsonPath('result.structuredContent.works.0.slug', 'the-tide-house');
    }
}
