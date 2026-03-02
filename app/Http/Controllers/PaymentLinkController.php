<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Models\Payment;
use App\Services\SonicPesaService;
use Illuminate\Http\Request;

class PaymentLinkController extends Controller
{
    private SonicPesaService $sonicPesa;

    public function __construct(SonicPesaService $sonicPesa)
    {
        $this->sonicPesa = $sonicPesa;
    }

    /**
     * Get all payment links (admin)
     */
    public function index()
    {
        $links = PaymentLink::with('payments')->latest()->paginate(15);
        return response()->json($links);
    }

    /**
     * Create a new payment link
     */
    public function create(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100|max:10000000',
            'currency' => 'sometimes|string|default:TZS',
            'purpose' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'buyer_email' => 'nullable|email|max:255',
            'max_uses' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|string',
        ]);

        try {
            // Convert datetime format if provided
            if (isset($validated['expires_at']) && $validated['expires_at']) {
                try {
                    // Accept both "YYYY-MM-DD HH:MM" and "YYYY-MM-DDTHH:MM" formats
                    $expiresAt = str_replace('T', ' ', $validated['expires_at']);
                    $validated['expires_at'] = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $expiresAt)->toDateTimeString();
                } catch (\Exception $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Invalid expires_at format. Please use datetime format.',
                    ], 422);
                }
            }

            $link = PaymentLink::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Payment link created successfully!',
                'link' => $link,
                'share_url' => url("/pay/{$link->token}"),
            ], 201);
        } catch (\Exception $e) {
            \Log::error('Payment link creation error', [
                'error' => $e->getMessage(),
                'data' => $validated,
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create payment link: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment link details (public)
     */
    public function show($token)
    {
        $link = PaymentLink::where('token', $token)->first();

        if (!$link) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment link not found',
            ], 404);
        }

        if (!$link->isValid()) {
            return response()->json([
                'status' => 'error',
                'message' => $link->isExpired() ? 'This payment link has expired' : 'This payment link has reached its usage limit',
            ], 410);
        }

        return response()->json([
            'status' => 'success',
            'link' => $link,
        ]);
    }

    /**
     * Submit payment via link (public)
     */
    public function submitPayment($token, Request $request)
    {
        $link = PaymentLink::where('token', $token)->first();

        if (!$link) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment link not found',
            ], 404);
        }

        if (!$link->isValid()) {
            return response()->json([
                'status' => 'error',
                'message' => $link->isExpired() ? 'This payment link has expired' : 'This payment link has reached its usage limit',
            ], 410);
        }

        $validated = $request->validate([
            'buyer_phone' => 'required|string|regex:/^([0-9]){10,15}$/',
            'buyer_name' => 'required|string|max:255',
        ]);

        try {
            // Create payment order via Sonic Pesa API
            $sonicResponse = $this->sonicPesa->createOrder(
                $validated['buyer_phone'],
                $validated['buyer_name'],
                $link->buyer_email || 'customer@codeskytz.com',
                $link->amount,
                $link->currency ?? 'TZS'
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
                'payment_link_id' => $link->id,
                'order_id' => $paymentData['order_id'] ?? null,
                'reference' => $paymentData['reference'] ?? null,
                'buyer_phone' => $validated['buyer_phone'],
                'buyer_name' => $validated['buyer_name'],
                'buyer_email' => $link->buyer_email || 'customer@codeskytz.com',
                'amount' => $link->amount,
                'currency' => $link->currency ?? 'TZS',
                'payment_status' => $paymentData['payment_status'] ?? 'PENDING',
                'msisdn' => $paymentData['msisdn'] ?? null,
                'purpose' => $link->purpose ?? null,
                'description' => $link->description ?? null,
                'metadata' => $paymentData,
            ]);

            // Increment usage count
            $link->increment('used_count');

            return response()->json([
                'status' => 'success',
                'message' => 'Payment request created successfully! USSD push sent to your phone.',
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
     * Get payments for a link
     */
    public function getPayments($token)
    {
        $link = PaymentLink::where('token', $token)->first();

        if (!$link) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment link not found',
            ], 404);
        }

        $payments = $link->payments()->latest()->paginate(15);
        return response()->json($payments);
    }

    /**
     * Update payment link (admin)
     */
    public function update($id, Request $request)
    {
        $link = PaymentLink::findOrFail($id);

        $validated = $request->validate([
            'purpose' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:500',
            'max_uses' => 'sometimes|integer|min:1|nullable',
            'expires_at' => 'sometimes|date_format:Y-m-d H:i:s|nullable',
        ]);

        $link->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment link updated successfully',
            'link' => $link,
        ]);
    }

    /**
     * Delete payment link (admin)
     */
    public function destroy($id)
    {
        $link = PaymentLink::findOrFail($id);
        $link->delete();

        return response()->json([
            'message' => 'Payment link deleted successfully',
        ]);
    }
}
