<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\ImportBatch;
use App\Entity\User;
use App\Repository\ImportBatchRepository;
use App\Service\HealthLogImportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/sync')]
final class SyncImportController extends AbstractController
{
    public function __construct(
        private readonly HealthLogImportService $importer,
        private readonly ImportBatchRepository $batches,
    ) {
    }

    #[Route('/import', name: 'api_sync_import', methods: ['POST'])]
    public function import(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->problem('Not authenticated.', 401);
        }

        $data = $this->jsonBody($request);
        $source = trim((string) ($data['source'] ?? 'mobile_sync')) ?: 'mobile_sync';

        $glucoseItems = is_array($data['glucoseLogs'] ?? null) ? array_values($data['glucoseLogs']) : [];
        $insulinItems = is_array($data['insulinLogs'] ?? null) ? array_values($data['insulinLogs']) : [];
        $foodItems = is_array($data['foodLogs'] ?? null) ? array_values($data['foodLogs']) : [];

        $total = count($glucoseItems) + count($insulinItems) + count($foodItems);

        if ($total === 0) {
            return $this->problem('Nothing to import. Send glucoseLogs, insulinLogs, or foodLogs.', 422);
        }

        $batch = (new ImportBatch())
            ->setUser($user)
            ->setImportType('combined')
            ->setSource($source);

        $glucose = $this->importer->importGlucoseLogs($user, $glucoseItems, $source);
        $insulin = $this->importer->importInsulinLogs($user, $insulinItems, $source);
        $food = $this->importer->importFoodLogs($user, $foodItems, $source);

        $imported = $glucose['imported'] + $insulin['imported'] + $food['imported'];
        $failed = $glucose['failedCount'] + $insulin['failedCount'] + $food['failedCount'];
        $skipped = 0;

        $errorSummary = $failed > 0 ? json_encode([
            'glucose' => $glucose['failed'],
            'insulin' => $insulin['failed'],
            'food' => $food['failed'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;

        $batch->finish($total, $imported, $skipped, $failed, $errorSummary);
        $this->batches->save($batch);

        return $this->json([
            'status' => $failed > 0 ? 'partial' : 'ok',
            'batch' => $batch->toApiArray(),
            'results' => [
                'glucose' => $glucose,
                'insulin' => $insulin,
                'food' => $food,
            ],
        ], $failed > 0 ? 207 : 200);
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
