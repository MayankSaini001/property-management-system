<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Company Admin can list the payments of their own company.
     */
    public function viewAny(User $user): bool
    {
        return $user->isCompanyAdmin() && $user->company_id !== null;
    }

    /**
     * Company Admin can open the receipt of a payment of their own company.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $this->sameCompany($user, $payment);
    }

    /**
     * Company Admin can void only payments and refunds of their own company.
     * They are never deleted, a wrong one is voided with a reason.
     */
    public function void(User $user, Payment $payment): bool
    {
        return $this->sameCompany($user, $payment);
    }

    private function sameCompany(User $user, Payment $payment): bool
    {
        return $user->isCompanyAdmin()
            && $user->company_id !== null
            && (int) $user->company_id === (int) $payment->company_id;
    }
}
