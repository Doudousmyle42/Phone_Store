<?php
declare(strict_types=1);

namespace App\Core;

/** Interrompt la requête avec un code HTTP (404, 403, 419…). */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : 'HTTP ' . $status, $status);
    }
}
