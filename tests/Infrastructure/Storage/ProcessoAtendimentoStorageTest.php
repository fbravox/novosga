<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Storage;

use App\Infrastructure\Storage\ProcessoAtendimentoStorage;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use DoctrineMigrations\Version20261214010000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ProcessoAtendimentoStorageTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        if (getenv('NOVOSGA_PROCESSOS_TEST_MYSQL') !== 'isolado') {
            self::markTestSkipped('Requer um MySQL descartável com o schema de teste vazio.');
        }

        $this->connection = DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'host' => '127.0.0.1',
            'user' => 'root',
            'password' => (string) getenv('MYSQL_ROOT_PASSWORD'),
            'dbname' => 'teste_processo_130',
            'charset' => 'utf8mb4',
        ]);
        self::assertSame([], $this->connection->createSchemaManager()->listTableNames());
        $this->connection->executeStatement(
            'CREATE TABLE atendimentos (id INT NOT NULL PRIMARY KEY, unidade_id INT NOT NULL,'
            . ' dt_cheg DATETIME NOT NULL, numero_processo VARCHAR(100) DEFAULT NULL)',
        );
        $this->connection->executeStatement(
            'CREATE TABLE historico_atendimentos (id INT NOT NULL PRIMARY KEY,'
            . ' numero_processo VARCHAR(100) DEFAULT NULL)',
        );
    }

    public function testVinculosLegadosECopiaTransacionalSemDuplicar(): void
    {
        $this->connection->executeStatement(
            "INSERT INTO atendimentos VALUES (1, 7, '2026-01-01 12:00:00', NULL),"
            . " (2, 7, '2026-03-01 00:00:00', NULL), (3, 8, '2026-01-01 12:00:00', NULL)",
        );
        $this->connection->executeStatement("INSERT INTO historico_atendimentos VALUES (10, '1234')");
        $this->migrate();
        $this->migrate();
        $store = new ProcessoAtendimentoStorage($this->connection);
        self::assertSame(['1234'], $store->listar(10, true));

        $store->substituir(1, []);
        self::assertSame([], $store->listar(1));
        $store->substituir(1, ['001-2']);
        self::assertSame(['0012'], $store->listar(1));
        $store->substituir(1, ['001-2', '3333', '0012']);
        $store->substituir(2, ['5555']);
        $store->substituir(3, ['6666']);
        self::assertSame(['0012', '3333'], $store->listar(1));

        $this->connection->transactional(function () use ($store): void {
            $this->connection->insert('historico_atendimentos', ['id' => 1]);
            $store->arquivar('2026-02-01 00:00:00', 7);
            $store->arquivar('2026-02-01 00:00:00', 7);
            $this->connection->delete('atendimentos', ['id' => 1]);
        });
        self::assertSame(['0012', '3333'], $store->listar(1, true));
        self::assertSame([], $store->listar(1));
        self::assertSame(['5555'], $store->listar(2));
        self::assertSame(['6666'], $store->listar(3));
        self::assertSame([], $store->listar(2, true));
        self::assertSame([], $store->listar(3, true));
    }

    private function migrate(): void
    {
        require_once dirname(__DIR__, 3) . '/migrations/Version20261214010000.php';

        $migration = new Version20261214010000($this->connection, new NullLogger());
        $migration->up($this->connection->createSchemaManager()->introspectSchema());
        foreach ($migration->getSql() as $query) {
            $this->connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }
}
