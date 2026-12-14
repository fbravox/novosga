<?php

declare(strict_types=1);

namespace App\Util;

final class DocumentoNormalizer
{
    public static function normalize(?string $value): string
    {
        $normalized = preg_replace('/[^A-Z0-9]+/i', '', (string) $value) ?? '';

        return strtoupper($normalized);
    }

    public static function isValid(?string $value): bool
    {
        $documento = self::normalize($value);

        if (preg_match('/^\d{11}$/', $documento)) {
            return self::isValidCpf($documento);
        }

        if (preg_match('/^\d{14}$/', $documento)) {
            return self::isValidNumericCnpj($documento);
        }

        if (
            preg_match('/^[A-Z0-9]{12}\d{2}$/', $documento)
            && preg_match('/[A-Z]/', substr($documento, 0, 12))
        ) {
            return self::isValidAlphanumericCnpj($documento);
        }

        return true;
    }

    public static function isValidCpf(?string $value): bool
    {
        $cpf = self::normalize($value);
        if (!preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($digit = 9; $digit <= 10; $digit++) {
            $sum = 0;
            for ($index = 0; $index < $digit; $index++) {
                $sum += (int) $cpf[$index] * (($digit + 1) - $index);
            }

            $expected = ((10 * $sum) % 11) % 10;
            if ($expected !== (int) $cpf[$digit]) {
                return false;
            }
        }

        return true;
    }

    public static function isValidNumericCnpj(?string $value): bool
    {
        $cnpj = self::normalize($value);
        if (!preg_match('/^\d{14}$/', $cnpj) || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $firstDigit = self::calculateDigit(
            substr($cnpj, 0, 12),
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );
        $secondDigit = self::calculateDigit(
            substr($cnpj, 0, 12) . $firstDigit,
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );

        return substr($cnpj, -2) === $firstDigit . $secondDigit;
    }

    public static function isValidAlphanumericCnpj(?string $value): bool
    {
        $cnpj = self::normalize($value);
        if (
            !preg_match('/^[A-Z0-9]{12}\d{2}$/', $cnpj)
            || !preg_match('/[A-Z]/', substr($cnpj, 0, 12))
        ) {
            return false;
        }

        $firstDigit = self::calculateDigit(
            substr($cnpj, 0, 12),
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );
        $secondDigit = self::calculateDigit(
            substr($cnpj, 0, 12) . $firstDigit,
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );

        return substr($cnpj, -2) === $firstDigit . $secondDigit;
    }

    /** @param int[] $weights */
    private static function calculateDigit(string $base, array $weights): string
    {
        $sum = 0;
        foreach (str_split($base) as $index => $character) {
            $sum += (ord($character) - 48) * $weights[$index];
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
