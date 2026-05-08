<?php

namespace App\Filament\Admin\Pages;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class Pos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'POS';

    protected static ?string $title = 'Point of Sale';

    protected string $view = 'filament.admin.pages.pos';

    public $selectedCategory = null;

    public $cart = [];

    public $customerName = '';

    public $customerPhone = '';

    public $tableId = '';

    public $notes = '';

    public function mount(): void
    {
        $this->selectedCategory = Category::first()?->id;
    }

    public function getCategoriesProperty()
    {
        return Category::orderBy('sort_order')->get();
    }

    public function getMenuItemsProperty()
    {
        $query = MenuItem::where('is_available', true)
            ->with('category');

        if ($this->selectedCategory) {
            $query->where('category_id', $this->selectedCategory);
        }

        return $query->orderBy('sort_order')->get();
    }

    public function getTablesProperty()
    {
        return Table::where('is_active', true)->orderBy('number')->get();
    }

    public function getCartTotalProperty(): int
    {
        return collect($this->cart)->sum('subtotal');
    }

    public function addToCart(int $menuItemId): void
    {
        $menuItem = MenuItem::findOrFail($menuItemId);

        if (isset($this->cart[$menuItemId])) {
            $this->cart[$menuItemId]['quantity']++;
            $this->cart[$menuItemId]['subtotal'] = $this->cart[$menuItemId]['quantity'] * $menuItem->price;
        } else {
            $this->cart[$menuItemId] = [
                'menu_item_id' => $menuItemId,
                'name' => $menuItem->name,
                'price' => $menuItem->price,
                'quantity' => 1,
                'subtotal' => $menuItem->price,
            ];
        }
    }

    public function removeFromCart(int $menuItemId): void
    {
        unset($this->cart[$menuItemId]);
    }

    public function updateQuantity(int $menuItemId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->removeFromCart($menuItemId);

            return;
        }

        if (isset($this->cart[$menuItemId])) {
            $this->cart[$menuItemId]['quantity'] = $quantity;
            $this->cart[$menuItemId]['subtotal'] = $quantity * $this->cart[$menuItemId]['price'];
        }
    }

    public function selectCategory(int $categoryId): void
    {
        $this->selectedCategory = $categoryId;
    }

    public function placeOrder(): void
    {
        $this->validate([
            'customerName' => 'required|string|max:255',
            'customerPhone' => 'required|string|max:255',
            'tableId' => 'required|exists:tables,id',
            'cart' => 'required|array|min:1',
        ]);

        try {
            $totalAmount = collect($this->cart)->sum('subtotal');

            DB::transaction(function () use ($totalAmount) {
                $order = Order::create([
                    'table_id' => $this->tableId,
                    'customer_name' => $this->customerName,
                    'customer_phone' => $this->customerPhone,
                    'total_amount' => $totalAmount,
                    'status' => 'pending',
                    'notes' => $this->notes,
                ]);

                foreach ($this->cart as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $item['menu_item_id'],
                        'quantity' => $item['quantity'],
                        'price_at_time' => $item['price'],
                        'subtotal' => $item['subtotal'],
                    ]);
                }

                $this->cart = [];
                $this->customerName = '';
                $this->customerPhone = '';
                $this->tableId = '';
                $this->notes = '';

                Notification::make()
                    ->title('Order placed successfully!')
                    ->body('Order #'.$order->id.' has been created.')
                    ->success()
                    ->send();
            });
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error placing order')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function formatPrice(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
