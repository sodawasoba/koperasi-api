<?php

namespace App\Support;

use App\Models\GoodsReceipt;
use App\Models\StockIn;
use Illuminate\Validation\ValidationException;

// Satu nota boleh berisi banyak barang, tapi barang yang sama tidak boleh dicatat dua kali
class SupplierInvoice
{
    public static function ensureNew(?string $invoice, int $supplier, string $name, string $brand): void
    {
        if (! $invoice) {
            return;
        }
        $number = mb_strtolower($invoice);
        $match = fn ($q) => $q->whereRaw('lower(name) = ?', [mb_strtolower($name)])->whereRaw('lower(brand) = ?', [mb_strtolower($brand)]);
        $same = fn ($q) => $q->where('supplier_id', $supplier)->whereRaw('lower(invoice_no) = ?', [$number]);

        $used = $same(StockIn::query())->whereHas('product', $match)->exists()
            || $match($same(GoodsReceipt::query())->where('status', 'menunggu'))->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'invoice_no' => "Barang ini sudah dicatat dengan nota $invoice dari supplier tersebut.",
            ]);
        }
    }
}
