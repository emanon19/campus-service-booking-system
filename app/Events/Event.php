<?php

declare(strict_types=1);

namespace App\Events;

interface Event
{
    /**
     * Return the event payload.
     *
     * @return array<string, mixed>
     */
    public function payload(): array;
}