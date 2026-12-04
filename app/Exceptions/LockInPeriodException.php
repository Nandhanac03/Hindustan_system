<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class LockInPeriodException extends RuntimeException
{
    public string $lockType;
    public string $lockFromDate;
    public ?string $transactionDate;

    public function __construct(
        string $message,
        string $lockType = 'financial',
        string $lockFromDate = '',
        ?string $transactionDate = null
    ) {
        parent::__construct($message, 423);
        $this->lockType = $lockType;
        $this->lockFromDate = $lockFromDate;
        $this->transactionDate = $transactionDate;
    }
}
