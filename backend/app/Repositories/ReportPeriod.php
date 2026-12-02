<?php
/**
 * The date range of the admin reports, e.g. GET /api/admin/reports?from=2026-01-01&to=2026-12-31.
 * A small VALUE OBJECT: two checked dates that always go together.
 */

declare(strict_types=1);

final class ReportPeriod
{
    public function __construct(
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to
    ) {
    }

    /** The whole current year — used when no dates are given. */
    public static function currentYear(): self
    {
        $year = date('Y');
        return new self(new DateTimeImmutable("$year-01-01"), new DateTimeImmutable("$year-12-31"));
    }

    /** Reads ?from=...&to=...; a wrong date or a reversed range → HttpException 400. */
    public static function fromQuery(array $query): self
    {
        $default = self::currentYear();
        $input = new Validator($query);

        $from = ($query['from'] ?? '') === '' ? $default->from : $input->date('from', 'Choose the start date');
        $to = ($query['to'] ?? '') === '' ? $default->to : $input->date('to', 'Choose the end date');

        if ($from > $to) {
            throw HttpException::badRequest('The start date must be before the end date', 'from');
        }
        return new self($from, $to);
    }

    public function fromText(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function toText(): string
    {
        return $this->to->format('Y-m-d');
    }
}
