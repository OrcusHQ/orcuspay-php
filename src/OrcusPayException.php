<?php

namespace OrcusPay;

use RuntimeException;

final class OrcusPayException extends RuntimeException
{
    private array $response;

    public function __construct(string $message, int $code = 0, array $response = [])
    {
        parent::__construct($message, $code);
        $this->response = $response;
    }

    public function response(): array
    {
        return $this->response;
    }
}
