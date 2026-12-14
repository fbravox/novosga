<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use RuntimeException;

/** Armazenamento de vínculos de processos, sem dependência dos bundles. */
final class ProcessoAtendimentoStorage
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return list<string> */
    public function listar(int $atendimentoId, bool $historico = false): array
    {
        $table = $historico ? 'historico_atendimento_processo' : 'atendimento_processo';

        return $this->connection->fetchFirstColumn(
            "SELECT numero_processo FROM {$table} WHERE atendimento_id = ? ORDER BY id",
            [$atendimentoId],
        );
    }

    /** @param list<string> $numeros */
    public function substituir(int $atendimentoId, array $numeros): void
    {
        $normalizados = [];
        foreach ($numeros as $numero) {
            // Os novos vínculos seguem a mesma normalização numérica do Fork 22.
            $normalizado = preg_replace('/\D+/', '', $numero) ?? '';
            if ($normalizado === '' || strlen($normalizado) > 100) {
                throw new InvalidArgumentException('Número de processo inválido.');
            }
            $normalizados[] = $normalizado;
        }

        $this->connection->transactional(function (Connection $connection) use ($atendimentoId, $normalizados): void {
            $id = $connection->fetchOne('SELECT id FROM atendimentos WHERE id = ? FOR UPDATE', [$atendimentoId]);
            if ($id === false) {
                throw new RuntimeException('Atendimento ativo não encontrado.');
            }

            $connection->delete('atendimento_processo', ['atendimento_id' => $atendimentoId]);
            foreach (array_unique($normalizados) as $numero) {
                $connection->insert('atendimento_processo', [
                    'atendimento_id' => $atendimentoId,
                    'numero_processo' => $numero,
                ]);
            }
        });
    }

    /** Copia vínculos dentro da transação que arquiva e exclui o atendimento ativo. */
    public function arquivar(string $data, int $unidadeId): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO historico_atendimento_processo (atendimento_id, numero_processo)
                SELECT p.atendimento_id, p.numero_processo
                FROM atendimento_processo p
                JOIN atendimentos a ON a.id = p.atendimento_id
                WHERE a.dt_cheg <= :data AND (a.unidade_id = :unidade OR :unidade = 0)
                    AND NOT EXISTS (
                        SELECT 1 FROM historico_atendimento_processo h
                        WHERE h.atendimento_id = p.atendimento_id AND h.numero_processo = p.numero_processo
                    )
                SQL,
            ['data' => $data, 'unidade' => $unidadeId],
        );
    }
}
