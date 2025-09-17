<?php

namespace App\Filament\Kasir\Pages;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Validation\ValidationException;

class Kasir extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static string $view = 'filament.kasir.pages.kasir';
    protected static ?string $title = 'Kasir';

    public $items = [];
    public $total = 0;
    public $payment = 0;
    public $change = 0;
    public $notes = '';
    public $searchProduct = '';
    public $selectedCategory = 'all';

    protected $listeners = ['refreshComponent' => '$refresh'];

    public function mount(): void
    {
        $this->form->fill();
        $this->calculateTotal();
    }

    protected function getFormSchema(): array
    {
        return [
            Repeater::make('items')
                ->schema([
                    Hidden::make('product_name'),
                    Select::make('product_id')
                        ->label('Produk')
                        ->options(fn () => Product::where('stok', '>', 0)->pluck('nama_produk', 'id'))
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $product = Product::find($state);
                            if ($product) {
                                $set('price', $product->harga_jual);
                                $set('product_name', $product->nama_produk);
                                $set('max_stock', $product->stok);
                                $set('total_item', 1 * $product->harga_jual);
                                $this->calculateTotal();
                            }
                        })
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => 
                            Product::where('nama_produk', 'like', "%{$search}%")
                                ->where('stok', '>', 0)
                                ->pluck('nama_produk', 'id')
                        )
                        ->getOptionLabelUsing(fn ($value) => Product::find($value)?->nama_produk),
                    
                    TextInput::make('quantity')
                        ->label('Jumlah')
                        ->numeric()
                        ->default(1)
                        ->required()
                        ->minValue(1)
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            $productId = $get('product_id');
                            $product = Product::find($productId);
                            
                            if ($product && $state > $product->stok) {
                                $set('quantity', $product->stok);
                                Notification::make()
                                    ->warning()
                                    ->title('Stok tidak mencukupi')
                                    ->body("Maksimal stok untuk {$product->nama_produk}: {$product->stok}")
                                    ->send();
                                $state = $product->stok;
                            }
                            
                            $price = $get('price') ?? 0;
                            $set('total_item', $state * $price);
                            $this->calculateTotal();
                        }),

                    TextInput::make('price')
                        ->label('Harga')
                        ->numeric()
                        ->disabled()
                        ->prefix('Rp')
                        ->formatStateUsing(fn ($state) => number_format($state, 0, ',', '.')),

                    TextInput::make('total_item')
                        ->label('Subtotal')
                        ->numeric()
                        ->disabled()
                        ->prefix('Rp')
                        ->formatStateUsing(fn ($state) => number_format($state, 0, ',', '.')),
                    
                    Hidden::make('max_stock'),
                ])
                ->createItemButtonLabel('+ Tambah Produk')
                ->deleteAction(fn ($action) => $action->after(fn () => $this->calculateTotal()))
                ->addAction(fn ($action) => $action->after(fn () => $this->calculateTotal()))
                ->columns(4)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['product_name'] ?? 'Produk Baru')
                ->afterStateUpdated(fn () => $this->calculateTotal()),
        ];
    }

    public function addItem($productId): void
    {
        $product = Product::find($productId);
        
        if (!$product) {
            Notification::make()
                ->danger()
                ->title('Produk tidak ditemukan')
                ->send();
            return;
        }

        if ($product->stok <= 0) {
            Notification::make()
                ->warning()
                ->title('Stok habis')
                ->body("Produk {$product->nama_produk} sedang tidak tersedia")
                ->send();
            return;
        }

        // Cek apakah produk sudah ada di keranjang
        $existingIndex = collect($this->items)->search(function ($item) use ($productId) {
            return isset($item['product_id']) && $item['product_id'] == $productId;
        });

        if ($existingIndex !== false) {
            // Tambah quantity jika produk sudah ada
            $currentQuantity = $this->items[$existingIndex]['quantity'] ?? 0;
            if ($currentQuantity < $product->stok) {
                $this->items[$existingIndex]['quantity'] = $currentQuantity + 1;
                $this->items[$existingIndex]['total_item'] = $this->items[$existingIndex]['quantity'] * $product->harga_jual;
            } else {
                Notification::make()
                    ->warning()
                    ->title('Stok tidak mencukupi')
                    ->body("Maksimal stok untuk {$product->nama_produk}: {$product->stok}")
                    ->send();
                return;
            }
        } else {
            // Tambah produk baru ke keranjang
            $this->items[] = [
                'product_id' => $product->id,
                'product_name' => $product->nama_produk,
                'quantity' => 1,
                'price' => $product->harga_jual,
                'total_item' => $product->harga_jual,
                'max_stock' => $product->stok,
            ];
        }

        $this->calculateTotal();
        $this->form->fill(['items' => $this->items]);
        
        Notification::make()
            ->success()
            ->title('Produk ditambahkan')
            ->body("{$product->nama_produk} berhasil ditambahkan ke keranjang")
            ->send();
    }

    public function removeItem($index): void
    {
        if (isset($this->items[$index])) {
            $productName = $this->items[$index]['product_name'];
            unset($this->items[$index]);
            $this->items = array_values($this->items); // Re-index array
            $this->calculateTotal();
            $this->form->fill(['items' => $this->items]);
            
            Notification::make()
                ->success()
                ->title('Produk dihapus')
                ->body("{$productName} dihapus dari keranjang")
                ->send();
        }
    }

    public function clearCart(): void
    {
        $this->items = [];
        $this->calculateTotal();
        $this->form->fill(['items' => []]);
        
        Notification::make()
            ->success()
            ->title('Keranjang dikosongkan')
            ->send();
    }

    public function calculateTotal(): void
    {
        $this->total = collect($this->items)->sum('total_item');
        $this->change = max(0, $this->payment - $this->total);
    }

    public function updatedPayment(): void
    {
        $this->change = max(0, $this->payment - $this->total);
    }

    public function getProducts()
    {
        $query = Product::where('stok', '>', 0);

        if ($this->searchProduct) {
            $query->where('nama_produk', 'like', '%' . $this->searchProduct . '%')
                  ->orWhere('kode_produk', 'like', '%' . $this->searchProduct . '%');
        }

        if ($this->selectedCategory !== 'all') {
            $query->where('kategori', $this->selectedCategory);
        }

        return $query->get();
    }

    public function getCategories()
    {
        return [
            'all' => 'Semua Kategori',
            'makanan' => 'Makanan',
            'minuman' => 'Minuman',
            'snack' => 'Snack',
        ];
    }

    public function save(): void
    {
        // Validasi keranjang tidak kosong
        if (empty($this->items)) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang belanja kosong. Silakan tambahkan produk terlebih dahulu.'
            ]);
        }

        // Validasi pembayaran
        if ($this->payment < $this->total) {
            throw ValidationException::withMessages([
                'payment' => 'Jumlah pembayaran tidak mencukupi.'
            ]);
        }

        // Validasi stok
        foreach ($this->items as $item) {
            $product = Product::find($item['product_id']);
            if (!$product || $product->stok < $item['quantity']) {
                throw ValidationException::withMessages([
                    'items' => "Stok tidak mencukupi untuk produk: {$item['product_name']}"
                ]);
            }
        }

        DB::beginTransaction();
        
        try {
            // Buat transaksi
            $transaction = Transaction::create([
                'total_amount' => $this->total,
                'payment_amount' => $this->payment,
                'change_amount' => $this->change,
                'notes' => $this->notes,
                'transaction_date' => now(),
            ]);

            // Simpan detail transaksi dan update stok
            foreach ($this->items as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'total_price' => $item['total_item'],
                ]);

                // Update stok produk
                Product::where('id', $item['product_id'])
                    ->decrement('stok', $item['quantity']);
            }

            DB::commit();

            // Reset form
            $this->reset(['items', 'total', 'payment', 'change', 'notes']);
            $this->form->fill();

            Notification::make()
                ->success()
                ->title('Transaksi Berhasil!')
                ->body("Transaksi #{$transaction->id} berhasil diproses")
                ->persistent()
                ->send();

        } catch (\Exception $e) {
            DB::rollback();
            
            Notification::make()
                ->danger()
                ->title('Transaksi Gagal!')
                ->body('Terjadi kesalahan saat memproses transaksi: ' . $e->getMessage())
                ->persistent()
                ->send();
        }
    }

    public function getPaymentShortcuts()
    {
        $shortcuts = [];
        $baseAmounts = [10000, 20000, 50000, 100000];
        
        foreach ($baseAmounts as $amount) {
            if ($amount >= $this->total) {
                $shortcuts[] = $amount;
            }
        }
        
        // Tambahkan pembayaran pas
        if ($this->total > 0) {
            array_unshift($shortcuts, $this->total);
        }
        
        return array_slice($shortcuts, 0, 4); // Maksimal 4 shortcut
    }

    public function setPayment($amount): void
    {
        $this->payment = $amount;
        $this->updatedPayment();
    }
}