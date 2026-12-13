<?php

namespace App\Http\Controllers;

use App\Helpers\CartHelper;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Products;
use App\Services\YoGatewayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    private $yogateway;

    public function __construct(YoGatewayService $yogateway)
    {
        $this->yogateway = $yogateway;
    }

    /**
     * Show checkout form
     */
    public function showCheckout()
    {
        $cart = CartHelper::getCart();

        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang kosong!');
        }

        $cartTotal = CartHelper::getCartTotal();
        $appliedCouponCode = CartHelper::getAppliedCoupon();
        $coupon = null;
        $discountAmount = 0;
        $finalTotal = $cartTotal;

        if ($appliedCouponCode) {
            $coupon = Coupon::where('code', $appliedCouponCode)->first();
            if ($coupon && $coupon->isValid() && $coupon->canApplyTo($cartTotal)) {
                $discountAmount = $coupon->calculateDiscount($cartTotal);
                $finalTotal = max(0, round($cartTotal - $discountAmount, 2));
            }
        }

        return view('checkout', compact('cart', 'cartTotal', 'coupon', 'discountAmount', 'finalTotal'));
    }

    /**
     * Create payment
     */
    public function createPayment(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_email' => 'required|email|max:100',
            'customer_phone' => 'required|string|max:20',
        ]);

        $cart = CartHelper::getCart();

        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang kosong!');
        }

        // Reconcile cart item prices from database to prevent stale or tampered session prices
        $products = Products::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $verifiedCart = [];
        $cartTotal = 0;

        foreach ($cart as $productId => $item) {
            $product = $products->get($productId);
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            if ($product) {
                $verifiedCart[$productId] = [
                    'id' => $product->id,
                    'nama_produk' => $product->nama_produk,
                    'harga' => (float) $product->harga,
                    'foto' => $product->foto,
                    'quantity' => $qty,
                ];
                $cartTotal += ((float) $product->harga) * $qty;
            }
        }

        if (empty($verifiedCart) || $cartTotal <= 0) {
            return redirect()->route('cart.index')->with('error', 'Produk di keranjang tidak valid!');
        }

        $appliedCouponCode = CartHelper::getAppliedCoupon();
        $discountAmount = 0;

        // Apply coupon if exists
        if ($appliedCouponCode) {
            $coupon = Coupon::where('code', strtoupper(trim($appliedCouponCode)))->first();
            if ($coupon && $coupon->isValid() && $coupon->canApplyTo($cartTotal)) {
                $discountAmount = $coupon->calculateDiscount($cartTotal);
            } else {
                CartHelper::removeCoupon();
                $appliedCouponCode = null;
            }
        }

        $finalTotal = max(0, round($cartTotal - $discountAmount, 2));
        if ($finalTotal < 1) {
            return redirect()->route('cart.index')->with('error', 'Total pembayaran tidak valid.');
        }

        // Idempotency guard: reuse recent pending order for identical cart & total in this session
        $checkoutHash = hash('sha256', json_encode([
            'cart' => $verifiedCart,
            'coupon' => $appliedCouponCode,
            'total' => $finalTotal,
            'email' => $request->customer_email,
        ]));

        $lastOrderId = session()->get('last_checkout_order_id');
        if ($lastOrderId && session()->get('last_checkout_hash') === $checkoutHash) {
            $existingOrder = Order::find($lastOrderId);
            if (
                $existingOrder
                && $existingOrder->payment_status === 'pending'
                && $existingOrder->yogateway_trxid
                && ! $existingOrder->isExpired()
            ) {
                $paymentData = [
                    'trxid' => $existingOrder->yogateway_trxid,
                    'qris_image' => $existingOrder->qris_image_url,
                    'expired' => $existingOrder->expired_at ? $existingOrder->expired_at->toIso8601String() : now()->addMinutes(15)->toIso8601String(),
                    'nominal' => $existingOrder->total_amount,
                ];

                return view('payment.qris', ['order' => $existingOrder, 'paymentData' => $paymentData]);
            }
        }

        // Create order inside a transaction
        $order = DB::transaction(function () use ($request, $verifiedCart, $cartTotal, $discountAmount, $finalTotal, $appliedCouponCode) {
            return Order::create([
                'order_number' => Order::generateOrderNumber(),
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'items' => $verifiedCart,
                'subtotal' => $cartTotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $finalTotal,
                'coupon_code' => $appliedCouponCode,
                'payment_status' => 'pending',
            ]);
        });

        // Track order ownership in session
        $ownedOrders = session()->get('owned_orders', []);
        if (! in_array($order->id, $ownedOrders, true)) {
            $ownedOrders[] = $order->id;
            session()->put('owned_orders', $ownedOrders);
        }

        // Create payment via YoGateway
        $paymentData = $this->yogateway->createPayment($finalTotal);

        if (
            ! $paymentData
            || empty($paymentData['trxid'])
            || empty($paymentData['qris_image'])
            || empty($paymentData['expired'])
        ) {
            $order->update(['payment_status' => 'failed']);

            return redirect()->route('payment.failed')->with('error', 'Gagal membuat pembayaran. Silakan coba lagi.');
        }

        // Update order with payment data & create payment record atomically
        DB::transaction(function () use ($order, $paymentData, $finalTotal) {
            $order->update([
                'yogateway_trxid' => $paymentData['trxid'],
                'qris_image_url' => $paymentData['qris_image'],
                'expired_at' => Carbon::parse($paymentData['expired']),
            ]);

            Payment::create([
                'order_id' => $order->id,
                'trxid' => $paymentData['trxid'],
                'amount' => $paymentData['nominal'] ?? $finalTotal,
                'status' => 'pending',
                'qris_image_url' => $paymentData['qris_image'],
                'response_data' => $paymentData,
            ]);
        });

        session()->put('last_checkout_hash', $checkoutHash);
        session()->put('last_checkout_order_id', $order->id);

        // Redirect to payment page
        return view('payment.qris', compact('order', 'paymentData'));
    }

    /**
     * Check payment status
     */
    public function checkStatus($orderId)
    {
        $ownedOrders = session()->get('owned_orders', []);
        if (! in_array((int) $orderId, $ownedOrders, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized order access',
            ], 403);
        }

        $order = Order::findOrFail($orderId);

        if ($order->isPaid()) {
            return response()->json([
                'success' => true,
                'status' => 'paid',
                'redirect' => route('payment.success', ['orderId' => $order->id]),
            ]);
        }

        if (! $order->yogateway_trxid) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction ID not found',
            ], 400);
        }

        $status = $this->yogateway->checkStatus($order->yogateway_trxid);

        if ($status && isset($status['status']) && $status['status'] === 'SUCCESS') {
            DB::transaction(function () use ($order, $status) {
                $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                if (! $lockedOrder || $lockedOrder->isPaid()) {
                    return;
                }

                // Update order
                $lockedOrder->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);

                // Update payment
                $payment = $lockedOrder->payments()->where('trxid', $lockedOrder->yogateway_trxid)->first();
                if ($payment) {
                    $payment->update([
                        'status' => 'success',
                        'response_data' => $status,
                    ]);
                }

                // Mark coupon as used atomically
                if ($lockedOrder->coupon_code) {
                    $coupon = Coupon::where('code', $lockedOrder->coupon_code)->lockForUpdate()->first();
                    if ($coupon && ! $coupon->is_used) {
                        $coupon->markAsUsed();
                    }
                }
            });

            // Clear cart & checkout idempotency cache
            CartHelper::clearCart();
            session()->forget(['last_checkout_hash', 'last_checkout_order_id']);

            return response()->json([
                'success' => true,
                'status' => 'paid',
                'redirect' => route('payment.success', ['orderId' => $order->id]),
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $order->payment_status,
        ]);
    }

    /**
     * Payment success page
     */
    public function success($orderId)
    {
        $ownedOrders = session()->get('owned_orders', []);
        if (! in_array((int) $orderId, $ownedOrders, true)) {
            abort(403, 'Unauthorized order access.');
        }

        $order = Order::findOrFail($orderId);
        if (! $order->isPaid()) {
            return redirect()->route('cart.index')->with('error', 'Pembayaran belum dikonfirmasi.');
        }

        return view('payment.success', compact('order'));
    }

    /**
     * Payment failed page
     */
    public function failed()
    {
        return view('payment.failed');
    }
}
