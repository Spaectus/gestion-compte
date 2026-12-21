<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * The date is the first day (the Monday of a week A) or the last day (the
 * Sunday of a week D) of a cycle.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class CycleBoundary extends Constraint
{
    public const START = 'start';
    public const END = 'end';

    /** @var string START (first day of a cycle) or END (its last day) */
    public string $boundary;

    public string $startMessage;

    public string $endMessage;

    /**
     * @param null|string $boundary START (first day of a cycle) or END (its last day)
     */
    public function __construct(
        ?string $boundary = null,
        ?string $startMessage = null,
        ?string $endMessage = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);

        $this->boundary = $boundary ?? self::START;
        $this->startMessage = $startMessage ?? 'La date doit être le premier jour d\'un cycle : le lundi d\'une semaine A.';
        $this->endMessage = $endMessage ?? 'La date doit être le dernier jour d\'un cycle : le dimanche d\'une semaine D.';
    }
}
