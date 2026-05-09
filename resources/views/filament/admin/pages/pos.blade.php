<x-filament-panels::page>
    <div
        x-data="{
            cart: {},
            addToCart(id, name, price) {
                if (this.cart[id]) {
                    this.cart[id].quantity++
                    this.cart[id].subtotal = this.cart[id].quantity * price
                } else {
                    this.cart[id] = {
                        menu_item_id: id,
                        name: name,
                        price: price,
                        quantity: 1,
                        subtotal: price,
                    }
                }
            },
            updateQuantity(id, qty) {
                if (qty <= 0) {
                    delete this.cart[id]
                    return
                }
                if (this.cart[id]) {
                    this.cart[id].quantity = qty
                    this.cart[id].subtotal = qty * this.cart[id].price
                }
            },
            removeFromCart(id) {
                delete this.cart[id]
            },
            get cartTotal() {
                return Object.values(this.cart).reduce((sum, item) => sum + item.subtotal, 0)
            },
            formatPrice(amount) {
                return 'Rp ' + amount.toLocaleString('id-ID')
            },
        }"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6"
    >
        {{-- Menu Items Section --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Category Tabs --}}
            <div class="flex flex-wrap gap-2">
                @foreach($this->categories as $category)
                    <button
                        wire:click="selectCategory({{ $category->id }})"
                        class="px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-200 {{ $selectedCategory == $category->id ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            {{-- Menu Items Grid --}}
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                @foreach($this->menuItems as $item)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow duration-200">
                        @if($item->image)
                            <img src="{{ Storage::url($item->image) }}" alt="{{ $item->name }}" class="w-full h-40 object-cover">
                        @else
                            <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
                                <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        @endif
                        
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-900 mb-1">{{ $item->name }}</h3>
                            <p class="text-sm text-gray-500 mb-1 line-clamp-2">{{ $item->description }}</p>

                            <p class="text-lg font-bold text-primary-600 mb-3">{{ $this->formatPrice($item->price) }}</p>

                            <div class="flex items-center gap-2">
                                <button
                                    @click="updateQuantity({{ $item->id }}, (cart[{{ $item->id }}]?.quantity || 0) - 1)"
                                    :disabled="!(cart[{{ $item->id }}]?.quantity || 0)"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
                                >
                                    -
                                </button>
                                <span
                                    class="w-8 text-center font-medium"
                                    x-text="cart[{{ $item->id }}]?.quantity || 0"
                                ></span>
                                <button
                                    @click="addToCart({{ $item->id }}, '{{ $item->name }}', {{ $item->price }})"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary-600 text-white hover:bg-primary-700 transition-colors"
                                >
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Cart Section --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Order Details</h2>

                {{-- Cart Items --}}
                <div class="space-y-3 mb-6 max-h-96 overflow-y-auto">
                    <template x-for="(item, id) in cart" :key="id">
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex-1">
                                <p class="font-medium text-gray-900" x-text="item.name"></p>
                                <p class="text-sm text-gray-500" x-text="formatPrice(item.price)"></p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    @click="updateQuantity(id, item.quantity - 1)"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors"
                                >
                                    -
                                </button>

                                <span class="w-8 text-center font-medium" x-text="item.quantity"></span>

                                <button
                                    @click="updateQuantity(id, item.quantity + 1)"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors"
                                >
                                    +
                                </button>

                                <button
                                    @click="removeFromCart(id)"
                                    class="ml-2 text-red-500 hover:text-red-700 transition-colors"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                    <p x-show="Object.keys(cart).length === 0" class="text-gray-500 text-center py-4">No items added yet</p>
                </div>

                {{-- Customer Form --}}
                <div class="mb-6">
                    {{ $this->form }}
                </div>

                {{-- Total and Place Order --}}
                <div class="border-t border-gray-200 pt-4">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-lg font-bold text-gray-900">Total</span>
                        <span class="text-2xl font-bold text-primary-600" x-text="formatPrice(cartTotal)"></span>
                    </div>

                    <button
                        @click="$wire.placeOrder(cart).then(() => { cart = {} })"
                        wire:loading.attr="disabled"
                        class="w-full py-3 bg-primary-600 text-white font-bold rounded-lg hover:bg-primary-700 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span wire:loading.remove>Place Order</span>
                        <span wire:loading>Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
