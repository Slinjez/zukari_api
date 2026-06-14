<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\GlucoseLogRepository;
use App\Service\HealthLogImportService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/glucose-logs')]
final class GlucoseLogController extends AbstractController
{
    public function __construct(
        private readonly GlucoseLogRepository $glucoseLogs,
        private readonly HealthLogImportService $importer,
    ) {
    }

    #[Route('', name: 'api_glucose_logs_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $logs = $this->glucoseLogs->findForUser(
            $user,
            $this->optionalDate($request->query->get('from')),
            $this->optionalDate($request->query->get('to')),
            (int) ($request->query->get('limit') ?: 100)
        );

        return $this->json([
            'status' => 'ok',
            'items' => array_map(static fn ($log) => $log->toApiArray(), $logs),
        ]);
    }

    #[Route('', name: 'api_glucose_logs_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        try {
            $log = $this->importer->upsertGlucoseLog($user, $this->jsonBody($request), 'manual');
            $this->glucoseLogs->save($log);
        } catch (UniqueConstraintViolationException) {
            return $this->problem('This glucose reading already exists on your account.', 409);
        } catch (\Throwable $exception) {
            return $this->problem($exception->getMessage(), 422);
        }

        return $this->json([
            'status' => 'ok',
            'item' => $log->toApiArray(),
        ], 201);
    }

    #[Route('/import', name: 'api_glucose_logs_import', methods: ['POST'])]
    public function import(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $data = $this->jsonBody($request);
        $items = $data['items'] ?? $data['glucoseLogs'] ?? [];

        if (!is_array($items)) {
            return $this->problem('items must be an array.', 422);
        }

        $result = $this->importer->importGlucoseLogs($user, array_values($items), (string) ($data['source'] ?? 'mobile_sync'));

        return $this->json([
            'status' => $result['failedCount'] > 0 ? 'partial' : 'ok',
            'result' => $result,
        ], $result['failedCount'] > 0 ? 207 : 200);
    }

    #[Route('/{id<\d+>}', name: 'api_glucose_logs_update', methods: ['PATCH'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $existing = $this->glucoseLogs->findOneForUser($user, $id);

        if (!$existing) {
            return $this->problem('Glucose reading not found.', 404);
        }

        $data = $this->jsonBody($request);
        try {
            $log = $this->importer->fillGlucoseLog($existing, $user, $data, $existing->getSource());
            $this->glucoseLogs->save($log);
        } catch (\Throwable $exception) {
            return $this->problem($exception->getMessage(), 422);
        }

        return $this->json([
            'status' => 'ok',
            'item' => $log->toApiArray(),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'api_glucose_logs_delete', methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $log = $this->glucoseLogs->findOneForUser($user, $id);

        if (!$log) {
            return $this->problem('Glucose reading not found.', 404);
        }

        $this->glucoseLogs->remove($log);

        return $this->json(['status' => 'ok']);
    }

    private function optionalDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable((string) $value);
        } catch (\Throwable) {
            return null;
        }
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
        return $this->json(['status' => 'fail', 'message' => $message], $statusCode);
    }
}
