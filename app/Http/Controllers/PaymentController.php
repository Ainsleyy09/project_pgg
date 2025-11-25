<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use App\Services\MidtransService;

class PaymentController extends Controller
{
    protected $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    public function index()
    {
        $payments = Payment::with('registration')->latest()->get();

        return response()->json([
            "success" => true,
            "message" => "All Payments",
            "data" => $payments
        ]);
    }

    public function show($id)
    {
        $payment = Payment::with('registration')->find($id);

        if (!$payment) {
            return response()->json([
                "success" => false,
                "message" => "Payment Not Found"
            ], 404);
        }

        return response()->json([
            "success" => true,
            "message" => "Payment Detail",
            "data" => $payment
        ]);
    }

    public function createSnapToken(Request $request)
    {
        $order_id = 'ORDER-' . time();
        $gross_amount = $request->amount;

        // simpan ke database dulu
        Payment::create([
            'order_id' => $order_id,
            'amount' => $gross_amount,
            'status' => 'pending'
        ]);

        $snapToken = $this->midtransService->createTransaction(
            $order_id,
            $gross_amount,
            $request->name,
            $request->email
        );

        return response()->json([
            'snap_token' => $snapToken,
            'order_id' => $order_id
        ]);
    }

    public function callback(Request $request)
    {
        $notif = $this->midtransService->notificationHandler();

        $transaction = $notif->transaction_status;
        $order_id = $notif->order_id;

        $payment = Payment::where('order_id', $order_id)->first();

        if (!$payment) {
            return response()->json(["message" => "Payment not found"], 404);
        }

        if ($transaction == 'capture' || $transaction == 'settlement') {
            $payment->status = 'success';
        } elseif ($transaction == 'pending') {
            $payment->status = 'pending';
        } else {
            $payment->status = 'failed';
        }


        $payment->save();

        return response()->json(["message" => "Callback received"]);
    }
}
