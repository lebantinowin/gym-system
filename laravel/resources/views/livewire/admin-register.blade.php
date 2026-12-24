<section>
    <div class="page-heading"><h1>Point of Sale</h1><a class="button secondary" href="{{ route('admin.pos.inventory') }}">Manage inventory</a></div>

    <div class="pos-grid">
        <section class="panel">
            <h2>Products</h2>
            <label>Find a product <input type="search" wire:model.live.debounce.300ms="search" placeholder="Name or SKU"></label>
            <div class="product-grid">
                @forelse ($products as $product)
                    <article class="product-card" wire:key="product-{{ $product->id }}">
                        <h3>{{ $product->name }}</h3>
                        <p>{{ $product->sku }} · {{ $product->stock }} available</p>
                        <div class="workout-row">
                            <strong>{{ $currency }} {{ number_format($product->price_cents / 100, 2) }}</strong>
                            <button type="button" class="secondary" wire:click="add({{ $product->id }})" @disabled($product->stock === 0) aria-label="Add {{ $product->name }}">Add</button>
                        </div>
                    </article>
                @empty
                    <p>No active products match your search.</p>
                @endforelse
            </div>
            {{ $products->links('components.pagination') }}
        </section>

        <section class="panel">
            <div class="workout-row"><h2>Current sale</h2><button type="button" class="secondary" wire:click="resetCart">New cart</button></div>
            @error('cart') <p class="error" role="alert">{{ $message }}</p> @enderror
            <ul class="workout-list">
                @forelse ($cart as $id => $line)
                    <li wire:key="cart-{{ $id }}">
                        <div class="workout-row">
                            <strong>{{ $line['name'] }}</strong>
                            <span>{{ $currency }} {{ number_format($line['price'] * $line['quantity'] / 100, 2) }}</span>
                        </div>
                        <div class="entry-actions quantity-control">
                            <button class="secondary" type="button" wire:click="decrease({{ $id }})" aria-label="Decrease quantity of {{ $line['name'] }}">−</button>
                            <span>{{ $line['quantity'] }}</span>
                            <button class="secondary" type="button" wire:click="add({{ $id }})" aria-label="Increase quantity of {{ $line['name'] }}">+</button>
                            <button class="secondary" type="button" wire:click="remove({{ $id }})" aria-label="Remove {{ $line['name'] }}">Remove</button>
                        </div>
                    </li>
                @empty
                    <li>Cart is empty.</li>
                @endforelse
            </ul>

            <form wire:submit="checkout" class="fields checkout-form">
                <label>Member email (optional)
                    <input type="email" wire:model="memberEmail" maxlength="255" placeholder="Leave blank for a walk-in sale">
                    @error('memberEmail') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Payment method
                    <select wire:model="method">
                        @foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                    @error('method') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="sale-total"><span>Total</span><strong>{{ $currency }} {{ number_format($total / 100, 2) }}</strong></div>
                <button type="submit" @disabled($cart === [])>Record sale and open receipt</button>
            </form>
        </section>
    </div>

    <section class="panel table-wrap section-gap">
        <h2>Sale history</h2>
        <table>
            <thead><tr><th scope="col">Receipt</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Total</th></tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale->id }}">
                        <td><a href="{{ route('admin.pos.receipt', $sale) }}">#{{ $sale->id }}</a></td>
                        <td>{{ $sale->created_at->format('M j, Y H:i') }}</td>
                        <td>{{ $sale->customer_name ?? 'Walk-in' }}</td>
                        <td>{{ $sale->currency }} {{ number_format($sale->total_cents / 100, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No sales recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $sales->links('components.pagination') }}
    </section>
</section>
