<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PreTriagem;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;

/** @extends ServiceEntityRepository<PreTriagem> */
class PreTriagemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PreTriagem::class);
    }

    public function findAtiva(UsuarioInterface $usuario, UnidadeInterface $unidade): ?PreTriagem
    {
        return $this->findOneBy([
            'usuario' => $usuario,
            'unidade' => $unidade,
            'dataFim' => null,
        ]);
    }

    public function countFinalizadas(
        UsuarioInterface $usuario,
        UnidadeInterface $unidade,
        DateTimeInterface $inicio,
        DateTimeInterface $fim,
    ): int {

        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.usuario = :usuario')
            ->andWhere('p.unidade = :unidade')
            ->andWhere('p.dataFim >= :inicioHoje')
            ->andWhere('p.dataFim < :inicioAmanha')
            ->setParameter('usuario', $usuario)
            ->setParameter('unidade', $unidade)
            ->setParameter('inicioHoje', $inicio)
            ->setParameter('inicioAmanha', $fim)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
