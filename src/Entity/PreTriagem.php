<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PreTriagemRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use JsonSerializable;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;

#[ORM\Entity(repositoryClass: PreTriagemRepository::class)]
#[ORM\Table(name: 'pre_triagens')]
#[ORM\Index(columns: ['usuario_id', 'unidade_id', 'data_fim'], name: 'idx_pre_triagem_ativa')]
class PreTriagem implements JsonSerializable
{
    public const RESULTADO_ENCERRADA = 'encerrada';
    public const RESULTADO_ENCAMINHADA = 'encaminhada';


    #[ORM\Id]
    #[ORM\Column]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Unidade::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?UnidadeInterface $unidade = null;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?UsuarioInterface $usuario = null;

    #[ORM\Column(name: 'data_inicio', type: Types::DATETIME_MUTABLE)]
    private ?DateTimeInterface $dataInicio = null;

    #[ORM\Column(name: 'data_fim', type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $dataFim = null;

    #[ORM\Column(nullable: true)]
    private ?int $duracao = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $resultado = null;

    public function getId(): ?int { return $this->id; }
    public function getUnidade(): ?UnidadeInterface { return $this->unidade; }
    public function setUnidade(UnidadeInterface $unidade): self { $this->unidade = $unidade; return $this; }
    public function getUsuario(): ?UsuarioInterface { return $this->usuario; }
    public function setUsuario(UsuarioInterface $usuario): self { $this->usuario = $usuario; return $this; }
    public function getDataInicio(): ?DateTimeInterface { return $this->dataInicio; }
    public function setDataInicio(DateTimeInterface $dataInicio): self { $this->dataInicio = DateTime::createFromInterface($dataInicio); return $this; }
    public function getDataFim(): ?DateTimeInterface { return $this->dataFim; }
    public function setDataFim(?DateTimeInterface $dataFim): self { $this->dataFim = $dataFim === null ? null : DateTime::createFromInterface($dataFim); return $this; }
    public function getDuracao(): ?int { return $this->duracao; }
    public function setDuracao(?int $duracao): self { $this->duracao = $duracao; return $this; }
    public function getResultado(): ?string { return $this->resultado; }
    public function setResultado(?string $resultado): self { $this->resultado = $resultado; return $this; }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'dataInicio' => $this->dataInicio?->format('Y-m-d\TH:i:sP'),
            'dataFim' => $this->dataFim?->format('Y-m-d\TH:i:sP'),
            'duracao' => $this->duracao,
            'resultado' => $this->resultado,
        ];
    }
}
