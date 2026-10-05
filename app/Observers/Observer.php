<?php

declare(strict_types=1);

namespace App\Observers;

use App\Events\Event;

interface Observer
{
    public function handle(Event $event): void;
}