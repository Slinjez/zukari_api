<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me')]
final class MeController extends AbstractController
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    #[Route('', name: 'api_me_show', methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['status' => 'fail', 'message' => 'Not authenticated.'], 401);
        }

        return $this->json([
            'status' => 'ok',
            'user' => $user->toApiArray(),
        ]);
    }

    #[Route('', name: 'api_me_update', methods: ['PATCH'])]
    public function update(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['status' => 'fail', 'message' => 'Not authenticated.'], 401);
        }

        $data = $this->jsonBody($request);

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);

            if ($name === '') {
                return $this->problem('Name cannot be empty.', 422);
            }

            $user->setName($name);
        }

        if (array_key_exists('phone', $data)) {
            $user->setPhone($this->normalizePhone((string) $data['phone']) ?: null);
        }

        if (array_key_exists('diabetesType', $data)) {
            $user->setDiabetesType((string) $data['diabetesType']);
        }

        try {
            $this->users->save($user);
        } catch (UniqueConstraintViolationException) {
            return $this->problem('Those profile details are already used by another account.', 409);
        }

        return $this->json([
            'status' => 'ok',
            'user' => $user->toApiArray(),
        ]);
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

        if (str_starts_with($digits, '0')) {
            $digits = '254' . ltrim($digits, '0');
        } elseif (strlen($digits) === 9 && preg_match('/^[17]/', $digits) === 1) {
            $digits = '254' . $digits;
        }

        return '+' . $digits;
    }

    private function problem(string $message, int $statusCode): JsonResponse
    {
        return $this->json([
            'status' => 'fail',
            'message' => $message,
        ], $statusCode);
    }
}
