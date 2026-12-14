<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\PreTriagem;
use App\Entity\Unidade;
use App\Entity\Usuario;
use App\Kernel;
use App\Repository\PreTriagemRepository;
use App\Service\PreTriagemService;
use DateTimeImmutable;
use DoctrineMigrations\Version20261214020000;
use DomainException;
use Novosga\Entity\EntityMetadataInterface;
use Novosga\Service\UnidadeServiceInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Dotenv\Dotenv;

final class PreTriagemServiceTest extends TestCase
{
    public function testFluxoGenericoENaoSobrescreveLegado(): void
    {
        if (getenv('NOVOSGA_PRETRIAGEM_TEST_MYSQL') !== 'isolado') {
            self::markTestSkipped('Requer uma instalação descartável do Fork 23.');
        }
        (new Dotenv())->bootEnv(dirname(__DIR__, 2) . '/.env');
        $kernel = new Kernel('prod', false);
        $kernel->boot();

        try {
            $em = $kernel->getContainer()->get('doctrine')->getManager();
            self::assertSame('teste_pretriagem_130', $em->getConnection()->fetchOne('SELECT DATABASE()'));
            $unidade = $em->getRepository(Unidade::class)->findOneBy([]);
            $usuario = $em->getRepository(Usuario::class)->findOneBy([]);
            self::assertInstanceOf(Unidade::class, $unidade);
            self::assertInstanceOf(Usuario::class, $usuario);
            $repo = $em->getRepository(PreTriagem::class);
            self::assertInstanceOf(PreTriagemRepository::class, $repo);
            self::assertSame(0, $repo->count([]));

            $meta = $this->createMock(EntityMetadataInterface::class);
            $meta->method('getValue')->willReturn('true');
            $units = $this->createMock(UnidadeServiceInterface::class);
            $units->method('meta')->willReturn($meta);
            $clock = new MockClock(new DateTimeImmutable('2026-12-13T14:00:00Z'));
            $service = new PreTriagemService($em, $repo, $units, $clock);

            self::assertTrue($service->habilitada($unidade));
            self::assertNull($service->atual($usuario, $unidade));
            $p = $service->iniciar($usuario, $unidade);
            self::assertSame($p->getId(), $service->iniciar($usuario, $unidade)->getId());
            self::assertSame(0, $service->totalHoje($usuario, $unidade));

            try {
                $service->finalizar($usuario, $unidade, 'siape');
                self::fail('O fluxo institucional não pode ser acionado pelo serviço público.');
            } catch (DomainException) {
                self::assertNotNull($service->atual($usuario, $unidade));
            }

            $clock->sleep(15);
            $fim = $service->finalizar($usuario, $unidade, PreTriagem::RESULTADO_ENCAMINHADA);
            self::assertSame(15, $fim->getDuracao());
            self::assertNull($service->atual($usuario, $unidade));
            $service->iniciar($usuario, $unidade);
            self::assertSame(
                PreTriagem::RESULTADO_ENCERRADA,
                $service->finalizar($usuario, $unidade, PreTriagem::RESULTADO_ENCERRADA)->getResultado(),
            );
            self::assertSame(2, $service->totalHoje($usuario, $unidade));

            $cfgOff = $this->createMock(UnidadeServiceInterface::class);
            $cfgOff->method('meta')->willReturn(null);
            $disabled = new PreTriagemService($em, $repo, $cfgOff, $clock);
            self::assertFalse($disabled->habilitada($unidade));
            try {
                $disabled->iniciar($usuario, $unidade);
                self::fail('O padrão desabilitado deve impedir o início.');
            } catch (DomainException) {
                self::assertSame(2, $repo->count([]));
            }

            require_once dirname(__DIR__, 2) . '/migrations/Version20261214020000.php';
            $conn = $em->getConnection();
            $mig = new Version20261214020000($conn, new NullLogger());
            $mig->up($conn->createSchemaManager()->introspectSchema());
            self::assertSame([], $mig->getSql());
            self::assertSame(2, $repo->count([]));
        } finally {
            $kernel->shutdown();
        }
    }
}
