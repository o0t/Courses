<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The member's purchases and a printable invoice for each.
 */
class InvoiceController extends Controller
{
    public function index(): View
    {
        $orders = Order::with('course')->where('user_id', Auth::id())->latest()->get();

        return view('account.invoices', compact('orders'));
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === Auth::id() || Auth::user()->hasRole('admin'), 403);

        $order->load('course.User', 'user', 'coupon');

        return view('checkout.invoice', compact('order'));
    }
}
