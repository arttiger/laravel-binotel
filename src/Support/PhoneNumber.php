<?php

declare(strict_types=1);

namespace Binotel\Laravel\Support;

/**
 * Лайтова нормалізація номерів до E.164. Покриває український кейс.
 *
 * Без зовнішніх залежностей. Якщо потрібна повна локальна підтримка та
 * валідація — використайте окремо propaganistas/laravel-phone у вашому
 * проєкті, передавши `PhoneNumber::normalize($n)` далі у його cast.
 */
final class PhoneNumber
{
    private const string DEFAULT_COUNTRY_CODE = '380';
    private const int DEFAULT_NSN_LENGTH = 9;

    /**
     * Нормалізує номер у E.164 (`+380XXXXXXXXX`).
     * Повертає null якщо номер порожній або не вдалось розпізнати.
     */
    public static function normalize(?string $number, string $defaultCountryCode = self::DEFAULT_COUNTRY_CODE): ?string
    {
        if ($number === null) {
            return null;
        }

        $clean = preg_replace('/[^\d+]/', '', $number);

        if ($clean === null || $clean === '' || $clean === '+') {
            return null;
        }

        // Уже в E.164.
        if (str_starts_with($clean, '+')) {
            return $clean;
        }

        // 00XXXXXXXX → +XXXXXXXX
        if (str_starts_with($clean, '00')) {
            return '+' . substr($clean, 2);
        }

        $country = $defaultCountryCode;
        $nsnLen = self::DEFAULT_NSN_LENGTH;

        // 0XXXXXXXXX (10 digits) → +380XXXXXXXXX (для UA з default кодом 380)
        if (str_starts_with($clean, '0') && strlen($clean) === $nsnLen + 1) {
            return '+' . $country . substr($clean, 1);
        }

        // 380XXXXXXXXX (12 digits) → +380XXXXXXXXX
        if (str_starts_with($clean, $country) && strlen($clean) === strlen($country) + $nsnLen) {
            return '+' . $clean;
        }

        // XXXXXXXXX (тільки nsn) → +380XXXXXXXXX
        if (strlen($clean) === $nsnLen) {
            return '+' . $country . $clean;
        }

        // Невідомий формат — повертаємо як є з '+'.
        return '+' . $clean;
    }

    /**
     * Чи є рядок схожим на валідний номер (мінімум 9 цифр після нормалізації).
     */
    public static function isValid(?string $number): bool
    {
        $normalized = self::normalize($number);
        if ($normalized === null) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $normalized);
        return $digits !== null && strlen($digits) >= 9;
    }

    /**
     * Чи два номери (можливо в різних форматах) представляють той самий контакт.
     */
    public static function equals(?string $a, ?string $b): bool
    {
        $na = self::normalize($a);
        $nb = self::normalize($b);

        return $na !== null && $na === $nb;
    }
}
