<?php

namespace App\Policies;

use App\Models\TaxRule;
use App\Models\User;

class TaxRulePolicy
{
    /**
     * Company Admin can list and add the tax rules of their own company.
     */
    public function viewAny(User $user): bool
    {
        return $user->isCompanyAdmin() && $user->company_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->isCompanyAdmin() && $user->company_id !== null;
    }

    /**
     * Company Admin can change only tax rules of their own company.
     */
    public function update(User $user, TaxRule $taxRule): bool
    {
        return $user->isCompanyAdmin()
            && $user->company_id !== null
            && (int) $user->company_id === (int) $taxRule->company_id;
    }
}
