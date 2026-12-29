<?php

namespace App\Contracts;

interface IRole
{
    public const SUPER_ADMIN = 'super_admin';
    public const CUSTOMER = 'customer';
    public const ORGANIZATION_ADMIN = 'organization_admin';

    /** Built-in roles that staff cannot assign, change or delete from the dashboard. */
    public const RESERVED = [self::SUPER_ADMIN, self::CUSTOMER, self::ORGANIZATION_ADMIN];
}
