<?php

declare(strict_types=1);

namespace App\Security;

final class RoleNames
{
    public const USER = 'user';

    public const SUPERVISOR = 'supervisor';

    public const ADMIN = 'admin';

    private function __construct()
    {
    }
}