<?php

namespace App\Support;

/**
 * Roles of the company staff and what each role is allowed to do.
 *
 * The Super Admin is not here, he works on the platform pages, not on the company pages.
 * To change what a role can do, change the lists below. Nothing else needs to change.
 */
class Permissions
{
    /**
     * Every permission with a short description.
     */
    public static function all(): array
    {
        return [
            'front-desk.view' => 'Front desk page (arrivals, departures, in-house)',
            'reservations.view' => 'See reservations and their details',
            'reservations.manage' => 'Create, edit, check in, check out and cancel reservations',
            'guests.view' => 'See guest profiles',
            'guests.manage' => 'Add and edit guests',
            'availability.view' => 'Availability search and booking calendar',
            'payments.view' => 'See payments, invoices and receipts',
            'payments.record' => 'Record payments',
            'payments.refund' => 'Give refunds and void payments',
            'rates.manage' => 'Rate plans, seasons, restrictions and taxes',
            'properties.manage' => 'Properties, room types, rooms and blocks',
            'staff.manage' => 'Add and manage staff accounts',
        ];
    }

    /**
     * Company roles: name => label.
     */
    public static function companyRoles(): array
    {
        return [
            'company_admin' => 'Company Admin',
            'manager' => 'Manager',
            'receptionist' => 'Receptionist',
            'finance' => 'Finance',
        ];
    }

    /**
     * Roles that the Company Admin can give to the staff accounts he creates.
     */
    public static function assignableRoles(): array
    {
        return ['manager', 'receptionist', 'finance'];
    }

    /**
     * What a role is for, in one sentence.
     */
    public static function description(string $role): string
    {
        return [
            'company_admin' => 'Full access, including staff accounts. Created by the platform administrator.',
            'manager' => 'Everything except staff accounts: properties, rates and taxes, bookings, guests and payments.',
            'receptionist' => 'Front desk, bookings, guests, availability, calendar and taking payments. No refunds, rates or setup.',
            'finance' => 'Payments, refunds, invoices and receipts. Can look at bookings and guests but cannot change them.',
        ][$role] ?? '';
    }

    /**
     * The permissions of a role.
     */
    public static function forRole(?string $role): array
    {
        $all = array_keys(self::all());

        return match ($role) {
            'company_admin' => $all,
            'manager' => array_values(array_diff($all, ['staff.manage'])),
            'receptionist' => [
                'front-desk.view',
                'reservations.view',
                'reservations.manage',
                'guests.view',
                'guests.manage',
                'availability.view',
                'payments.view',
                'payments.record',
            ],
            'finance' => [
                'reservations.view',
                'guests.view',
                'payments.view',
                'payments.record',
                'payments.refund',
            ],
            default => [],
        };
    }
}
