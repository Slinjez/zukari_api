<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Google\Client as GoogleClient;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly ParameterBagInterface $params,
    ) {
    }

    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        $name = trim((string) ($data['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? $data['identifier'] ?? '')));
        $phone = $this->normalizePhone((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $diabetesType = (string) ($data['diabetesType'] ?? 'type_1');

        if ($name === '') {
            return $this->problem('Name is required.', 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->problem('A valid email address is required.', 422);
        }

        if ($phone === '') {
            return $this->problem('Mobile number is required.', 422);
        }

        if (mb_strlen($password) < 8) {
            return $this->problem('Password must be at least 8 characters.', 422);
        }

        if ($this->users->findOneByEmail($email)) {
            return $this->problem('An account with this email already exists.', 409);
        }

        if ($this->users->findOneByPhone($phone)) {
            return $this->problem('An account with this mobile number already exists.', 409);
        }

        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setPhone($phone)
            ->setDiabetesType($diabetesType)
            ->setProvider('local')
            ->setRoles(['ROLE_USER']);

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->markLoggedIn();

        try {
            $this->users->save($user);
        } catch (UniqueConstraintViolationException) {
            return $this->problem('An account with those details already exists.', 409);
        }

        return $this->authResponse($user, 201);
    }

    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        $identifier = trim((string) ($data['identifier'] ?? $data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($identifier === '') {
            return $this->problem('Email or mobile number is required.', 422);
        }

        if ($password === '') {
            return $this->problem('Password is required.', 422);
        }

        $user = $this->findUserByIdentifier($identifier);

        if (!$user || !$user->getPassword() || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return $this->problem('Invalid login details.', 401);
        }

        $user->markLoggedIn();
        $this->users->save($user);

        return $this->authResponse($user);
    }

    #[Route('/google', name: 'api_auth_google', methods: ['POST'])]
    public function google(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);
        $idToken = trim((string) ($data['idToken'] ?? $data['credential'] ?? ''));

        if ($idToken === '') {
            return $this->problem('Google token is required.', 422);
        }

        $googleClientId = trim((string) ($_ENV['GOOGLE_CLIENT_ID'] ?? $_SERVER['GOOGLE_CLIENT_ID'] ?? ''));

        if ($googleClientId === '' || str_contains($googleClientId, 'your-google')) {
            return $this->problem('Google login is not configured on the API.', 500);
        }

        $client = new GoogleClient(['client_id' => $googleClientId]);
        $payload = $client->verifyIdToken($idToken);

        if (!$payload || empty($payload['sub']) || empty($payload['email'])) {
            return $this->problem('Invalid Google token.', 401);
        }

        $googleId = (string) $payload['sub'];
        $email = mb_strtolower(trim((string) $payload['email']));
        $name = trim((string) ($payload['name'] ?? $email));
        $isEmailVerified = (bool) ($payload['email_verified'] ?? false);

        $user = $this->users->findOneByGoogleId($googleId) ?? $this->users->findOneByEmail($email);

        if (!$user) {
            $user = (new User())
                ->setEmail($email)
                ->setName($name)
                ->setProvider('google')
                ->setRoles(['ROLE_USER']);
        }

        $user
            ->setGoogleId($googleId)
            ->setProvider('google')
            ->setIsEmailVerified($isEmailVerified)
            ->markLoggedIn();

        if ($user->getName() === '' && $name !== '') {
            $user->setName($name);
        }

        try {
            $this->users->save($user);
        } catch (UniqueConstraintViolationException) {
            return $this->problem('A Google account with those details already exists.', 409);
        }

        return $this->authResponse($user);
    }

    private function authResponse(User $user, int $statusCode = 200): JsonResponse
    {
        return $this->json([
            'status' => 'ok',
            'token' => $this->jwtManager->create($user),
            'user' => $user->toApiArray(),
        ], $statusCode);
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return $this->users->findOneByEmail($identifier);
        }

        $phone = $this->normalizePhone($identifier);

        return $phone !== '' ? $this->users->findOneByPhone($phone) : null;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = trim($phone);

        if ($phone === '') {
            return '';
        }

        if (str_starts_with($phone, '+')) {
            return '+' . preg_replace('/\D+/', '', mb_substr($phone, 1));
        }

        $digits = preg_replace('/\D+/', '', $phone) ?: '';

        if ($digits === '') {
            return '';
        }

        // Default local convenience for Kenya numbers typed as 0712... or 712...
        if (str_starts_with($digits, '0')) {
            $digits = '254' . ltrim($digits, '0');
        } elseif (strlen($digits) === 9 && preg_match('/^[17]/', $digits) === 1) {
            $digits = '254' . $digits;
        }

        return '+' . $digits;
    }

    private function jsonBody(Request $request): array
    {
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            $data = json_decode($request->getContent() ?: '{}', true);
        }

        return is_array($data) ? $data : [];
    }

    private function problem(string $message, int $statusCode): JsonResponse
    {
        return $this->json([
            'status' => 'fail',
            'message' => $message,
        ], $statusCode);
    }
}
