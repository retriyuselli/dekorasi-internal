<?php

namespace Tests\Feature;

use App\Filament\Resources\NotaDinas\Pages\CreateNotaDinas;
use App\Filament\Resources\Vendors\Pages\EditVendor;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VendorBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_bank_information_is_saved_and_account_number_must_be_numeric(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@dekorasi.local')->firstOrFail());
        $vendor = Vendor::query()->firstOrFail();

        Livewire::test(EditVendor::class, ['record' => $vendor->getRouteKey()])
            ->fillForm(['account_number' => 'abc'])
            ->call('save')
            ->assertHasFormErrors(['account_number' => 'regex'])
            ->fillForm(['bank_name' => 'BCA', 'account_number' => '123 456 7890', 'account_holder' => 'PT Tenda Jaya'])
            ->call('save')
            ->assertHasNoFormErrors();

        $vendor->refresh();

        $form = Livewire::test(CreateNotaDinas::class);
        $row = array_key_first($form->get('data.details'));
        $form->set("data.details.$row.vendor_id", $vendor->id)
            ->assertSet("data.details.$row.bank_name", 'BCA')
            ->assertSet("data.details.$row.account_number", '123 456 7890')
            ->assertSet("data.details.$row.account_name", 'PT Tenda Jaya');
        $this->assertSame(['BCA', '123 456 7890', 'PT Tenda Jaya'], [$vendor->bank_name, $vendor->account_number, $vendor->account_holder]);
    }
}
