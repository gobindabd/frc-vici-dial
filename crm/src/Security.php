<?php
declare(strict_types=1);

namespace FRC\CRM;

final class Security
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(?string $token): void
    {
        if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('The request expired. Please reload and try again.');
        }
    }

    public static function phone(string $number, bool $canView, int $visible = 4): string
    {
        if ($canView || $number === '') {
            return $number;
        }
        $visible = max(0, min(8, $visible));
        return str_repeat('•', max(0, strlen($number) - $visible)) . substr($number, -$visible);
    }

    public static function dateRange(array $input): array
    {
        $today = new \DateTimeImmutable('today');
        $start = self::date($input['start'] ?? null) ?? $today;
        $end = self::date($input['end'] ?? null) ?? $today;
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diff($end)->days > 92) {
            $start = $end->modify('-92 days');
        }
        return [$start->format('Y-m-d 00:00:00'), $end->modify('+1 day')->format('Y-m-d 00:00:00')];
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date ?: null;
    }
}
