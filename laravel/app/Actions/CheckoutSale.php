<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutSale
{
    public function handle(string $token, User $cashier, ?User $member, string $method, string $currency, array $cart): Sale
    {
        try {
            return DB::transaction(function () use ($token, $cashier, $member, $method, $currency, $cart): Sale {
                $sale = Sale::create([
                    'checkout_token' => $token, 'cashier_id' => $cashier->id, 'member_id' => $member?->id,
                    'cashier_name' => $cashier->name, 'customer_name' => $member?->name, 'payment_method' => $method,
                    'currency' => $currency, 'total_cents' => 0,
                ]);

                if ($currency !== SiteSetting::current()->currency) {
                    throw ValidationException::withMessages(['cart' => 'The checkout currency changed. Start a new cart.']);
                }

                $products = Product::query()->whereKey(array_keys($cart))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $total = 0;

                foreach ($cart as $id => $line) {
                    $product = $products->get($id);
                    if (! $product || ! $product->active || $product->stock < $line['quantity']) {
                        throw ValidationException::withMessages(['cart' => 'Stock changed for '.($product?->name ?? 'an item').'. Review the cart.']);
                    }
                    if ($product->price_cents !== $line['price']) {
                        throw ValidationException::withMessages(['cart' => 'The price changed for '.$product->name.'. Remove it and add it again.']);
                    }

                    $sale->items()->create([
                        'product_id' => $product->id, 'sku' => $product->sku, 'name' => $product->name,
                        'unit_price_cents' => $product->price_cents, 'quantity' => $line['quantity'],
                    ]);
                    $product->decrement('stock', $line['quantity']);
                    $total += $product->price_cents * $line['quantity'];
                }

                $sale->update(['total_cents' => $total]);

                return $sale;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            return Sale::query()->where('checkout_token', $token)->first() ?? throw $exception;
        }
    }
}
