<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Core\Configure;
use Cake\Http\Response;
use Cake\ORM\TableRegistry;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class JwtRevocationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            try {
                $payload = JWT::decode($m[1], new Key(Configure::read('Jwt.secret'), 'HS256'));
                $revoked = TableRegistry::getTableLocator()->get('RevokedTokens')
                    ->exists(['jti' => $payload->jti]);

                if ($revoked) {
                    return $this->json(401, 'Token has been revoked. Please log in again.');
                }
            } catch (\Throwable $e) {
                // Invalid or expired tokens are rejected by the authenticator.
            }
        }

        return $handler->handle($request);
    }

    private function json(int $status, string $message): ResponseInterface
    {
        return (new Response())
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody(json_encode(['success' => false, 'message' => $message]));
    }
}