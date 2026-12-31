<?php
namespace Tests\Feature;

use App\Models\{Member, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment(): void
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'manager', 'is_active' => true])->save();
        Sanctum::actingAs($u);
        $m = Member::forceCreate(['code' => 'M1', 'name' => 'A', 'nik' => '1', 'nik_hash' => 'h']);
        $p = Product::forceCreate(['sku' => 'P1', 'name' => 'Beras', 'unit' => 'kg', 'stock' => 10, 'avg_cost' => 100, 'sell_price' => 200]);
        $body = ['member_id' => $m->id, 'paid' => 100, 'items' => [['product_id' => $p->id, 'qty' => 2]]];
        $this->postJson('/api/sales', $body)->assertStatus(422);
        $id = $this->postJson('/api/sales', $body + ['credit' => true, 'due_date' => '2027-02-01'])->assertSuccessful()->json('id');
        $this->getJson('/api/debts')->assertJsonPath('0.paid', 100);
        $this->getJson('/api/sales/today')->assertJsonPath('summary.cash', 100)->assertJsonPath('summary.debt', 300);
        $this->getJson('/api/members')->assertJsonPath('0.debt', fn ($d) => (float) $d === 300.0);
        $this->postJson("/api/sales/$id/payments", ['amount' => 301])->assertStatus(422);
        $this->postJson("/api/sales/$id/payments", ['amount' => 300])->assertNoContent();
        $this->getJson('/api/debts')->assertJsonCount(0);
        $this->getJson('/api/sales/today')->assertJsonPath('summary.cash', 100)->assertJsonPath('summary.installments', 300);
        $k = User::factory()->create();
        $k->forceFill(['role' => 'kasir', 'is_active' => true])->save();
        Sanctum::actingAs($k);
        $this->getJson('/api/sales/today')->assertJsonPath('summary.count', 0);
    }
}
