<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\ListIssuesTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Zerrors')]
#[Version('1.0.0')]
#[Instructions('Zerrors is an error tracker. When asked to fix an error caught by zerrors, call get-issue with its id, then find and fix the root cause in the current codebase.')]
class ZerrorsServer extends Server
{
    protected array $tools = [
        GetIssueTool::class,
        ListIssuesTool::class,
    ];
}
