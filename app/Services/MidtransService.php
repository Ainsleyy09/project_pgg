<?php

namespace App\Services;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createTransaction($order_id, $gross_amount, $customer_name, $customer_email)
    {
        $params = [
            'transaction_details' => [
                'order_id' => $order_id,
                'gross_amount' => (int) $gross_amount,
            ],
            'customer_details' => [
                'first_name' => $customer_name,
                'email' => $customer_email,
            ],
        ];

        return Snap::getSnapToken($params);
    }

    public function notificationHandler()
    {
        return new Notification();
    }
}
