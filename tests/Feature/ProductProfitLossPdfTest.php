<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductProfitLossPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_profit_loss_pdf_is_streamed_inline(): void
    {
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail();
        $product = Product::query()->firstOrFail();

        $response = $this->actingAs($user)->get(route('decora.print.product.profit-loss', $product));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename=laba-rugi-'.$product->code.'.pdf');
    }

    public function test_profit_loss_pdf_requires_login(): void
    {
        $product = Product::query()->firstOrFail();

        $this->get(route('decora.print.product.profit-loss', $product))->assertRedirect();
    }
}
