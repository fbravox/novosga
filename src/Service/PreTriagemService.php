<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\PreTriagem;
use App\Repository\PreTriagemRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;
use Novosga\Service\UnidadeServiceInterface;
use Psr\Clock\ClockInterface;

final class PreTriagemService
{
    public const CONFIG_NAME = 'pretriagem.habilitada';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PreTriagemRepository $repository,
        private readonly UnidadeServiceInterface $unidadeService,
        private readonly ClockInterface $clock,
    ) {
    }

    public function habilitada(UnidadeInterface $unidade): bool
    {
        $value = $this->unidadeService->meta($unidade, self::CONFIG_NAME)?->getValue();

        return match (true) {
            is_bool($value) => $value,
            is_int($value) => $value === 1,
            is_string($value) => in_array(strtolower(trim($value, "\"' \t\n\r\0\x0B")), [
                '1', 'true', 'sim', 'yes', 'on',
            ], true),
            default => false,
        };
    }

    public function atual(UsuarioInterface $usuario, UnidadeInterface $unidade): ?PreTriagem
    {
        return $this->repository->findAtiva($usuario, $unidade);
    }

    public function totalHoje(UsuarioInterface $usuario, UnidadeInterface $unidade): int
    {
        $inicio = $this->clock->now()->setTime(0, 0);

        return $this->repository->countFinalizadas($usuario, $unidade, $inicio, $inicio->modify('+1 day'));
    }

    public function iniciar(UsuarioInterface $usuario, UnidadeInterface $unidade): PreTriagem
    {
        if (!$this->habilitada($unidade)) {
            throw new DomainException('A pré-triagem não está habilitada nesta unidade.');
        }

        return $this->em->getConnection()->transactional(function () use ($usuario, $unidade): PreTriagem {
            $this->em->lock($usuario, LockMode::PESSIMISTIC_WRITE);
            $ativa = $this->atual($usuario, $unidade);
            if ($ativa !== null) {
                return $ativa;
            }

            $nova = (new PreTriagem())
                ->setUsuario($usuario)
                ->setUnidade($unidade)
                ->setDataInicio($this->clock->now());
            $this->em->persist($nova);
            $this->em->flush();

            return $nova;
        });
    }

    public function finalizar(UsuarioInterface $usuario, UnidadeInterface $unidade, string $resultado): PreTriagem
    {
        if (!in_array($resultado, [PreTriagem::RESULTADO_ENCERRADA, PreTriagem::RESULTADO_ENCAMINHADA], true)) {
            throw new DomainException('Resultado de pré-triagem inválido.');
        }

        return $this->em->getConnection()->transactional(function () use ($usuario, $unidade, $resultado): PreTriagem {
            $this->em->lock($usuario, LockMode::PESSIMISTIC_WRITE);
            $ativa = $this->atual($usuario, $unidade);
            if ($ativa === null || $ativa->getDataInicio() === null) {
                throw new DomainException('Não existe pré-triagem em andamento.');
            }

            $fim = $this->clock->now();
            $ativa->setDataFim($fim)
                ->setDuracao(max(0, $fim->getTimestamp() - $ativa->getDataInicio()->getTimestamp()))
                ->setResultado($resultado);
            $this->em->flush();

            return $ativa;
        });
    }
}
