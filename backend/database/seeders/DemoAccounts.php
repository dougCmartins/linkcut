<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * The test accounts of the demo seed: the one list the seeders create and the sign-in page offers in development
 * (GET /api/dev/demo-accounts, never in production). Change an account here and both follow.
 */
final class DemoAccounts
{
    public const PASSWORD = 'linkcut123';

    /** A barber on their own (individual account): Rafael Barber, /rafael. */
    public const INDIVIDUAL = 'rafael@linkcut.app';

    /** Owner of the brand Corte Fino: main unit /corte-fino and the branch /corte-fino-paulista. */
    public const BRAND_OWNER = 'dona@cortefino.app';

    /** Barber of the branch /corte-fino-paulista (sees only their own appointments). */
    public const BRANCH_BARBER = 'barbeiro@cortefino.app';

    /** @return list<array{kind: string, email: string, password: string, slug: string}> */
    public static function forSignIn(): array
    {
        return [
            ['kind' => 'individual', 'email' => self::INDIVIDUAL, 'password' => self::PASSWORD, 'slug' => 'rafael'],
            ['kind' => 'brand_owner', 'email' => self::BRAND_OWNER, 'password' => self::PASSWORD, 'slug' => 'corte-fino'],
            ['kind' => 'branch_barber', 'email' => self::BRANCH_BARBER, 'password' => self::PASSWORD, 'slug' => 'corte-fino-paulista'],
        ];
    }
}
