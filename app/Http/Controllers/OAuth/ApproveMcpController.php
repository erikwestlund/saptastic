<?php

namespace App\Http\Controllers\OAuth;

use Illuminate\Http\Request;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class ApproveMcpController extends ApproveAuthorizationController
{
    private string $clientId;

    protected function getAuthRequestFromSession(Request $request): AuthorizationRequestInterface
    {
        $authorization = parent::getAuthRequestFromSession($request);
        abort_unless((string) $request->user()->id === (string) $authorization->getUser()->getIdentifier(), 403);
        $this->clientId = $authorization->getClient()->getIdentifier();

        return $authorization;
    }

    public function approve(Request $request, ResponseInterface $psrResponse): Response
    {
        $data = $request->validate(['access' => 'sometimes|in:none,read,write']);
        $response = parent::approve($request, $psrResponse);
        if ($response->isRedirect()) {
            $request->user()->setLibraryAccess($this->clientId, $data['access'] ?? 'none');
        }

        return $response;
    }
}
