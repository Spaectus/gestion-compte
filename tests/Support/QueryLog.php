<?php

namespace App\Tests\Support;

use Psr\Log\AbstractLogger;

/**
 * Records the SQL the application sends to the database, so a test can count
 * the queries a piece of code costs (config/services_test.yaml plugs it into
 * the DBAL logging middleware).
 */
class QueryLog extends AbstractLogger
{
    /** @var string[] */
    public array $queries = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        if (str_starts_with((string) $message, 'Executing')) {
            $this->queries[] = (string) ($context['sql'] ?? $message);
        }
    }

    public function reset(): void
    {
        $this->queries = [];
    }
}
