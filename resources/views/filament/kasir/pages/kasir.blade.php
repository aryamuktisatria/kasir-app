<x-filament-panels::page>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900">
        <!-- Header Section -->
        <div class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700 mb-6">
            <div class="px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Kasir</h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ now()->format('l, d F Y - H:i') }}</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="bg-green-100 dark:bg-green-900 px-3 py-1 rounded-full">
                            <span class="text-green-800 dark:text-green-200 text-sm font-medium">● Online</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 px-6">
            <!-- Products Section -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Search and Filter -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <div class="flex-1">
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="search"
                                    wire:model.live.debounce.300ms="searchProduct"
                                    placeholder="🔍 Cari produk atau kode produk..."
                                    class="w-full"
                                />
                            </x-filament::input.wrapper>
                        </div>
                        <div class="w-full sm:w-48">
                            <x-filament::input.wrapper>
                                <select wire:model.live="selectedCategory" class="w-full border-0 bg-transparent focus:ring-0">
                                    @foreach($this->getCategories() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-filament::input.wrapper>
                        </div>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">Produk</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 max-h-96 overflow-y-auto">
                        @forelse($this->getProducts() as $product)
                            <div class="group bg-gray-50 dark:bg-gray-700 rounded-lg p-4 cursor-pointer hover:bg-blue-50 dark:hover:bg-gray-600 hover:ring-2 hover:ring-blue-500 transition-all duration-200 transform hover:scale-105" 
                                 wire:click="addItem('{{ $product->id }}')">
                                <div class="aspect-square mb-3 overflow-hidden rounded-md bg-gray-200 dark:bg-gray-600">
                                    @if($product->foto_produk)
                                        <img src="{{ asset('storage/' . $product->foto_produk) }}" 
                                             alt="{{ $product->nama_produk }}" 
                                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-200">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <svg class="w-8 h-8 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white truncate mb-1">{{ $product->nama_produk }}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">{{ $product->kode_produk }}</p>
                                <div class="flex justify-between items-center">
                                    <p class="text-sm font-bold text-blue-600 dark:text-blue-400">Rp {{ number_format($product->harga_jual, 0, ',', '.') }}</p>
                                    <span class="text-xs px-2 py-1 rounded-full {{ $product->stok > 10 ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : ($product->stok > 0 ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200') }}">
                                        Stok: {{ $product->stok }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full text-center py-8">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2 2v-5m16 0h-2M4 13h2m13-8V4a1 1 0 00-1-1H6a1 1 0 00-1 1v1M9 7h1m4 0h1m-6 4h1m4 0h1m6 0h1M9 15h1m4 0h1"/>
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Tidak ada produk</h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Coba ubah filter atau kata kunci pencarian.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Order Section -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 sticky top-6">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Detail Pesanan</h3>
                        @if(count($this->items) > 0)
                            <button wire:click="clearCart" 
                                    class="text-red-500 hover:text-red-700 text-sm font-medium p-2 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                    onclick="return confirm('Hapus semua item dari keranjang?')">
                                🗑️ Kosongkan
                            </button>
                        @endif
                    </div>

                    <!-- Cart Items -->
                    <div class="space-y-4 max-h-64 overflow-y-auto mb-6">
                        @if (count($this->items) > 0)
                            @foreach($this->items as $index => $item)
                                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $item['product_name'] ?? 'Produk' }}</h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $item['quantity'] ?? 1 }} x Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}
                                        </p>
                                        <p class="text-sm font-semibold text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($item['total_item'] ?? 0, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <button wire:click="removeItem({{ $index }})" 
                                            class="ml-2 text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 p-1 rounded transition-colors">
                                        ❌
                                    </button>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center py-8">
                                <div class="w-16 h-16 mx-auto mb-4 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
                                    </svg>
                                </div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Keranjang kosong</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Pilih produk untuk mulai transaksi</p>
                            </div>
                        @endif
                    </div>

                    <!-- Total Section -->
                    <div class="space-y-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                        <div class="flex justify-between items-center">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Total</h3>
                            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">Rp {{ number_format($this->total, 0, ',', '.') }}</p>
                        </div>

                        <!-- Payment Amount -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Jumlah Bayar</label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="number"
                                    wire:model.live.debounce.300ms="payment"
                                    placeholder="0"
                                    class="text-right font-semibold"
                                />
                            </x-filament::input.wrapper>
                            
                            <!-- Payment Shortcuts -->
                            @if($this->total > 0)
                                <div class="grid grid-cols-2 gap-2 mt-2">
                                    @foreach($this->getPaymentShortcuts() as $amount)
                                        <button wire:click="setPayment({{ $amount }})" 
                                                class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-700 hover:bg-blue-100 dark:hover:bg-blue-900/20 text-gray-700 dark:text-gray-300 rounded transition-colors">
                                            {{ $amount == $this->total ? 'Pas' : 'Rp ' . number_format($amount, 0, ',', '.') }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Change -->
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Kembalian</span>
                            <span class="text-lg font-semibold {{ $this->change >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                Rp {{ number_format($this->change, 0, ',', '.') }}
                            </span>
                        </div>

                        <!-- Notes -->
                        <div>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="text"
                                    wire:model="notes"
                                    placeholder="Catatan transaksi (opsional)"
                                />
                            </x-filament::input.wrapper>
                        </div>

                        <!-- Process Payment Button -->
                        <button wire:click="save" 
                                @disabled(count($this->items) == 0 || $this->payment < $this->total)
                                class="w-full px-6 py-4 text-white font-bold rounded-lg transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed
                                       {{ count($this->items) > 0 && $this->payment >= $this->total 
                                          ? 'bg-green-600 hover:bg-green-700 shadow-lg hover:shadow-xl transform hover:scale-105' 
                                          : 'bg-gray-400 dark:bg-gray-600' }}">
                            @if(count($this->items) == 0)
                                Keranjang Kosong
                            @elseif($this->payment < $this->total)
                                Pembayaran Kurang
                            @else
                                💳 Proses Pembayaran
                            @endif
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div wire:loading wire:target="save" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-sm mx-auto">
            <div class="flex items-center space-x-4">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                <span class="text-lg font-medium text-gray-900 dark:text-white">Memproses transaksi...</span>
            </div>
        </div>
    </div>

    <style>
        /* Custom scrollbar */
        .overflow-y-auto::-webkit-scrollbar {
            width: 6px;
        }
        .overflow-y-auto::-webkit-scrollbar-track {
            background: transparent;
        }
        .overflow-y-auto::-webkit-scrollbar-thumb {
            background-color: rgba(156, 163, 175, 0.5);
            border-radius: 3px;
        }
        .overflow-y-auto::-webkit-scrollbar-thumb:hover {
            background-color: rgba(107, 114, 128, 0.7);
        }
        
        /* Dark mode scrollbar */
        .dark .overflow-y-auto::-webkit-scrollbar-thumb {
            background-color: rgba(75, 85, 99, 0.5);
        }
        .dark .overflow-y-auto::-webkit-scrollbar-thumb:hover {
            background-color: rgba(55, 65, 81, 0.7);
        }
    </style>
</x-filament-panels::page>