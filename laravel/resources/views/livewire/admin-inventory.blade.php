<section>
    <div class="page-heading"><h1>Inventory</h1><a class="button secondary" href="{{ route('admin.pos') }}">Open register</a></div>
    @if (session('inventory-status')) <p class="status" role="status">{{ session('inventory-status') }}</p> @endif

    <div class="workout-grid">
        <section class="panel">
            <h2>{{ $productId ? 'Edit product' : 'Add product' }}</h2>
            <form wire:submit="save" class="fields">
                @foreach (['name' => 'Product name', 'sku' => 'SKU', 'price' => 'Price ('.$currency.')'] as $field => $label)
                    <label>{{ $label }}
                        <input wire:model="{{ $field }}" @if ($field === 'price') inputmode="decimal" @endif required>
                        @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                @endforeach
                <label>{{ $productId ? 'Stock adjustment' : 'Opening stock' }}
                    <input type="number" wire:model="quantity" step="1" required>
                    @if ($productId) <small>Enter a positive value to add stock or a negative value to remove stock.</small> @endif
                    @error('quantity') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label class="check-field"><input type="checkbox" wire:model="active"> Available in the register</label>
                <div class="entry-actions">
                    <button type="submit">Save product</button>
                    @if ($productId) <button type="button" class="secondary" wire:click="clearForm">Cancel</button> @endif
                </div>
            </form>
        </section>

        <section class="panel table-wrap">
            <h2>Product catalog</h2>
            <label>Search <input type="search" wire:model.live.debounce.300ms="search" placeholder="Name or SKU"></label>
            <table>
                <thead><tr><th scope="col">Product</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Availability</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr wire:key="inventory-{{ $product->id }}">
                            <td><strong>{{ $product->name }}</strong><br><small>{{ $product->sku }}</small></td>
                            <td>{{ $currency }} {{ number_format($product->price_cents / 100, 2) }}</td>
                            <td>{{ $product->stock }}</td>
                            <td>{{ $product->active ? 'Active' : 'Inactive' }}</td>
                            <td><button type="button" class="secondary" wire:click="editProduct({{ $product->id }})" aria-label="Edit {{ $product->name }}">Edit</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No products match this search.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $products->links('components.pagination') }}
        </section>
    </div>
</section>
