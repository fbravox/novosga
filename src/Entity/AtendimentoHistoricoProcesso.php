<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'historico_atendimento_processo')]
#[ORM\UniqueConstraint(name: 'UNIQ_HIST_ATENDIMENTO_PROCESSO', columns: ['atendimento_id', 'numero_processo'])]
class AtendimentoHistoricoProcesso
{
    #[ORM\Id]
    #[ORM\Column]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: AtendimentoHistorico::class)]
    #[ORM\JoinColumn(name: 'atendimento_id', nullable: false, onDelete: 'CASCADE')]
    private AtendimentoHistorico $atendimento;

    #[ORM\Column(name: 'numero_processo', length: 100)]
    private string $numeroProcesso;

    public function __construct(AtendimentoHistorico $atendimento, string $numeroProcesso)
    {
        $this->atendimento = $atendimento;
        $this->numeroProcesso = $numeroProcesso;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAtendimento(): AtendimentoHistorico
    {
        return $this->atendimento;
    }

    public function getNumeroProcesso(): string
    {
        return $this->numeroProcesso;
    }
}
