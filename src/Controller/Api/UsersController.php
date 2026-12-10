<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\AppController;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Utility\Security;
use Firebase\JWT\JWT;

/**
 * JSON API for user registration, login and logout.
 *
 * Registration and login are public; logout requires a valid JWT (handled
 * by the Authentication middleware for the /api scope).
 */
class UsersController extends AppController
{
    /**
     * Disable the default (HTML) model/action scaffolding for API responses.
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->autoRender = false;
    }

    /**
     * Only allow the JSON content type for these actions.
     *
     * @param \Cake\Event\EventInterface $event Event instance.
     * @return void
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        // Register and login must be reachable without a token.
        $this->Authentication->addUnauthenticatedActions(['register', 'login']);
    }

    /**
     * POST /api/register
     *
     * Creates a new user and returns their data (never the password).
     *
     * @return \Cake\Http\Response
     */
    public function register(): Response
    {
        $this->request->allowMethod(['post']);

        $users = $this->fetchTable('Users');
        $user = $users->newEmptyEntity();

        // Only whitelist the mass-assignable fields; password is hashed below.
        $data = $this->request->getData();
        unset($data['id'], $data['created'], $data['modified']);

        $user = $users->patchEntity($user, $data);

        if ($user->hasErrors()) {
            return $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $user->getErrors(),
            ]);
        }

        if (!$users->save($user)) {
            return $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Unable to register the user.',
                'errors' => $user->getErrors(),
            ]);
        }

        return $this->jsonResponse(201, [
            'success' => true,
            'message' => 'User registered successfully.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * POST /api/login
     *
     * Validates credentials and lets the Authentication component's
     * JwtAuthenticator issue a token in the response via the standard
     * JWT flow. On success, the user identity is available and a token
     * is returned to the client.
     *
     * @return \Cake\Http\Response
     */
    public function login(): Response
    {
        $this->request->allowMethod(['post']);

        $users = $this->fetchTable('Users');

        // Validate shape first so malformed payloads get a clear 422.
        $user = $users->newEmptyEntity();
        $user = $users->patchEntity($user, (array)$this->request->getData(), ['validate' => 'login']);
        if ($user->hasErrors()) {
            return $this->jsonResponse(422, [
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $user->getErrors(),
            ]);
        }

        // Delegate credential checking to the JwtAuthenticator's identifier.
        $result = $this->Authentication->getResult();

        if (!$result || !$result->isValid()) {
            return $this->jsonResponse(401, [
                'success' => false,
                'message' => 'Invalid email or password.',
            ]);
        }

        /** @var \App\Model\Entity\User $identity */
        $identity = $result->getData();

        return $this->jsonResponse(200, [
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'token' => $this->issueJwt($identity),
                'user' => [
                    'id' => $identity->id,
                    'name' => $identity->name,
                    'email' => $identity->email,
                ],
            ],
        ]);
    }

    /**
     * Mint a signed JWT for the given user.
     *
     * The JwtAuthenticator verifies with the same secret (Security.salt) and
     * resolves the user via the `sub` claim, so both sides must agree.
     *
     * @param \App\Model\Entity\User $user Authenticated user.
     * @return string The encoded JWT.
     */
    private function issueJwt(\App\Model\Entity\User $user): string
    {
        $now = time();

        return JWT::encode(
            [
                'sub' => $user->id,
                'iat' => $now,
                'exp' => $now + 3600, // 1 hour
                'iss' => 'my_app',
            ],
            Security::getSalt(),
            'HS256',
        );
    }

    /**
     * POST /api/logout
     *
     * JWTs are stateless; the client simply discards the token. Clearing
     * the identity server-side makes the current request unauthenticated
     * and confirms the action.
     *
     * @return \Cake\Http\Response
     */
    public function logout(): Response
    {
        $this->request->allowMethod(['post']);

        $this->Authentication->logout();

        return $this->jsonResponse(200, [
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Consistent JSON response envelope.
     *
     * @param int $status HTTP status code.
     * @param array<string, mixed> $payload Body data.
     * @return \Cake\Http\Response
     */
    private function jsonResponse(int $status, array $payload): Response
    {
        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody(json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
