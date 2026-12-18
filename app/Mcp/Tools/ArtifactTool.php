<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

abstract class ArtifactTool extends Tool
{
    protected bool $writes = false;

    final public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user && ($this->writes ? $user->canSaveArtifacts() : $user->canUseLibrary());
    }

    final public function handle(Request $request): ResponseFactory|Response
    {
        if (! $this->shouldRegister($request)) {
            return Response::error('This connection lacks the required artifact permission.');
        }

        return $this->execute($request);
    }

    abstract protected function execute(Request $request): ResponseFactory|Response;
}
