<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class InsufficientStockException extends HttpException
{
    public function __construct(string $message = 'Insufficient stock available.')
    {
        parent::__construct(409, $message);
    }
}
