<?php
namespace App\Support;

final class AiError extends \RuntimeException
{
    public function __construct(string $message, public int $status) { parent::__construct($message); }
}
