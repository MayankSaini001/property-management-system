<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Printable invoice of a reservation: charges night by night, payments, refunds and the balance.
     */
    public function show(Reservation $reservation): View
    {
        Gate::authorize('view', $reservation);

        $reservation->load([
            'company',
            'guest',
            'property',
            'ratePlan',
            'items.unit.roomType',
            'items.nights',
            'payments',
        ]);

        return view('company.reservations.invoice', compact('reservation'));
    }
}
