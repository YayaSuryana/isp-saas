<?php

namespace App\Modules\Customer\Services;

enum PortalLoginOutcome
{
    case LoggedIn;
    case Failed;

    /**
     * The password matched accounts in more than one tenant (same email or
     * customer ID at two ISPs), so the login cannot pick one.
     */
    case Ambiguous;
}
