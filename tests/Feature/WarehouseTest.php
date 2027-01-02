<?php
namespace Tests\Feature;

use App\Models\{Product, Supplier, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $role): void
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'is_active' => true])->save();
        Sanctum::actingAs($u);
    }

    public function test_receive_then_price(): void
    {
        $s = Supplier::create(['name' => 'S']);
        $this->login('kepala_gudang');
        $body = ['supplier_id' => $s->id, 'name' => 'Beras', 'unit' => 'kg', 'qty' => 10, 'date' => '2027-01-01'];
        $id = $this->postJson('/api/warehouse/receipts', $body)->assertSuccessful()->json('id');
        $this->assertSame(0, Product::count());
        $this->postJson("/api/warehouse/receipts/$id/price", ['buy_price' => 100])->assertForbidden();
        $this->getJson('/api/products')->assertForbidden();

        $this->login('manager');
        $this->postJson("/api/warehouse/receipts/$id/price", ['buy_price' => 100, 'new_sell_price' => 150])->assertNoContent();
        $p = Product::first();
        $this->assertEquals(10, $p->stock);
        $this->assertEquals(100, $p->avg_cost);
        $this->postJson("/api/warehouse/receipts/$id/price", ['buy_price' => 100])->assertStatus(422);

        $nota = ['invoice_no' => 'N-1'] + $body;
        $this->login('kepala_gudang');
        $n = $this->postJson('/api/warehouse/receipts', $nota)->assertSuccessful()->json('id');
        $this->postJson('/api/warehouse/receipts', ['invoice_no' => 'n-1'] + $body)->assertStatus(422);
        $this->postJson('/api/warehouse/receipts', ['name' => 'Gula'] + $nota)->assertSuccessful();
        $this->login('manager');
        $this->postJson("/api/warehouse/receipts/$n/price", ['buy_price' => 100])->assertNoContent();
        $this->postJson('/api/stock-ins', $nota + ['buy_price' => 100])->assertStatus(422);

        $this->login('kepala_gudang');
        $this->getJson('/api/warehouse/stock')->assertJsonMissingPath('0.avg_cost')->assertJsonMissingPath('0.sell_price');
    }
}
