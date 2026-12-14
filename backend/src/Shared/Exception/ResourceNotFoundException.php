<?php

namespace App\Shared\Exception;

final class ResourceNotFoundException extends BusinessRuleException
{
    public function __construct(string $resource)
    {
        parent::__construct('error.not_found', ['%resource%' => $resource], 404);
    }
}
