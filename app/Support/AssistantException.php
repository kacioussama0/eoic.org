<?php

namespace App\Support;

/** The message is a key of lang/{locale}/ai.php "errors"; the detail is for the log. */
class AssistantException extends \RuntimeException
{
    public function __construct(string $reason, public readonly string $detail = '')
    {
        parent::__construct($reason);
    }

    public function context(): array
    {
        return ['detail' => $this->detail];
    }
}
