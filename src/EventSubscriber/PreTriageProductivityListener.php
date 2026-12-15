<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Repository\PreTriagemRepository;
use Doctrine\DBAL\Types\Types;
use Novosga\ReportsBundle\Event\ProductivityReport;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ProductivityReport::class)]
final class PreTriageProductivityListener
{
    public function __construct(private readonly PreTriagemRepository $repository)
    {
    }

    public function __invoke(ProductivityReport $report): void
    {
        $qb = $this->repository->createQueryBuilder('p')
            ->select('u.login, u.nome, u.sobrenome, COUNT(p.id) AS total')
            ->innerJoin('p.usuario', 'u')
            ->where('p.unidade = :unit')
            ->andWhere('p.dataInicio >= :start AND p.dataInicio < :end')
            ->andWhere('p.dataFim IS NOT NULL')
            ->setParameter('unit', $report->unit)
            ->setParameter('start', $report->start, Types::DATETIME_IMMUTABLE)
            ->setParameter('end', $report->end, Types::DATETIME_IMMUTABLE)
            ->groupBy('u.id, u.login, u.nome, u.sobrenome')
            ->orderBy('u.nome', 'ASC')->addOrderBy('u.sobrenome', 'ASC')->addOrderBy('u.id', 'ASC');

        if ($report->user !== null) {
            $qb->andWhere('p.usuario = :user')->setParameter('user', $report->user);
        }
        $report->pretriageRows = $qb->getQuery()->getArrayResult();
    }
}
