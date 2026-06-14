<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ImportBatch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class ImportBatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportBatch::class);
    }

    public function save(ImportBatch $batch, bool $flush = true): void
    {
        $this->getEntityManager()->persist($batch);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
