<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adiciona o armazenamento da pré-triagem genérica sem alterar o legado existente';
    }

    public function isTransactional(): bool
    {
        return !($this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform);
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('pre_triagens')) {
            $existing = $schema->getTable('pre_triagens');
            $this->abortIf(
                !$existing->hasColumn('id') || !$existing->hasColumn('unidade_id')
                    || !$existing->hasColumn('usuario_id') || !$existing->hasColumn('data_inicio')
                    || !$existing->hasColumn('data_fim') || !$existing->hasColumn('duracao')
                    || !$existing->hasColumn('resultado'),
                'A tabela pre_triagens existente precisa de revisão de compatibilidade.',
            );
            return;
        }

        $table = new Table('pre_triagens');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->addColumn('unidade_id', 'integer');
        $table->addColumn('usuario_id', 'integer');
        $table->addColumn('data_inicio', 'datetime');
        $table->addColumn('data_fim', 'datetime', ['notnull' => false]);
        $table->addColumn('duracao', 'integer', ['notnull' => false]);
        $table->addColumn('resultado', 'string', ['notnull' => false, 'length' => 20]);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['usuario_id', 'unidade_id', 'data_fim'], 'idx_pre_triagem_ativa');
        $table->addForeignKeyConstraint('unidades', ['unidade_id'], ['id']);
        $table->addForeignKeyConstraint('usuarios', ['usuario_id'], ['id']);

        foreach ($this->connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('O rollback deve preservar os registros de pré-triagem.');
    }
}
