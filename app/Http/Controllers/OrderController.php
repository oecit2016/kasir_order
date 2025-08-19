<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Str;
use Midtrans\CoreApi;
use Midtrans\Notification;
use Midtrans\Transaction;

use Illuminate\Support\Facades\Session;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;
use App\Models\User;


class OrderController extends Controller
{
    // Tampil menu berdasarkan nomor meja
    public function index($tablenumber)
    {
        $allProducts = \App\Models\Product::where('status', 'available')->orderBy('name')->get();
        $allCategory = (object)[
            'id' => 0,
            'name' => 'All',
            'products' => $allProducts
        ];
        $table = Table::where('name', $tablenumber)->firstOrFail();
        $categories = Category::with(['products' => function ($q) {
            $q->where('status', 'available')
                ->orderBy('name');
        }])->get();
        $categories = collect([$allCategory])->concat($categories);
        return view('order.menu', compact('table', 'categories'));
    }


    // Tambah ke keranjang (session) dari menu page
    public function addToCart(Request $request, $tablenumber)
    {
        $product = Product::findOrFail($request->input('product_id'));
        $qtyChange = (int) $request->input('qty', 1);

        $cartKey = 'cart_' . $tablenumber;
        $cart = session($cartKey, []);

        // Cari index produk yang sama
        $foundIndex = null;
        foreach ($cart as $i => $item) {
            if (($item['product_id'] ?? null) == $product->id) {
                $foundIndex = $i;
                break;
            }
        }

        if ($foundIndex !== null) {
            $cart[$foundIndex]['qty'] += $qtyChange;
            if ($cart[$foundIndex]['qty'] <= 0) {
                unset($cart[$foundIndex]);
            }
        } else {
            if ($qtyChange > 0) {
                $cart[] = [
                    'product_id' => $product->id,
                    'name'       => $product->name,
                    'qty'        => $qtyChange,
                    'price'      => $product->price,
                    'note'       => $request->input('note', ''),
                ];
            }
        }

        $cart = array_values($cart);
        session([$cartKey => $cart]);

        return redirect()->back();
    }

    // public function addToCart(Request $request, $tablenumber)
    // {
    //     $product = Product::findOrFail($request->input('product_id'));
    //     $qtyChange = (int) $request->input('qty', 1);

    //     // Ambil cart dari session
    //     $cart = session('cart_' . $tablenumber, []);

    //     // Cari index produk yang sama
    //     $foundIndex = null;
    //     foreach ($cart as $i => $item) {
    //         if ($item['product_id'] == $product->id) {
    //             $foundIndex = $i;
    //             break;
    //         }
    //     }

    //     if ($foundIndex !== null) {
    //         // Update qty
    //         $cart[$foundIndex]['qty'] += $qtyChange;

    //         // Jika qty <= 0, hapus produk
    //         if ($cart[$foundIndex]['qty'] <= 0) {
    //             unset($cart[$foundIndex]);
    //         }
    //     } else {
    //         // Jika produk belum ada, tambahkan baru
    //         if ($qtyChange > 0) {
    //             $cart[] = [
    //                 'product_id' => $product->id,
    //                 'name'       => $product->name,
    //                 'qty'        => $qtyChange,
    //                 'price'      => $product->price,
    //                 'note'       => $request->input('note', ''),
    //             ];
    //         }
    //     }

    //     // Reindex array dan simpan kembali ke session
    //     $cart = array_values($cart);
    //     session(['cart_' . $tablenumber => $cart]);

    //     return redirect()->back();
    // }

    // Lihat keranjang
    public function cart($tablenumber)
    {
        $cart = session('cart_' . $tablenumber, []);
        $table = Table::where('name', $tablenumber)->firstOrFail();
        return view('order.cart', compact('cart', 'table'));
    }

    // Form checkout (isi nama/phone opsional)
    public function checkoutForm($tablenumber)
    {
        $cart = session('cart_' . $tablenumber, []);
        $table = Table::where('name', $tablenumber)->firstOrFail();
        return view('order.checkout', compact('cart', 'table'));
    }

    public function removeCart($tablenumber, $productId)
    {
        $cart = session('cart_' . $tablenumber, []);
        foreach ($cart as $i => $item) {
            if ($item['product_id'] == $productId) {
                unset($cart[$i]);
                break;
            }
        }

        $cart = array_values($cart);
        session(['cart_' . $tablenumber => $cart]);

        return redirect()->route('order.cart', $tablenumber);
    }


