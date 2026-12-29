<?php

namespace App\Modules\Import\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Export data order biMBA Shop: kolom sama dengan tabel di halaman Data Order. */
class BimbashopOrdersExport implements FromQuery, WithHeadings, WithMapping, WithColumnWidths
{
    public function __construct(private $query)
    {
    }

    /** [judul, field, tipe] - tipe: text, tgl, num, nama, status */
    private static function kolom(): array
    {
        return [
            ['Order ID', 'order_id', 'text'], ['Waktu Import', 'created_at', 'tgl'], ['Order Date', 'order_date', 'tgl'],
            ['Item SKU', 'item_sku', 'text'], ['Item Name', 'item_name', 'text'], ['Item Price', 'item_price', 'num'],
            ['Qty', 'item_qty', 'num'], ['Status', 'status', 'status'], ['Order Total', 'order_total', 'num'],
            ['Ship Total', 'ship_total', 'num'], ['Berat (gr)', 'order_weight', 'num'], ['Discount', 'discount_total', 'num'],
            ['Refunded', 'refunded_total', 'num'], ['Payment Method', 'payment_method', 'text'],
            ['Partial Pay Wallet ID', 'partial_pay_wallet_id', 'text'], ['Billing Name', 'billing', 'nama'],
            ['Billing Company', 'billing_company', 'text'], ['Billing Address 1', 'billing_address_1', 'text'],
            ['Billing Address 2', 'billing_address_2', 'text'], ['Billing City', 'billing_city', 'text'],
            ['Billing State', 'billing_state', 'text'], ['Billing Postcode', 'billing_postcode', 'text'],
            ['Billing Country', 'billing_country', 'text'], ['Billing Phone', 'billing_phone', 'text'],
            ['Billing Email', 'billing_email', 'text'], ['Shipping Name', 'shipping', 'nama'],
            ['Shipping Company', 'shipping_company', 'text'], ['Shipping Address 1', 'shipping_address_1', 'text'],
            ['Shipping Address 2', 'shipping_address_2', 'text'], ['Shipping City', 'shipping_city', 'text'],
            ['Shipping State', 'shipping_state', 'text'], ['Shipping Postcode', 'shipping_postcode', 'text'],
            ['Shipping Country', 'shipping_country', 'text'], ['Shipping Phone', 'shipping_phone', 'text'],
            ['Shipping Method', 'shipping_method', 'text'], ['Bank', 'bank', 'text'],
            ['Customer Roles', 'customer_roles', 'text'], ['Dokan Vendor', 'dokan_vendor_name', 'text'],
        ];
    }

    /** Lebar kolom tetap (autosize terlalu berat untuk data banyak). */
    public function columnWidths(): array
    {
        $lebar = [];
        foreach (self::kolom() as $i => $k) {
            $huruf = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $lebar[$huruf] = match ($k[1]) {
                'item_name' => 45,
                'billing_address_1', 'billing_address_2', 'shipping_address_1', 'shipping_address_2', 'billing_email' => 32,
                'created_at', 'order_date' => 17,
                default => 16,
            };
        }
        return $lebar;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return array_map(fn ($k) => $k[0], self::kolom());
    }

    public function map($o): array
    {
        return array_map(function ($k) use ($o) {
            [, $f, $tipe] = $k;
            if ($tipe === 'nama') {
                return trim(($o->{$f . '_first_name'} ?? '') . ' ' . ($o->{$f . '_last_name'} ?? ''));
            }
            $v = $o->{$f};
            if ($tipe === 'tgl') {
                return $v ? \Carbon\Carbon::parse($v)->format('d/m/Y H:i') : null;
            }
            if ($tipe === 'num') {
                return $v === null || $v === '' ? 0 : (float) $v;
            }
            if ($tipe === 'status' && blank($v)) {
                return 'Pending';
            }
            return $v === null ? null : (string) $v;
        }, self::kolom());
    }
}
