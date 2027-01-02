<?php
namespace Tests\Feature;

use App\Models\{AllocationType, Branch, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AllocationTypeTest extends TestCase
{
    use RefreshDatabase;

    private function manager(int $branch): void
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'manager', 'is_active' => true, 'branch_id' => $branch])->save();
        Sanctum::actingAs($u);
    }

    public function test_custom_types_per_branch(): void
    {
        $this->seed(\Database\Seeders\AllocationTypeSeeder::class);
        $b = Branch::create(['code' => 'B', 'name' => 'B', 'cooperative_id' => 1])->id;
        $this->manager(1);
        $id = $this->postJson('/api/allocation-types', ['name' => 'Dana sosial'])->assertSuccessful()->json('id');
        $this->postJson('/api/allocation-types', ['name' => 'dana sosial'])->assertStatus(422);
        $this->getJson('/api/allocation-types')->assertJsonCount(4);
        $first = AllocationType::whereNull('branch_id')->value('id');
        $this->putJson("/api/allocation-types/$first", ['name' => 'X'])->assertNotFound();
        $this->putJson("/api/allocation-types/$id", ['name' => 'Dana sosial', 'is_active' => false])->assertSuccessful();

        $this->manager($b);
        $this->getJson('/api/allocation-types')->assertJsonCount(3);
        $this->putJson("/api/allocation-types/$id", ['name' => 'Y'])->assertNotFound();
    }
}