    // Proses checkout
    // public function checkout(Request $request, $tablenumber)
    // {
    //     // DB::beginTransaction();
    //     try {
    //         $cart = session('cart_' . $tablenumber, []);
    //         if (empty($cart)) {
    //             return back()->withErrors('Keranjang kosong, silakan tambahkan menu terlebih dahulu.');
    //         }

    //         $table = Table::where('name', $tablenumber)->firstOrFail();

    //         $order = Order::create([
    //             'table_id' => $table->id,
    //             // code format : yymmdd-{incremental 4 chars by today}
    //             'code' => now()->format('ymd-') . Str::padLeft(Order::whereDate('created_at', now())->count() + 1, 4, '0'),
    //             'total_amount' => collect($cart)->sum(fn($i) => $i['price'] * $i['qty']),
    //             'status' => 'pending',
    //             'placed_at' => now(),
    //             'payment_method' => 'qris',
    //             'notes' => $request->input('notes', ''),
    //             'customer_name' => $request->input('customer_name', null),
    //             'customer_phone' => $request->input('customer_phone', null),
    //         ]);

    //         foreach ($cart as $item) {
    //             OrderItem::create([
    //                 'order_id' => $order->id,
    //                 'product_id' => $item['product_id'],
    //                 'quantity' => $item['qty'],
    //                 'price' => $item['price'],
    //                 'total' => $item['price'] * $item['qty'],
    //                 'note' => $item['note'] ?? null,
    //             ]);
    //         }
    //         session()->forget('cart_' . $tablenumber);
    //         // DB::commit();
    //         return redirect()->route('order.qris', [$tablenumber, $order->code]);
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return back()->withErrors('Gagal checkout: ' . $e->getMessage());
    //     }
    // }

    public function checkout(Request $request, $tablenumber)
    {
        Log::info('CHECKOUT: masuk ke method checkout', [
            'table' => $tablenumber,
            'request' => $request->all()
        ]);

        try {
            $cart = session('cart_' . $tablenumber, []);
            if (empty($cart)) {
                return back()->withErrors('Keranjang kosong, silakan tambahkan menu terlebih dahulu.');
            }

            $table = Table::where('name', $tablenumber)->firstOrFail();

            // 🔹 Ambil payment_method dari input
            $paymentMethod = $request->input('payment_method', 'qris');

            $order = Order::create([
                'table_id' => $table->id,
                'code' => 'JG-' . now()->format('ymd-') . Str::padLeft(Order::whereDate('created_at', now())->count() + 1, 4, '0'),
                'total_amount' => collect($cart)->sum(fn($i) => $i['price'] * $i['qty']),
                'status' => 'pending',
                'placed_at' => now(),
                'payment_method' => $paymentMethod, // 🔹 dari input user
                'notes' => $request->input('notes', ''), // 🔹 notes
                'customer_name' => $request->input('customer_name', null),
                'customer_phone' => $request->input('customer_phone', null),
                'customer_email' => $request->input('customer_email', null), // 🔹 tambahkan email
            ]);

            Log::info('CHECKOUT: order berhasil dibuat', [
                'order_id' => $order->id,
                'order_code' => $order->code
            ]); // [LOG]

            foreach ($cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'total' => $item['price'] * $item['qty'],
                    'note' => $item['note'] ?? null,
                ]);
            }

