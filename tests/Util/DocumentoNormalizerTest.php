<?php

declare(strict_types=1);

namespace App\Tests\Util;

use App\Entity\Cliente;
use App\Util\DocumentoNormalizer;
use PHPUnit\Framework\TestCase;

final class DocumentoNormalizerTest extends TestCase
{
    public function testNormalizaAoGravarEConservaValorNulo(): void
    {
        $cliente = new Cliente();
        self::assertSame('12ABC34501DE35', $cliente->setDocumento('12.abc.345/01de-35')->getDocumento());
        self::assertNull($cliente->setDocumento(null)->getDocumento());
        self::assertSame('', DocumentoNormalizer::normalize(' .-/ '));
    }

    public function testDigitosVerificadores(): void
    {
        self::assertTrue(DocumentoNormalizer::isValid('529.982.247-25'));
        self::assertFalse(DocumentoNormalizer::isValid('529.982.247-24'));
        self::assertTrue(DocumentoNormalizer::isValid('11.222.333/0001-81'));
        self::assertFalse(DocumentoNormalizer::isValid('11.222.333/0001-82'));
        self::assertTrue(DocumentoNormalizer::isValid('12.abc.345/01de-35'));
        self::assertFalse(DocumentoNormalizer::isValid('12.abc.345/01de-36'));
        self::assertFalse(DocumentoNormalizer::isValid('00000000000'));
        self::assertTrue(DocumentoNormalizer::isValid('RS 123456'));
    }
}
