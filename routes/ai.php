<?php

use App\Mcp\Servers\ZerrorsServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp', ZerrorsServer::class)->middleware(['auth:api', 'throttle:120,1'])->name('mcp');
