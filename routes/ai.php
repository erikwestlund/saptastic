<?php

use App\Mcp\Servers\SaptasticServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', SaptasticServer::class)->middleware(['auth:sanctum', 'throttle:120,1']);
