<?php

namespace App\Http\Controllers;

use App\Models\Persediaan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = session()->get('customer_cart', []);
        $storedSelection = session()->get('customer_checkout_selection');
        $selectedIds = is_array($storedSelection)
            ? array_values(array_intersect(array_keys($cart), $storedSelection))
            : array_keys($cart);
        $selectedLookup = array_fill_keys($selectedIds, true);

        $products = Persediaan::query()
            ->whereIn('id_persediaan', array_keys($cart))
            ->get()
            ->keyBy('id_persediaan');

        $items = [];
        $selectedTotal = 0;

        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);

            if (!$product) {
                continue;
            }

            $subtotal = (float) $product->harga_jual
                * (float) $quantity;

            $selected = isset($selectedLookup[$id]);
            if ($selected) {
                $selectedTotal += $subtotal;
            }

            $items[] = [
                'product' => $product,
                'quantity' => (float) $quantity,
                'subtotal' => $subtotal,
                'selected' => $selected,
            ];
        }

        return view('customer.cart.index', compact(
            'items',
            'selectedIds',
            'selectedTotal'
        ));
    }

    public function selectForCheckout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected_items' => ['sometimes', 'array'],
            'selected_items.*' => ['required', 'string', 'max:10', 'distinct'],
        ]);
        $selectedItems = $validated['selected_items'] ?? [];

        if ($selectedItems === []) {
            session()->put('customer_checkout_selection', []);

            return back()->with('error', 'Pilih setidaknya satu barang untuk checkout.');
        }

        $cart = session()->get('customer_cart', []);
        $selectedCart = array_intersect_key($cart, array_fill_keys($selectedItems, true));

        if (count($selectedCart) !== count($selectedItems)) {
            throw ValidationException::withMessages([
                'selected_items' => 'Sebagian barang tidak lagi tersedia di keranjang. Periksa pilihanmu.',
            ]);
        }

        session()->put('customer_checkout_selection', array_keys($selectedCart));

        return redirect()->route('customer.checkout');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_persediaan' => ['required', 'string'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
        ], [
            'jumlah.required' => 'Wajib diisi!',
            'jumlah.numeric' => 'Stok tidak mencukupi',
            'jumlah.gt' => 'Stok tidak mencukupi',
        ]);

        $product = Persediaan::query()
            ->where('id_persediaan', $validated['id_persediaan'])
            ->whereNotNull('harga_jual')
            ->where('harga_jual', '>', 0)
            ->firstOrFail();

        $quantity = (float) $validated['jumlah'];

        if ($quantity > (float) $product->stok) {
            return back()->withErrors(['jumlah' => 'Stok tidak mencukupi'])->withInput();
        }

        $cart = session()->get('customer_cart', []);

        $oldQuantity = (float) (
            $cart[$product->id_persediaan] ?? 0
        );

        $newQuantity = $oldQuantity + $quantity;

        if ($newQuantity > (float) $product->stok) {
            return back()->withErrors(['jumlah' => 'Stok tidak mencukupi'])->withInput();
        }

        $cart[$product->id_persediaan] = $newQuantity;

        session()->put('customer_cart', $cart);
        session()->forget('customer_checkout_selection');

        return redirect()
            ->route('customer.cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(
        Request $request,
        string $id_persediaan
    ): RedirectResponse {
        $validated = $request->validate([
            'jumlah' => ['nullable', 'numeric', 'gt:0'],
            'step' => ['nullable', 'in:-1,1'],
        ], [
            'jumlah.required' => 'Wajib diisi!',
            'jumlah.numeric' => 'Stok tidak mencukupi',
            'jumlah.gt' => 'Stok tidak mencukupi',
        ]);

        $cart = session()->get('customer_cart', []);

        if (!array_key_exists($id_persediaan, $cart)) {
            return back()->with(
                'error',
                'Produk tidak ditemukan di keranjang.'
            );
        }

        if (isset($validated['step'])) {
            $quantity = max(
                0.001,
                round((float) $cart[$id_persediaan] + (int) $validated['step'], 3)
            );
        } elseif (isset($validated['jumlah'])) {
            $quantity = (float) $validated['jumlah'];
        } else {
            throw ValidationException::withMessages([
                'jumlah' => blank($request->input('jumlah'))
                    ? 'Wajib diisi!'
                    : 'Stok tidak mencukupi',
            ]);
        }

        $product = Persediaan::query()
            ->where('id_persediaan', $id_persediaan)
            ->firstOrFail();

        if ($product->harga_jual === null || (float) $product->harga_jual <= 0) {
            return back()->with('error', 'Harga produk ini belum tersedia. Hapus produk dari keranjang.');
        }

        if ($quantity > (float) $product->stok) {
            return back()->withErrors(['jumlah' => 'Stok tidak mencukupi'])->withInput();
        }

        $cart[$id_persediaan] = $quantity;

        session()->put('customer_cart', $cart);

        return back()->with(
            'success',
            'Jumlah produk berhasil diperbarui.'
        );
    }

    public function remove(string $id_persediaan): RedirectResponse
    {
        $cart = session()->get('customer_cart', []);

        unset($cart[$id_persediaan]);

        session()->put('customer_cart', $cart);
        $selection = session()->get('customer_checkout_selection');
        if (is_array($selection)) {
            session()->put(
                'customer_checkout_selection',
                array_values(array_diff($selection, [$id_persediaan]))
            );
        }

        return back()->with(
            'success',
            'Produk berhasil dihapus dari keranjang.'
        );
    }

    public function clear(): RedirectResponse
    {
        session()->forget('customer_cart');
        session()->forget('customer_checkout_selection');

        return redirect()
            ->route('customer.cart.index')
            ->with('success', 'Keranjang berhasil dikosongkan.');
    }
}
