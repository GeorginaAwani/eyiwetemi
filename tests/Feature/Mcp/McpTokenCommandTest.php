<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Client;
use Tests\TestCase;

class McpTokenCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_issues_an_access_token_for_the_author_that_is_shown_once(): void
    {
        $author = User::factory()->author()->create();

        $this->assertSame(0, Artisan::call('eyiwetemi:mcp-token'));

        $this->assertMatchesRegularExpression('/[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/', Artisan::output());
        $this->assertSame(['mcp-plans'], $author->tokens()->where('revoked', false)->pluck('name')->all());
    }

    public function test_it_makes_the_personal_access_client_the_first_time_it_is_needed(): void
    {
        User::factory()->author()->create();

        $this->assertSame(0, Client::query()->count());

        $this->artisan('eyiwetemi:mcp-token')->assertSuccessful();

        $this->assertSame(1, Client::query()->count());
    }

    public function test_revoke_revokes_only_the_plan_server_tokens(): void
    {
        $author = User::factory()->author()->create();
        $this->artisan('eyiwetemi:mcp-token')->assertSuccessful();
        $this->artisan('eyiwetemi:mcp-token')->assertSuccessful();
        $author->createToken('something-else');

        $this->artisan('eyiwetemi:mcp-token', ['--revoke' => true])->assertSuccessful();

        $this->assertSame(['something-else'], $author->tokens()->where('revoked', false)->pluck('name')->all());
        $this->assertSame(2, $author->tokens()->where('name', 'mcp-plans')->where('revoked', true)->count());
    }

    public function test_it_fails_when_there_is_no_author_account(): void
    {
        User::factory()->reader()->create();

        $this->artisan('eyiwetemi:mcp-token')->assertFailed();
    }
}
