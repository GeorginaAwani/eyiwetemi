<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class McpTokenCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_issues_a_token_for_the_author_that_is_shown_once(): void
    {
        $author = User::factory()->author()->create();

        $this->assertSame(0, Artisan::call('eyiwetemi:mcp-token'));

        preg_match('/\d+\|[A-Za-z0-9]+/', Artisan::output(), $matches);

        $this->assertSame($author->id, PersonalAccessToken::findToken($matches[0] ?? '')?->tokenable_id);
        $this->assertSame(['mcp-plans'], $author->tokens()->pluck('name')->all());
    }

    public function test_revoke_removes_only_the_plan_server_tokens(): void
    {
        $author = User::factory()->author()->create();
        $author->createToken('mcp-plans');
        $author->createToken('mcp-plans');
        $author->createToken('something-else');

        $this->artisan('eyiwetemi:mcp-token', ['--revoke' => true])->assertSuccessful();

        $this->assertSame(['something-else'], $author->tokens()->pluck('name')->all());
    }

    public function test_it_fails_when_there_is_no_author_account(): void
    {
        User::factory()->reader()->create();

        $this->artisan('eyiwetemi:mcp-token')->assertFailed();
    }
}
