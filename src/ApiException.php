<?php
namespace Petlium;

final class ApiException extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly ?string $retryAfter)
    {
        parent::__construct("Petlium HTTP $status", $status);
    }
}
