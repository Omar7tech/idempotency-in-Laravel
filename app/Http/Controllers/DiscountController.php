<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class DiscountController extends Controller
{
    public function apply(Request $request,Order $order)
    {
        $discount = 10 ;
        $order->increment('discount_amount', $discount);    

        return [
            'message' => 'Discount applied successfully',
            'order_id' => $order->id,
            'total_amount' => $order->total_amount,
            'discount_amount' => $order->discount_amount,
            'total' => ($order->total_amount - $order->discount_amount),
        ];
    }
}