            // ================= Midtrans QRIS ==================
            $params = [
                "transaction_details" => [
                    "order_id"      => $order->code,
                    "gross_amount"  => $order->total_amount,
                ],
                "item_details" => collect($cart)->map(function ($i) {
                    return [
                        "id"       => $i['product_id'],
                        "price"    => $i['price'],
                        "quantity" => $i['qty'],
                        "name"     => $i['name'] ?? 'Menu',
                    ];
                })->toArray(),
                "customer_details" => [
                    "first_name" => $order->customer_name ?? 'Guest',
                    "email"      => $order->customer_email ?? 'guest@example.com',
                    "phone"      => $order->customer_phone,
                ]
            ];
            // 🔹 Jika payment_method = qris, panggil Midtrans QRIS
            if ($paymentMethod === 'qris') {
                // $params = [
                //     "payment_type" => "qris",
                //     "transaction_details" => [
                //         "order_id" => $order->code,
                //         "gross_amount" => $order->total_amount,
                //     ]
                // ];
                $params["payment_type"] = "qris";

                Log::info('CHECKOUT: memanggil CoreApi::charge', $params); // [LOG]

                $qris = CoreApi::charge($params);

                // Simpan QR code string ke database
                $order->payment_url = $qris->actions[0]->url ?? null; // untuk QRIS bisa dapat url / qr_string
                $order->qr_string = $qris->qr_string ?? null;
                $order->save();

                Log::info('CHECKOUT: QRIS berhasil dibuat', [
                    'order_id' => $order->id,
                    'qr_string' => $order->qr_string,
                    'payment_url' => $order->payment_url
                ]);

                session()->forget('cart_' . $tablenumber);

                Log::info('CHECKOUT: redirect ke halaman qris', [
                    'route' => route('order.qris', [$tablenumber, $order->code])
                ]);

                try {
                    Http::withHeaders([
                        'Accept' => 'application/json',
                    ])->post('https://8eccf76163de.ngrok-free.app/webhook-test/send-order-checkout', [
                        'order_id' => $order->id,
                        'order_code' => $order->code,
                        'table_id' => $order->table_id,
                        //format total 20000 => 20.000
                        'total' => number_format($order->total_amount, 0, ',', '.'),
                        'phone' => preg_replace('/^0/', '62', $order->customer_phone), // konversi ke format internasional
                    ]);
                } catch (\Exception $e) {
                    Log::error('Gagal kirim ke webhook n8n: ' . $e->getMessage());
                }

                return redirect()->route('order.qris', [$tablenumber, $order->code]);
            } elseif ($paymentMethod === 'gopay') {
                // 🔹 Jika payment_method = gopay
                // $params = [
                //     "payment_type" => "gopay",
                //     "transaction_details" => [
                //         "order_id" => $order->code,
                //         "gross_amount" => $order->total_amount,
                //     ],
                //     "gopay" => [
                //         "enable_callback" => true,
                //         "callback_url" => url('/order/success/'.$tablenumber.'/'.$order->code)
                //     ]
                // ];
                $params["payment_type"] = "gopay";
                $params["gopay"] = [
                    "enable_callback" => true,
                    "callback_url"    => url('/order/success/' . $tablenumber . '/' . $order->code)
                ];

                Log::info('CHECKOUT: memanggil CoreApi::charge [GoPay]', $params);
                $gopay = CoreApi::charge($params);

                // Simpan data response GoPay
                // $order->payment_url = $gopay->actions[1]->url ?? null; // QR / Deeplink
                // $order->qr_string = null;
                // cari url QR & Deeplink dari actions
                $qrCodeUrl   = collect($gopay->actions)->firstWhere('name', 'generate-qr-code')->url ?? null;
                $deeplinkUrl = collect($gopay->actions)->firstWhere('name', 'deeplink-redirect')->url ?? null;

                $order->qr_string   = null;
                $order->payment_url = $qrCodeUrl ?? $deeplinkUrl;
                $order->meta = [
                    'deeplink_url' => $deeplinkUrl,
                    'qr_code_url'  => $qrCodeUrl
                ];
                $order->save();

                Log::info('CHECKOUT: GoPay berhasil dibuat', [
                    'order_id' => $order->id,
                    'payment_url' => $order->payment_url
                ]);

                session()->forget('cart_' . $tablenumber);

                Log::info('CHECKOUT: redirect ke halaman gopay', [
                    'route' => route('order.qris', [$tablenumber, $order->code])
                ]);

                // 👉 sementara arahkan ke halaman yang sama (order.qris) untuk tampilkan QR/Deeplink
                return redirect()->route('order.qris', [$tablenumber, $order->code]);
            }

