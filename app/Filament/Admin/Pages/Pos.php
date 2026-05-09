<?php

namespace App\Filament\Admin\Pages;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Pos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'POS';

    protected static ?string $title = 'Point of Sale';

    protected string $view = 'filament.admin.pages.pos';

    public $selectedCategory = null;

    public $cart = [];

    public ?array $data = [];

    public function mount(): void
    {
        $this->selectedCategory = Category::first()?->id;
        $this->form->fill();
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

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('customerName')
                        ->label('Customer Name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('customerPhone')
                        ->label('Phone Number')
                        ->required()
                        ->maxLength(255)
                        ->tel(),
                    Select::make('tableId')
                        ->label('Table')
                        ->options(
                            Table::where('is_active', true)
                                ->orderBy('number')
                                ->get()
                                ->mapWithKeys(fn (Table $table) => [$table->id => "Table {$table->number}"])
                                ->toArray()
                        )
                        ->searchable()
                        ->required(),
                    Textarea::make('notes')
                        ->label('Notes (Optional)')
                        ->placeholder('Any special requests...')
                        ->rows(2),
                ])
                    ->statePath('data'),
            ]);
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

    public function placeOrder(array $cartItems): void
    {
        if (empty($cartItems)) {
            Notification::make()
                ->title('Cart is empty')
                ->body('Please add items to the cart before placing an order.')
                ->danger()
                ->send();

            return;
        }

        try {
            $this->form->getState();
            $totalAmount = collect($cartItems)->sum('subtotal');

            DB::transaction(function () use ($totalAmount, $cartItems) {
                $order = Order::create([
                    'table_id' => $this->data['tableId'],
                    'customer_name' => $this->data['customerName'],
                    'customer_phone' => $this->data['customerPhone'],
                    'total_amount' => $totalAmount,
                    'status' => 'pending',
                    'notes' => $this->data['notes'] ?? '',
                ]);

                foreach ($cartItems as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $item['menu_item_id'],
                        'quantity' => $item['quantity'],
                        'price_at_time' => $item['price'],
                        'subtotal' => $item['subtotal'],
                    ]);
                }

                $this->form->fill();

                Notification::make()
                    ->title('Order placed successfully!')
                    ->body('Order #'.$order->id.' has been created.')
                    ->success()
                    ->send();
            });
        } catch (ValidationException $e) {
            return;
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
