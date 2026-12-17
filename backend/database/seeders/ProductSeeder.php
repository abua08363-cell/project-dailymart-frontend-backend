<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['code' => 'PRD-001', 'name' => 'Beras Premium 5 Kg', 'price' => 75000.00, 'expired_date' => '2027-06-30', 'supplier_name' => 'PT Sumber Pangan'],
            ['code' => 'PRD-002', 'name' => 'Minyak Goreng 2L', 'price' => 36000.00, 'expired_date' => '2027-08-15', 'supplier_name' => 'CV Sawit Makmur'],
            ['code' => 'PRD-003', 'name' => 'Gula Pasir 1 Kg', 'price' => 17500.00, 'expired_date' => null, 'supplier_name' => 'PT Manis Sejahtera'],
            ['code' => 'PRD-004', 'name' => 'Kopi Bubuk Arabika 250g', 'price' => 45000.00, 'expired_date' => '2027-05-20', 'supplier_name' => 'Roastery Nusantara'],
            ['code' => 'PRD-005', 'name' => 'Teh Celup Kotak', 'price' => 12000.00, 'expired_date' => '2027-10-01', 'supplier_name' => 'PT Agro Teh'],
            ['code' => 'PRD-006', 'name' => 'Susu UHT Full Cream 1L', 'price' => 19500.00, 'expired_date' => '2027-02-28', 'supplier_name' => 'PT Dairy Prima'],
            ['code' => 'PRD-007', 'name' => 'Tepung Terigu 1 Kg', 'price' => 13000.00, 'expired_date' => '2027-07-10', 'supplier_name' => 'CV Bogasari Mitra'],
            ['code' => 'PRD-008', 'name' => 'Sabun Cuci Piring 750ml', 'price' => 15000.00, 'expired_date' => null, 'supplier_name' => 'PT Bersih Jaya'],
            ['code' => 'PRD-009', 'name' => 'Kecap Manis Botol 520ml', 'price' => 22000.00, 'expired_date' => '2027-09-12', 'supplier_name' => 'PT Rasa Indonesia'],
            ['code' => 'PRD-010', 'name' => 'Mie Instan Dus (40 pcs)', 'price' => 112000.00, 'expired_date' => '2027-04-18', 'supplier_name' => 'PT Indofood Mitra'],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
