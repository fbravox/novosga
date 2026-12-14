<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214010000 extends AbstractMigration
{
    private const TABLES = [
        'atendimento_processo' => 'atendimentos',
        'historico_atendimento_processo' => 'historico_atendimentos',
    ];

    public function getDescription(): string
    {
        return 'Preserva os vínculos de processos dos atendimentos ativos e do histórico';
    }

    public function isTransactional(): bool
    {
        return !($this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform);
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        foreach (self::TABLES as $table => $parent) {
            // Evita reaplicar DDL ou alterar as tabelas já portadas no Fork 22.
            if ($schema->hasTable($table)) {
                $existing = $schema->getTable($table);
                $unique = array_filter($existing->getIndexes(), static fn ($index) => $index->isUnique()
                    && $index->getColumns() === ['atendimento_id', 'numero_processo']);
                $foreign = array_filter(
                    $existing->getForeignKeys(),
                    static fn ($key) => $key->getLocalColumns() === ['atendimento_id']
                        && $key->getForeignTableName() === $parent
                        && $key->getForeignColumns() === ['id']
                        && strtoupper((string) $key->onDelete()) === 'CASCADE',
                );
                $this->abortIf(!$unique || !$foreign, "Revise a integridade da tabela existente {$table}.");
            }
        }

        foreach (self::TABLES as $table => $parent) {
            if (!$schema->hasTable($table)) {
                $newTable = new Table($table);
                $newTable->addColumn('id', 'integer', ['autoincrement' => true]);
                $newTable->addColumn('atendimento_id', 'integer');
                $newTable->addColumn('numero_processo', 'string', ['length' => 100]);
                $newTable->setPrimaryKey(['id']);
                $newTable->addUniqueIndex(
                    ['atendimento_id', 'numero_processo'],
                    $table === 'atendimento_processo' ? 'UNIQ_ATENDIMENTO_PROCESSO' : 'UNIQ_HIST_ATENDIMENTO_PROCESSO',
                );
                $newTable->addForeignKeyConstraint($parent, ['atendimento_id'], ['id'], ['onDelete' => 'CASCADE']);
                foreach ($platform->getCreateTableSQL($newTable) as $sql) {
                    $this->addSql($sql);
                }
            }

            if ($schema->getTable($parent)->hasColumn('numero_processo')) {
                // Não apaga a coluna legada. Insere somente vínculos ausentes.
                $this->addSql("
                    INSERT INTO {$table} (atendimento_id, numero_processo)
                    SELECT a.id, TRIM(a.numero_processo)
                    FROM {$parent} a
                    WHERE a.numero_processo IS NOT NULL
                        AND TRIM(a.numero_processo) <> ''
                        AND NOT EXISTS (
                            SELECT 1 FROM {$table} p
                            WHERE p.atendimento_id = a.id
                                AND p.numero_processo = TRIM(a.numero_processo)
                        )
                ");
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('O rollback deve preservar os vínculos de processos existentes.');
    }
}
