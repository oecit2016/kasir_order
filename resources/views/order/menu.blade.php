<!DOCTYPE html>
<html>

<head>
    <title>Menu Table {{ $table->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        .active-tab {
            border-bottom: 2px solid #000;
        }

        .scroll-hide::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="max-w-md mx-auto bg-white shadow-lg min-h-screen flex flex-col relative">
        <!-- Header -->
        <div class="py-3 px-4 border-b font-medium text-center sticky top-0 bg-white z-10">Table {{ $table->name }}
        </div>
        <!-- Outlet name -->
        <div class="px-4 py-2 font-bold text-lg">Jago Resto Experience Palagan</div>
        <!-- Tab Kategori -->
        <div class="flex space-x-3 px-2 overflow-x-auto scroll-hide border-b">
            @foreach ($categories as $i => $category)
                <button class="px-3 py-2 {{ $i == 0 ? 'active-tab font-bold' : '' }} focus:outline-none"
                    onclick="showTab('cat-{{ $category->id }}')">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
        <!-- List Menu per Kategori -->
        <div class="flex-1 px-0 pb-24">
            @foreach ($categories as $i => $category)
                <div id="cat-{{ $category->id }}" class="menu-tab" style="{{ $i == 0 ? '' : 'display:none' }}">
                    @if ($category->products->count())
                        @foreach ($category->products as $product)
                            <div class="flex items-center border-b p-3 bg-white">
                                <!-- Link ke detail produk -->
                                <a href="{{ route('order.detail', [$table->name, $product->id]) }}" class="flex items-center flex-1">
                                    <img src="{{ $product->image }}" class="w-16 h-16 object-cover rounded mr-3" alt="{{ $product->name }}">
                                    <div class="flex-1">
                                        <div class="font-medium">{{ $product->name }}</div>
                                        <div class="text-gray-600 text-sm">Rp{{ number_format($product->price) }}</div>
                                    </div>
                                </a>

                                <!-- Tombol Add -->
                                <form action="{{ route('order.addToCart', $table->name) }}" method="post" class="ml-2 flex-shrink-0">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="border rounded px-3 py-1 bg-gray-100 hover:bg-gray-200">Add</button>
                                </form>
                            </div>
                        @endforeach
                    @else
                        <div class="p-4 text-center text-gray-400">Belum ada produk</div>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Cart Bar (sticky bottom) -->
        <div class="fixed bottom-0 left-0 right-0 bg-black text-white px-4 py-3 flex items-center justify-between max-w-md mx-auto"
            style="border-radius:1rem 1rem 0 0; box-shadow: 0 -2px 8px rgba(0,0,0,0.05);">
            @php
                $cart = session('cart_' . $table->name, []);
                $total = collect($cart)->sum(fn($i) => $i['price'] * $i['qty']);
                $count = collect($cart)->sum('qty');
            @endphp
            <div class="flex items-center">
                <span
                    class="bg-white text-black rounded-full w-6 h-6 flex items-center justify-center mr-2 font-bold text-sm">{{ $count }}</span>
                <span class="font-medium">Total</span> &nbsp;
                <span class="ml-1 text-lg font-bold">Rp{{ number_format($total) }}</span>
            </div>
            <a href="{{ route('order.cart', $table->name) }}"
                class="ml-3 bg-white text-black font-bold px-4 py-2 rounded shadow text-sm">CHECK OUT</a>
        </div>
    </div>
    <!-- Simple JS Tab -->
    <script>
        function showTab(id) {
            document.querySelectorAll('.menu-tab').forEach(e => e.style.display = 'none');
            document.getElementById(id).style.display = '';
            document.querySelectorAll('.active-tab').forEach(e => e.classList.remove('active-tab', 'font-bold'));
            event.target.classList.add('active-tab', 'font-bold');
        }
    </script>
</body>

</html>
