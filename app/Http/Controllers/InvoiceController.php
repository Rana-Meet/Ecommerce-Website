<?php

namespace App\Http\Controllers;

use App\Models\Order;
use PDF;

class InvoiceController extends Controller
{
    /** Customers download their own invoice; the policy blocks everyone else. */
    public function download(Order $order)
    {
        $this->authorize('view', $order);

        $order->load('items');

        $pdf = PDF::loadView('invoice', compact('order'));

        return $pdf->download('invoice_'.$order->order_number.'.pdf');
    }
}
