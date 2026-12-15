<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Repository\PreTriagemRepository;
use Novosga\ReportsBundle\Event\PreTriageComparison;
use Novosga\ReportsBundle\Service\ComparisonCounts;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class PreTriageComparisonListener
{
    public function __construct(private readonly PreTriagemRepository $repository)
    {
    }

    public function __invoke(PreTriageComparison $event): void
    {
        $qb = $this->repository->createQueryBuilder('p')
            ->where('p.unidade = :unit')
            ->andWhere('p.dataFim IS NOT NULL')
            ->setParameter('unit', $event->unit);

        if ($event->user !== null) {
            $qb->andWhere('p.usuario = :user')->setParameter('user', $event->user);
        }
        $event->counts = ComparisonCounts::grouped($qb, 'p.dataInicio', $event->period);
    }
}
