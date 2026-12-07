<?php

declare(strict_types=1);

namespace Domain\Team\Enums;

/** What a barber sees of their own commission (owner, 30/11). */
enum CommissionView: string
{
    case None = 'none';
    /** Only what they get (the final value of each appointment and the total). */
    case Final = 'final';
    /** Everything: base, percent and each discount (material, costs). */
    case Full = 'full';
}
