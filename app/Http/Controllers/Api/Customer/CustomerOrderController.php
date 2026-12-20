<?php

namespace App\Http\Controllers\Api\Customer;


use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CustomerOrderService;
use Illuminate\Http\Request;


class CustomerOrderController extends Controller
{


    public function __construct(
        private CustomerOrderService $service
    ) {}



    public function store(Request $request)
    {
        $validated = $request->validate([

            'location_id' => [
                'required',
                'integer',
                'exists:locations,id',
            ],

            'table_id' => [
                'nullable',
                'integer',
                'exists:restaurant_tables,id',
            ],
            'customer' => [
                'nullable',
                'array',
            ],
            'customer.name' => [
                'nullable',
                'string',
                'max:255',
            ],
            'customer.phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'subtotal' => [
                'required',
                'numeric',
                'min:0',
            ],
            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'discounts' => [
                'sometimes',
                'array',
            ],
            'discounts.*.discount_id' => [
                'required',
                'integer',
                'exists:discounts,id',
            ],
            'discounts.*.amount' => [
                'required',
                'numeric',
                'min:0',
            ],
            'tax_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'total_amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
            'order_type' => [
                'required',
                'string',
            ],
            'number_plate' => [
                'nullable',
                'string',
                'max:50',
            ],

        ]);

        $order =
            $this->service->create(
                $validated
            );

        return response()->json([

            'success' => true,

            'message' =>
            'Order placed successfully',

            'data' => $order,

        ], 201);
    }

    public function show($id)
    {
        $order = Order::findOrFail($id);

        return response()->json([
            'id' => $order->id,
            'order_no' => $order->order_no,
            'payment_status' => $order->payment_status,
            'payment_reference' => $order->payment_reference,
            'total_amount' => $order->total_amount,
        ]);
    }
}
