<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\FoodLogRepository;
use App\Service\HealthLogImportService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/food-logs')]
final class FoodLogController extends AbstractController
{
    public function __construct(
        private readonly FoodLogRepository $foodLogs,
        private readonly HealthLogImportService $importer,
    ) {
    }

    #[Route('', name: 'api_food_logs_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $logs = $this->foodLogs->findForUser(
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

    #[Route('', name: 'api_food_logs_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        try {
            $log = $this->importer->upsertFoodLog($user, $this->jsonBody($request), 'manual');
            $this->foodLogs->save($log);
        } catch (UniqueConstraintViolationException) {
            return $this->problem('This food log already exists on your account.', 409);
        } catch (\Throwable $exception) {
            return $this->problem($exception->getMessage(), 422);
        }

        return $this->json([
            'status' => 'ok',
            'item' => $log->toApiArray(),
        ], 201);
    }

    #[Route('/import', name: 'api_food_logs_import', methods: ['POST'])]
    public function import(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $data = $this->jsonBody($request);
        $items = $data['items'] ?? $data['foodLogs'] ?? [];

        if (!is_array($items)) {
            return $this->problem('items must be an array.', 422);
        }

        $result = $this->importer->importFoodLogs($user, array_values($items), (string) ($data['source'] ?? 'mobile_sync'));

        return $this->json([
            'status' => $result['failedCount'] > 0 ? 'partial' : 'ok',
            'result' => $result,
        ], $result['failedCount'] > 0 ? 207 : 200);
    }

    #[Route('/{id<\d+>}', name: 'api_food_logs_update', methods: ['PATCH'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $existing = $this->foodLogs->findOneForUser($user, $id);

        if (!$existing) {
            return $this->problem('Food log not found.', 404);
        }

        $data = $this->jsonBody($request);
        try {
            $log = $this->importer->fillFoodLog($existing, $user, $data, $existing->getSource());
            $this->foodLogs->save($log);
        } catch (\Throwable $exception) {
            return $this->problem($exception->getMessage(), 422);
        }

        return $this->json([
            'status' => 'ok',
            'item' => $log->toApiArray(),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'api_food_logs_delete', methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $log = $this->foodLogs->findOneForUser($user, $id);

        if (!$log) {
            return $this->problem('Food log not found.', 404);
        }

        $this->foodLogs->remove($log);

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
