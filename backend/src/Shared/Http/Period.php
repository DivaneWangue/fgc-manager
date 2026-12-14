<?php

namespace App\Shared\Http;

use App\Shared\Exception\BusinessRuleException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Période optionnelle lue dans la requête : ?from=2026-01-01&to=2026-06-30.
 */
final readonly class Period
{
    public function __construct(
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $to = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $from = self::parse($request->query->get('from'));
        $to = self::parse($request->query->get('to'));

        if ($from && $to && $from > $to) {
            throw new BusinessRuleException('error.invalid_period');
        }

        return new self($from, $to);
    }

    private static function parse(mixed $value): ?\DateTimeImmutable
    {
        if (!\is_string($value) || '' === $value) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (false === $date) {
            throw new BusinessRuleException('error.invalid_date', ['%value%' => $value]);
        }

        return $date;
    }
}
