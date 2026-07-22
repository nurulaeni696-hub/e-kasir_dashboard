<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SelfCheckoutController extends Controller
{
    /**
     * Tampilkan halaman self-checkout kiosk untuk customer.
     */
    public function index()
    {
        return view('self-checkout.index');
    }

    /**
     * Lookup produk berdasarkan barcode (AJAX).
     */
    public function lookup(Request $request)
    {
        $barcode = trim($request->query('barcode', ''));

        if (empty($barcode)) {
            return response()->json(['success' => false, 'message' => 'Barcode tidak boleh kosong.']);
        }

        $product = Product::where('barcode', $barcode)->first();

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan untuk barcode: ' . $barcode]);
        }

        if ($product->stok <= 0) {
            return response()->json(['success' => false, 'message' => 'Stok produk "' . $product->nama . '" habis.']);
        }

        return response()->json([
            'success' => true,
            'product' => [
                'id'        => $product->id,
                'nama'      => $product->nama,
                'harga'     => (float) $product->harga,
                'stok'      => $product->stok,
                'gambar_url' => $product->gambar ? Storage::url($product->gambar) : null,
                'barcode'   => $product->barcode,
            ],
        ]);
    }

    /**
     * Proses pembayaran self-checkout (AJAX POST).
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'cart'           => 'required|array|min:1',
            'cart.*.id'      => 'required|integer|exists:products,id',
            'cart.*.jumlah'  => 'required|integer|min:1',
            'cart.*.harga'   => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,qris',
        ]);

        DB::beginTransaction();
        try {
            $cartItems   = $request->input('cart');
            $totalAmount = collect($cartItems)->sum(fn($i) => $i['harga'] * $i['jumlah']);

            $transaction = Transaction::create([
                'total_amount'    => $totalAmount,
                'pembayaran'      => $request->input('payment_method'),
                'status'          => 'paid',
                'keterangan'      => 'Self-checkout',
            ]);

            foreach ($cartItems as $item) {
                $product = Product::lockForUpdate()->find($item['id']);

                if (!$product) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Produk ID ' . $item['id'] . ' tidak ditemukan.']);
                }

                $qty = (int) $item['jumlah'];

                if ($product->stok < $qty) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Stok "' . $product->nama . '" tidak cukup. Tersisa: ' . $product->stok,
                    ]);
                }

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $product->id,
                    'product_name'   => $product->nama,
                    'quantity'       => $qty,
                    'price'          => $product->harga,
                    'subtotal'       => $product->harga * $qty,
                ]);

                $product->stok -= $qty;
                $product->save();
            }

            DB::commit();

            return response()->json([
                'success'        => true,
                'transaction_id' => $transaction->id,
                'total_amount'   => $totalAmount,
                'message'        => 'Transaksi berhasil.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }
}
