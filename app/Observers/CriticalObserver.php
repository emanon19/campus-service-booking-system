<?php

declare(strict_types=1);

namespace App\Observers;

/**
 * Marks observers whose failures must propagate to the caller.
 *
 * Critical observers are executed inside the business transaction.
 */
interface CriticalObserver extends Observer
{
}