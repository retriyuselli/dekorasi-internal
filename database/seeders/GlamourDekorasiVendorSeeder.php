<?php

namespace Database\Seeders;

use App\Enums\VendorCategory;
use App\Models\Company;
use App\Models\Unit;
use App\Models\Vendor;
use App\Models\VendorItem;
use Illuminate\Database\Seeder;

class GlamourDekorasiVendorSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('email', 'admin@dekorasi.local')->firstOrFail();

        $vendor = Vendor::query()->updateOrCreate(
            ['company_id' => $company->id, 'email' => 'fitria@gmail.com'],
            [
                'name' => 'Glamour Dekorasi',
                'category' => VendorCategory::Rental,
                'contact_person' => 'Fitri',
                'phone' => '0813',
            ],
        );

        $unitId = Unit::query()->where('symbol', 'paket')->value('id');

        $items = [
            ['Pelaminan dan panggung', 15000000, 25000000],
            ['Bunga segar', 10000000, 17000000],
            ['Bunga artificial', 4000000, 8000000],
            ['Ceiling decoration', 8000000, 13000000],
            ['Entrance gate', 4000000, 7000000],
            ['Photobooth', 3000000, 5000000],
            ['Wedding aisle & mini garden', 4000000, 7000000],
            ['Lighting dekorasi', 5000000, 8000000],
            ['Meja dan perlengkapan akad', 2000000, 4000000],
            ['Karpet dan aksesori', 2000000, 4000000],
            ['Tenaga kerja produksi', 6000000, 9000000],
            ['Transportasi dan logistik', 3000000, 5000000],
            ['Desain dan konsep dekorasi', 2000000, 4000000],
            ['Biaya tidak terduga', 2000000, 4000000],
            ['Biaya produksi / revisi', 3000000, 5000000],
            ['Operasional bongkar pasang', 2500000, 4000000],
            ['Gaji team', 4000000, 6000000],
            ['Transport / akomodasi', 2000000, 3000000],
        ];

        foreach ($items as [$name, $cost, $sell]) {
            VendorItem::query()->updateOrCreate(
                ['vendor_id' => $vendor->id, 'name' => $name],
                [
                    'company_id' => $company->id,
                    'unit_id' => $unitId,
                    'cost_price' => $cost,
                    'sell_price' => $sell,
                    'quantity' => 1,
                ],
            );
        }
    }
}