            // 🔹 Kalau nanti ada opsi pembayaran lain bisa diarahkan ke halaman lain
            session()->forget('cart_' . $tablenumber);
            return redirect()->route('order.success', [$tablenumber, $order->code]); // contoh fallback

        } catch (\Exception $e) {

            Log::error('CHECKOUT: error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors('Gagal checkout: ' . $e->getMessage());
        }
    }


    // Halaman QRIS (dummy)
    public function qris($tablenumber, $code)
    {
        $order = Order::where('code', $code)->firstOrFail();
        $table = Table::where('name', $tablenumber)->firstOrFail();
        return view('order.qris', compact('order', 'table'));
    }

    // Konfirmasi QRIS (dummy)
    // public function qrisConfirm(Request $request, $tablenumber, $code)
    // {
    //     $order = Order::where('code', $code)->firstOrFail();
    //     $order->status = 'completed';
    //     $order->completed_at = now();
    //     $order->payment_method = 'qris';
    //     $order->save();
    //     return redirect()->route('order.success', [$tablenumber, $code]);
    // }

    // public function qrisConfirm(Request $request, $tablenumber, $code)
    // {
    //     $order = Order::where('code', $code)->firstOrFail();

    //     try {
    //         $status = Transaction::status($order->code);
    //         if ($status->transaction_status == 'settlement') {
    //             $order->status = 'completed';
    //             $order->completed_at = now();
    //             $order->save();
    //         } else {
    //             return back()->withErrors('Pembayaran belum selesai, status: ' . $status->transaction_status);
    //         }
    //     } catch (\Exception $e) {
    //         return back()->withErrors('Gagal cek status: ' . $e->getMessage());
    //     }

    //     return redirect()->route('order.success', [$tablenumber, $code]);
    // }

    public function qrisConfirm(Request $request, $tablenumber, $code)
    {
        $order = Order::where('code', $code)->firstOrFail();

        try {
            // 🔹 Cek status transaksi di Midtrans
            $status = \Midtrans\Transaction::status($order->code);

            // Log status untuk debug
            Log::info('QRIS/GoPay CONFIRM: Status Midtrans', [
                'order_code' => $order->code,
                'payment_method' => $order->payment_method,
                'status' => $status
            ]);

            // 🔹 Jika transaksi sudah berhasil (settlement / capture)
            if (in_array($status->transaction_status, ['settlement', 'capture'])) {
                $order->status = 'paid';
                $order->completed_at = now();
                $order->save();
                // Kirim notifikasi ke user
                $this->sendNotification('1 New Order', 'New order received from table ' . $order->table->name);
                Log::info('QRIS/GoPay CONFIRM: Order status updated to paid', [
                    'order_code' => $order->code,
                    'status' => $order->status
                ]);

                return redirect()->route('order.success', [$tablenumber, $code]);
            }

            // 🔹 Jika transaksi masih pending
            if ($status->transaction_status == 'pending') {
                return back()->withErrors('Pembayaran masih pending, silakan tunggu atau coba lagi.');
            }

            // 🔹 Jika transaksi gagal / expire / cancel
            if (in_array($status->transaction_status, ['expire', 'cancel', 'deny'])) {
                $order->status = 'failed';
                $order->save();

                return back()->withErrors('Pembayaran gagal atau kadaluarsa. Silakan lakukan pemesanan ulang.');
            }

            // 🔹 Jika ada status lain yang tidak dikenali
            return back()->withErrors('Status pembayaran: ' . $status->transaction_status);
        } catch (\Exception $e) {
            Log::error('QRIS/GoPay CONFIRM ERROR', [
                'order_code' => $order->code,
                'message' => $e->getMessage()
            ]);

            return back()->withErrors('Gagal cek status: ' . $e->getMessage());
        }
    }


    // Sukses
    public function success($tablenumber, $code)
    {
        $order = Order::where('code', $code)->firstOrFail();
        $table = Table::where('name', $tablenumber)->firstOrFail();
        return view('order.success', compact('order', 'table'));
    }

    public function midtransCallback(Request $request)
    {
        $notif = new Notification();

        $orderId = $notif->order_id;
        $transaction = $notif->transaction_status;

        $order = Order::where('code', $orderId)->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($transaction == 'capture' || $transaction == 'settlement') {
            $order->status = 'paid';
            $order->completed_at = now();
            //send notification to user
            // $this->sendNotification($order->table->user_id, '1 New Order', 'New order received from table ' . $order->table->name);
        } elseif ($transaction == 'cancel' || $transaction == 'expire') {
            $order->status = 'failed';
        }
        $order->save();

        return response()->json(['message' => 'OK']);
    }

    // Method for send notification to restaurant/user/driver
    public function sendNotification($title, $message)
    {
        //find user is login
        $user = User::where('is_login', true)->first();
        if ($user && $user->fcm_token) {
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

    public function detail($tableName, $productId)
    {
        $table = Table::where('name', $tableName)->firstOrFail();
        $product = Product::findOrFail($productId);
        return view('order.product_detail', compact('table', 'product'));
    }

    // Tambah ke keranjang (session) dari detail page
    public function addToCartWithNote(Request $request, $tableName, $productId)
    {
        $table = Table::where('name', $tableName)->firstOrFail();
        $product = Product::findOrFail($productId);

        $cartKey = 'cart_' . $table->name;
        $cart = session()->get($cartKey, []);

        $cart[] = [
            'product_id' => $product->id, // <-- konsisten sama menu page
            'name'       => $product->name,
            'price'      => $product->price,
            'qty'        => $request->input('qty', 1),
            'note'       => $request->input('notes', '') // <-- pakai 'note' biar sama
        ];

        session()->put($cartKey, $cart);

        return redirect()
            ->route('order.detail', [$table->name, $product->id])
            ->with('success', 'Produk berhasil ditambahkan ke keranjang');
    }
}
