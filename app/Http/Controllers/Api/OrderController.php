<?php

namespace App\Http\Controllers\Api;

use Midtrans\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
//Logging
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;
use Kreait\Firebase\Messaging\Messaging;


class OrderController extends Controller
{
    public function midtransCallback(Request $request)
    {
        $notif = new Notification();
        // Ambil data
        $orderId      = $notif->order_id;
        $statusCode   = $notif->status_code;
        $grossAmount  = $notif->gross_amount;
        $signatureKey = $notif->signature_key;
        $transaction  = $notif->transaction_status;

        // Generate signature untuk validasi
        $serverKey = config('midtrans.server_key');
        $mySignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($mySignature !== $signatureKey) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Cari order
        $order = Order::where('code', $orderId)->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Update status sesuai callback
        if (in_array($transaction, ['capture', 'settlement'])) {
            $order->status = 'paid';
            $order->completed_at = now();
            // Send notification to user
            $this->sendNotification('1 New Order', 'New order received from table ' . $order->table->name);
        } elseif (in_array($transaction, ['cancel', 'expire', 'deny'])) {
            $order->status = 'failed';
        } elseif ($transaction === 'pending') {
            $order->status = 'pending';
        }

        $order->save();

        return response()->json(['message' => 'OK']);
    }

    // Method for send notification to restaurant/user/driver
    public function sendNotification($title, $message)
    {
        //find user is login
        $user = User::where('is_login', true)->first();
        if ($user && $$user->fcm_token) {
            $token = $user->fcm_token;

            // Kirim notifikasi ke perangkat Android
            $messaging = app('firebase.messaging');
            $notification = FirebaseNotification::create($title, $message);

            $message = CloudMessage::withTarget('token', $token)
                ->withNotification($notification);

            try {
                $messaging->send($message);
            } catch (\Exception $e) {
                Log::error('Failed to send notification', ['error' => $e->getMessage()]);
            }
        }
    }


    public function store(Request $request)
    {

        // 'table_id',
        // 'code',
        // 'status',
        // 'total_amount',
        // 'placed_at',
        // 'payment_method',
        // 'notes',
        // 'customer_name',
        // 'customer_phone',
        // 'customer_email',

        $validatedData = $request->validate([
            'cashier_id' => 'required',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $order = \App\Models\Order::create([
            'code' => 'TRX-' . strtoupper(uniqid()),
            'status' => 'completed',
            'placed_at' => now(),
            'customer_name' => $request->input('customer_name', 'Anonymous'),
            'customer_phone' => $request->input('customer_phone', ''),
            'customer_email' => $request->input('customer_email', ''), // Added customer email
            'notes' => $request->input('notes', ''),
            'table_id' => $request->input('table_id', 1), // Optional table
            // 'cashier_id' => $validatedData['cashier_id'],
            'total_amount' => collect($validatedData['items'])->sum(function ($item) {
                return \App\Models\Product::find($item['product_id'])->price * $item['quantity'];
            }),
            // 'total_item' => collect($validatedData['items'])->sum('quantity'),
            'payment_method' => $request->input('payment_method', 'cash'), // Default to 'cash' if not provided
        ]);

        Log::info('Order created', [
            'order_id' => $order->id,
            'total_amount' => $order->total_amount,
            'items' => $validatedData['items'],

        ]);

        foreach ($validatedData['items'] as $item) {
            $order->orderItems()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'notes' => $item['notes'] ?? '',
                'price' => \App\Models\Product::find($item['product_id'])->price,
                'total' => \App\Models\Product::find($item['product_id'])->price * $item['quantity'],
            ]);
        }

        return response()->json([
            'message' => 'Order created successfully',
            'data' => $order->load('orderItems.product'),
        ], 201);
    }

    // get all orders
    public function index(Request $request)
    {
        $orders = \App\Models\Order::with('orderItems.product')->get();
        return response()->json([
            'data' => $orders,
        ]);
    }

    // get order status completed
    public function completedOrders(Request $request)
    {
        $orders = \App\Models\Order::with('orderItems.product')
            ->where('status', 'completed')
            ->get();
        return response()->json([
            'data' => $orders,
        ]);
    }

    // get order status paid
    public function paidOrders(Request $request)
    {
        $orders = \App\Models\Order::with('orderItems.product')
            ->where('status', 'paid')
            ->get();
        return response()->json([
            'data' => $orders,
        ]);
    }

    // get order status cooking process
    public function cookingOrders(Request $request)
    {
        $orders = \App\Models\Order::with('orderItems.product')
            ->where('status', 'cooking')
            ->get();
        return response()->json([
            'data' => $orders,
        ]);
    }

    // update order status
    public function updateStatus(Request $request, $id)
    {
        $order = \App\Models\Order::findOrFail($id);

        $validatedData = $request->validate([
            'status' => 'required|in:completed,cooking,paid,pending,failed',
        ]);

        $order->status = $validatedData['status'];
        if ($order->status === 'completed') {
            $order->completed_at = now();
        }
        $order->save();

        return response()->json([
            'message' => 'Order status updated successfully',
            'data' => $order,
        ]);
    }
}
