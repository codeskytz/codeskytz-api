<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\SonicPesaService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private SonicPesaService $sonicPesa;

    public function __construct(SonicPesaService $sonicPesa)
    {
        $this->sonicPesa = $sonicPesa;
    }

    /**
     * Get all payments (admin)
     */
    public function index()
    {
        $payments = Payment::latest()->paginate(15);
        return response()->json($payments);
    }

    /**
     * Get pending payments
     */
    public function pending()
    {
        $payments = Payment::pending()->latest()->paginate(15);
        return response()->json($payments);
    }

    /**
     * Get completed payments
     */
    public function completed()
    {
        $payments = Payment::completed()->latest()->paginate(15);
        return response()->json($payments);
    }

    /**
     * Create a new payment request
     */
    public function createPayment(Request $request)
    {
        $validated = $request->validate([
            'buyer_phone' => 'required|string|regex:/^([0-9]){10,15}$/',
            'buyer_name' => 'required|string|max:255',
            'buyer_email' => 'required|email|max:255',
            'amount' => 'required|numeric|min:100|max:10000000',
            'purpose' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'currency' => 'sometimes|string|default:TZS',
        ]);

        try {
            // Create payment order via Sonic Pesa API
            $sonicResponse = $this->sonicPesa->createOrder(
                $validated['buyer_phone'],
                $validated['buyer_name'],
                $validated['buyer_email'],
                $validated['amount'],
                $validated['currency'] ?? 'TZS'
            );

            if ($sonicResponse['status'] !== 'success') {
                return response()->json([
                    'status' => 'error',
                    'message' => $sonicResponse['message'] ?? 'Failed to create payment',
                ], 400);
            }

            // Store payment in database
            $paymentData = $sonicResponse['data'] ?? [];
            $payment = Payment::create([
                'order_id' => $paymentData['order_id'] ?? null,
                'reference' => $paymentData['reference'] ?? null,
                'buyer_phone' => $validated['buyer_phone'],
                'buyer_name' => $validated['buyer_name'],
                'buyer_email' => $validated['buyer_email'],
                'amount' => $validated['amount'],
                'currency' => $validated['currency'] ?? 'TZS',
                'payment_status' => $paymentData['payment_status'] ?? 'PENDING',
                'msisdn' => $paymentData['msisdn'] ?? null,
                'purpose' => $validated['purpose'] ?? null,
                'description' => $validated['description'] ?? null,
                'metadata' => $paymentData,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Payment request created successfully!',
                'payment' => $payment,
                'sonic_response' => $sonicResponse,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get single payment
     */
    public function show(Payment $payment)
    {
        return response()->json($payment);
    }

    /**
     * Check payment status
     */
    public function checkStatus(Payment $payment)
    {
        try {
            // Check status with Sonic Pesa API
            $sonicResponse = $this->sonicPesa->checkOrderStatus($payment->order_id);

            if ($sonicResponse['status'] !== 'success') {
                return response()->json([
                    'status' => 'error',
                    'message' => $sonicResponse['message'] ?? 'Failed to check status',
                ], 400);
            }

            $statusData = $sonicResponse['data'] ?? [];

            // Update payment status if changed
            if ($statusData['payment_status'] !== $payment->payment_status) {
                $updateData = [
                    'payment_status' => $statusData['payment_status'],
                    'transaction_id' => $statusData['transid'] ?? null,
                    'channel' => $statusData['channel'] ?? null,
                    'msisdn' => $statusData['msisdn'] ?? null,
                ];

                if ($statusData['payment_status'] === 'COMPLETED') {
                    $updateData['completed_at'] = now();
                }

                $payment->update($updateData);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Payment status retrieved',
                'payment' => $payment,
                'sonic_response' => $sonicResponse,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Manual status check endpoint (allows checking any order_id)
     */
    public function checkStatusByOrderId(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|string',
        ]);

        try {
            $sonicResponse = $this->sonicPesa->checkOrderStatus($validated['order_id']);

            if ($sonicResponse['status'] !== 'success') {
                return response()->json([
                    'status' => 'error',
                    'message' => $sonicResponse['message'] ?? 'Failed to check status',
                ], 400);
            }

            $statusData = $sonicResponse['data'] ?? [];

            // Update or create payment record
            $payment = Payment::updateOrCreate(
                ['order_id' => $statusData['order_id']],
                [
                    'buyer_phone' => $statusData['msisdn'] ?? null,
                    'payment_status' => $statusData['payment_status'],
                    'transaction_id' => $statusData['transid'] ?? null,
                    'channel' => $statusData['channel'] ?? null,
                    'msisdn' => $statusData['msisdn'] ?? null,
                    'reference' => $statusData['reference'] ?? null,
                    'amount' => $statusData['amount'] ?? 0,
                    'completed_at' => $statusData['payment_status'] === 'COMPLETED' ? now() : null,
                ]
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Payment status retrieved',
                'payment' => $payment,
                'sonic_response' => $sonicResponse,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payments by phone number
     */
    public function getByPhone($phone)
    {
        $payments = Payment::byPhone($phone)->latest()->paginate(15);
        return response()->json($payments);
    }

    /**
     * Delete payment record
     */
    public function destroy(Payment $payment)
    {
        $payment->delete();
        return response()->json([
            'message' => 'Payment record deleted successfully',
        ]);
    }
}
