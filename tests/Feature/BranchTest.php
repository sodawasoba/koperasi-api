<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?int $branch = null): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'is_active' => true, 'branch_id' => $role === 'super_admin' ? null : ($branch ?? 1)])->save();

        return $u;
    }

    public function test_isolation(): void
    {
        Sanctum::actingAs($this->user('super_admin'));
        $coop = $this->postJson('/api/cooperatives', ['name' => 'Koperasi B'])->assertSuccessful()->json('id');
        $this->assertDatabaseHas('branches', ['cooperative_id' => $coop, 'name' => 'Pusat']);
        $b = $this->postJson('/api/branches', ['cooperative_id' => $coop, 'code' => 'B', 'name' => 'Cabang B'])->assertSuccessful()->json('id');
        $this->postJson('/api/suppliers', ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/products', ['X-Branch-Id' => 1])->assertForbidden();
        $new = ['name' => 'Mgr', 'email' => 'mgr@x.id', 'password' => 'password123', 'role' => 'manager', 'is_active' => true];
        $this->postJson('/api/users', $new)->assertStatus(422);
        $this->postJson('/api/users', ['role' => 'kasir', 'branch_id' => $b] + $new)->assertStatus(422);
        $this->postJson('/api/users', $new + ['branch_id' => $b])->assertSuccessful();
        $this->getJson('/api/users')->assertJsonCount(1);

        $a = $this->user('manager');
        $m = $this->user('manager', $b);

        Sanctum::actingAs($a);
        $s = $this->postJson('/api/suppliers', ['name' => 'S'])->json('id');
        $in = ['supplier_id' => $s, 'name' => 'Beras', 'unit' => 'kg', 'qty' => 5, 'buy_price' => 100, 'new_sell_price' => 200, 'date' => '2026-12-31'];
        $this->postJson('/api/stock-ins', $in)->assertSuccessful();
        $member = $this->postJson('/api/members', ['name' => 'A', 'nik' => '1234567890123456'])->json('id');
        $product = \App\Models\Product::first()->id;
        $sale = $this->postJson('/api/sales', ['member_id' => $member, 'items' => [['product_id' => $product, 'qty' => 1]]])->json('id');
        $this->getJson('/api/branches')->assertForbidden();

        Sanctum::actingAs($m);
        $this->getJson('/api/products', ['X-Branch-Id' => 1])->assertJsonCount(0, 'products');
        $this->getJson("/api/suppliers/$s")->assertNotFound();
        $this->getJson("/api/sales/$sale/receipt")->assertNotFound();
        $this->getJson("/api/members/$member/sales")->assertNotFound();
        $this->postJson('/api/stock-ins', $in)->assertStatus(422);
        $this->postJson('/api/sales', ['member_id' => $member, 'items' => [['product_id' => $product, 'qty' => 1]]])->assertStatus(422);
        $this->putJson("/api/users/$a->id", ['name' => 'x', 'email' => 'x@x.id', 'role' => 'kasir', 'is_active' => true])->assertNotFound();
        $this->postJson('/api/members', ['name' => 'A', 'nik' => '1234567890123456'])->assertSuccessful();
    }
}
