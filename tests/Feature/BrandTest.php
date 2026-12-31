<?php
namespace Tests\Feature;

use App\Models\{Member, Product, Supplier, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_flow(): void
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'manager', 'is_active' => true])->save();
        Sanctum::actingAs($u);
        $s = Supplier::create(['name' => 'S']);
        $in = ['supplier_id' => $s->id, 'name' => 'Beras', 'unit' => 'kg', 'qty' => 10, 'buy_price' => 10000, 'new_sell_price' => 12000, 'date' => '2026-12-31'];
        $this->postJson('/api/stock-ins', $in + ['brand' => 'A'])->assertSuccessful();
        $this->postJson('/api/stock-ins', $in + ['brand' => 'B'])->assertSuccessful();
        $this->postJson('/api/stock-ins', $in + ['brand' => ''])->assertSuccessful();
        $this->postJson('/api/stock-ins', $in + ['brand' => 'A'])->assertStatus(422);
        $this->assertSame(3, Product::count());
        $big = ['name' => 'Gula', 'brand' => '', 'qty' => 2, 'buy_price' => 12000000, 'big_unit' => ['name' => 'ton', 'factor' => 1000, 'sell_price' => 13000000]] + $in;
        $this->postJson('/api/stock-ins', $big)->assertSuccessful();
        $gula = Product::where('name', 'Gula')->first();
        $this->assertEquals(2000, $gula->stock);
        $this->assertEquals(12000, $gula->avg_cost);
        $p = Product::where('brand', 'B')->first();
        $m = Member::forceCreate(['code' => 'M1', 'nik' => '1', 'name' => 'M']);
        $sale = $this->postJson('/api/sales', ['member_id' => $m->id, 'items' => [['product_id' => $p->id, 'qty' => 2]]])->assertSuccessful();
        $this->getJson('/api/sales/'.$sale->json('id').'/receipt')->assertJsonPath('items.0.name', 'Beras B');
        $this->assertEquals(8, $p->fresh()->stock);
        $this->assertEquals(10, Product::where('brand', 'A')->first()->stock);
    }
}
