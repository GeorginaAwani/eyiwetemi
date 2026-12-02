<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The token Claude Code (or any client) sends as a bearer token to the plan server. It is shown once; --revoke removes
 * every token this command issued.
 */
#[Signature('eyiwetemi:mcp-token {--revoke : Revoke every plan server token}')]
#[Description('Issue a bearer token for the plan MCP server, or revoke the ones issued')]
class McpToken extends Command
{
    /** The name each token is issued under, so --revoke removes only these. */
    public const TOKEN_NAME = 'mcp-plans';

    public function handle(): int
    {
        $author = User::query()->where('role', UserRole::Author)->first();

        if ($author === null) {
            $this->error('There is no author account yet. Set one up with eyiwetemi:author first.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $revoked = $author->tokens()->where('name', self::TOKEN_NAME)->delete();

            $this->info("Revoked {$revoked} plan server token(s).");

            return self::SUCCESS;
        }

        $token = $author->createToken(self::TOKEN_NAME)->plainTextToken;

        $this->line($token);
        $this->newLine();
        $this->warn('Shown once. Send it as "Authorization: Bearer <token>". Run with --revoke to revoke every token.');

        return self::SUCCESS;
    }
}
