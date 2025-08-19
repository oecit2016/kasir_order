<!DOCTYPE html>
<html>

<head>
    <title>QR Payment - Table {{ $table->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body class="bg-gray-100">
    <div class="max-w-md mx-auto bg-white shadow-lg min-h-screen flex flex-col pb-8">
        <!-- Header -->
        <div class="py-3 px-4 border-b font-semibold text-center sticky top-0 bg-white z-10 flex items-center">
            <a href="{{ route('order.menu', $table->name) }}" class="mr-2">&larr;</a>
            <span class="flex-1">
                {{ strtoupper($order->payment_method) }} Payment
            </span>
        </div>

        <!-- Informasi Order -->
        <div class="px-4 pt-5 pb-2 text-center">
            <div class="font-semibold text-lg mb-1">Total Payment</div>
            <div class="font-bold text-2xl mb-3 text-gray-800">Rp{{ number_format($order->total_amount) }}</div>
            <div class="text-xs text-gray-500 mb-2">Table <b>{{ $table->name }}</b> | Order ID: <span
                    class="font-mono">{{ $order->code }}</span></div>
        </div>

        <!-- QR Code Section -->
        <div class="flex flex-col items-center pt-0">
            @php
                $meta = is_array($order->meta) ? $order->meta : json_decode($order->meta, true);
                $isMobile = preg_match('/Mobile|Android|iPhone|iPad/i', request()->header('User-Agent'));
            @endphp

            @if ($order->payment_method === 'gopay' && $isMobile && !empty($meta['deeplink_url']))
                {{-- 🔹 Jika mobile dan ada deeplink_url → redirect otomatis --}}
                <script>
                    window.location.href = "{{ $meta['deeplink_url'] }}";
                </script>
                <p class="text-center text-gray-600 text-sm">
                    Mengalihkan ke aplikasi GoPay... <br>
                    Jika tidak otomatis, <a href="{{ $meta['deeplink_url'] }}" class="text-green-600 font-semibold">klik
                        di sini</a>
                </p>
            @else
                <img src='{{ asset('storage/qris.png') }}'
                    alt="QRIS logo with a QR code in the center, surrounded by a clean white background, used for digital payment instructions"
                    class="w-32 h-20 object-contain mx-auto" />
                <div class="bg-white rounded-lg p-4 shadow border mb-3">

                    @if ($order->qr_string)
                        {{-- QRIS QR string --}}
                        {!! QrCode::size(240)->generate($order->qr_string) !!}
                    @elseif($order->payment_method === 'gopay' && !empty($meta['qr_code_url']))
                        {{-- GoPay QR dari URL --}}
                        <img src="{{ $meta['qr_code_url'] }}" class="w-64 h-64" alt="QR Code GoPay">
                    @elseif($order->payment_url)
                        {{-- fallback QR dari payment_url --}}
                        {!! QrCode::size(240)->generate($order->payment_url) !!}
                    @else
                        <p class="text-red-500">QR Code tidak tersedia</p>
                    @endif
                </div>

                <div class="flex items-center justify-center mb-1">
                    <span class="text-gray-600">
                        @if ($order->payment_method === 'gopay')
                            Scan QR via GoPay / klik tombol di bawah
                        @else
                            Scan QR via aplikasi e-wallet / banking (QRIS)
                        @endif
                    </span>
                </div>
            @endif
        </div>


        <!-- Cek Status -->
        <form method="POST" action="{{ route('order.qrisConfirm', [$table->name, $order->code]) }}"
            class="text-center px-4 mt-1 mb-1">
            @csrf
            <button type="submit"
                class="w-full bg-black text-white font-bold py-2 rounded-md mt-1 text-base shadow hover:bg-gray-900 transition">
                Sudah Bayar / Cek Status Pembayaran
            </button>
        </form>

        <!-- Info Bantuan -->
        <div class="text-xs text-gray-400 text-center mt-6 px-4">
            Jika sudah membayar namun status tidak berubah,<br>klik tombol di atas untuk cek status atau hubungi kasir.
        </div>
    </div>
</body>

</html>


{{-- <!DOCTYPE html>
<html>

<head>
    <title>QRIS Payment - Table {{ $table->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body class="bg-gray-100">
    <div class="max-w-md mx-auto bg-white shadow-lg min-h-screen flex flex-col pb-8">
        <!-- Header -->
        <div class="py-3 px-4 border-b font-semibold text-center sticky top-0 bg-white z-10 flex items-center">
            <a href="{{ route('order.menu', $table->name) }}" class="mr-2">&larr;</a>
            <span class="flex-1">QRIS Payment</span>
        </div>

        <!-- Informasi Order -->
        <div class="px-4 pt-5 pb-2 text-center">
            <div class="font-semibold text-lg mb-1">Total Payment</div>
            <div class="font-bold text-2xl mb-3 text-gray-800">Rp{{ number_format($order->total_amount) }}</div>
            <div class="text-xs text-gray-500 mb-2">Table <b>{{ $table->name }}</b> | Order ID: <span
                    class="font-mono">{{ $order->code }}</span></div>
        </div>

        <!-- QR Code Section -->
        <div class="flex flex-col items-center py-6">
            <!-- Ganti src dengan image dari payment gateway / generator QR -->
            {{-- <div class="bg-white rounded-lg p-4 shadow border mb-3">
                <img src="https://qris.id/api-doc/assets/img/MPM_QRIS_Dasar.jpg" alt="QRIS QR Code"
                    class="w-48 h-48 object-contain mx-auto" />
            </div> --}}

{{-- <div class="bg-white rounded-lg p-4 shadow border mb-3">
                @if ($order->qr_string)
                    <img src="data:image/png;base64,{{ base64_encode(QrCode::format('png')->size(300)->generate($order->qr_string)) }}" alt="QRIS QR Code" />
                @else
                    <p class="text-red-500">QRIS tidak tersedia</p>
                @endif
            </div> --}}


{{-- <div class="flex items-center justify-center mb-2">
                <!-- Icon QR -->
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-gray-600" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <rect x="3" y="3" width="6" height="6" rx="1.5" fill="currentColor" />
                    <rect x="15" y="3" width="6" height="6" rx="1.5" fill="currentColor" />
                    <rect x="3" y="15" width="6" height="6" rx="1.5" fill="currentColor" />
                    <rect x="15" y="15" width="2" height="2" fill="currentColor" />
                    <rect x="19" y="15" width="2" height="2" fill="currentColor" />
                    <rect x="15" y="19" width="2" height="2" fill="currentColor" />
                    <rect x="19" y="19" width="2" height="2" fill="currentColor" />
                </svg>
                <span class="text-gray-600">Scan QR code via any QRIS/e-wallet app</span>
            </div>
            <div class="text-xs text-gray-400 mb-2">Supported: OVO, Gopay, DANA, ShopeePay, BCA, Mandiri, dll</div>
        </div> --}}

<!-- Cek Status -->
{{-- <form method="POST" action="{{ route('order.qrisConfirm', [$table->name, $order->code]) }}"
            class="text-center px-4">
            @csrf
            <button type="submit"
                class="w-full bg-black text-white font-bold py-3 rounded-lg mt-2 text-lg shadow hover:bg-gray-900 transition">
                Sudah Bayar / Cek Status Pembayaran
            </button>
        </form>

        <!-- Info Bantuan -->
        <div class="text-xs text-gray-400 text-center mt-6 px-4">
            Jika sudah membayar namun status tidak berubah,<br>klik tombol di atas untuk cek status atau hubungi kasir.
        </div>
    </div>
</body>

</html> --}}
