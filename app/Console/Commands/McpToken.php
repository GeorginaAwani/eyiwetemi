<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Passport\ClientRepository;
use RuntimeException;

/**
 * A Passport access token for the plan server, for a client that can't sign in through the browser (Claude Code, for
 * one). It is shown once; --revoke revokes every token this command issued.
 */
#[Signature('eyiwetemi:mcp-token {--revoke : Revoke every plan server token}')]
#[Description('Issue an access token for the plan MCP server, or revoke the ones issued')]
class McpToken extends Command
{
    /** The name each token is issued under, so --revoke touches only these. */
    public const TOKEN_NAME = 'mcp-plans';

    /** The scope the plan server's consent grants, and the one these tokens carry. */
    private const SCOPE = 'mcp:use';

    public function handle(ClientRepository $clients): int
    {
        $author = User::query()->where('role', UserRole::Author)->first();

        if ($author === null) {
            $this->error('There is no author account yet. Set one up with eyiwetemi:author first.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $revoked = $author->tokens()->where('name', self::TOKEN_NAME)->where('revoked', false)->get()
                ->each(fn ($token) => $token->revoke())
                ->count();

            $this->info("Revoked {$revoked} plan server token(s).");

            return self::SUCCESS;
        }

        $this->ensurePersonalAccessClient($clients);

        $token = $author->createToken(self::TOKEN_NAME, [self::SCOPE])->accessToken;

        $this->line($token);
        $this->newLine();
        $this->warn('Shown once. Send it as "Authorization: Bearer <token>". Run with --revoke to revoke every token.');

        return self::SUCCESS;
    }

    /**
     * Passport issues personal tokens through a personal access client; one is made the first time it's needed.
     */
    private function ensurePersonalAccessClient(ClientRepository $clients): void
    {
        try {
            $clients->personalAccessClient((string) config('auth.guards.api.provider'));
        } catch (RuntimeException) {
            $clients->createPersonalAccessGrantClient('Eyiwetemi plans', (string) config('auth.guards.api.provider'));
        }
    }
}
