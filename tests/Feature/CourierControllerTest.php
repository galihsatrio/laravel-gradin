<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Courier;

class CourierControllerTest extends TestCase
{
   use RefreshDatabase;

   public function test_can_list_couriers_with_pagination()
   {
      Courier::factory()->count(16)->create();

      $response = $this->getJson('/api/couriers');

      $response->assertStatus(200)
         ->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total'])
         ->assertJsonCount(15, 'data');
   }

   public function test_can_search_couriers_by_name()
   {
      Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
      Courier::factory()->create(['name' => 'Budi Sudarsono']);
      Courier::factory()->create(['name' => 'Agus Joko']);

      $response = $this->getJson('/api/couriers?search=budi agung');

      $response->assertStatus(200)
         ->assertJsonCount(1, 'data')
         ->assertJsonFragment(['name' => 'Budiono Hadi Agung']);
   }

   public function test_can_filter_couriers_by_level()
   {
      Courier::factory()->create(['level' => 1]);
      Courier::factory()->create(['level' => 2]);
      Courier::factory()->create(['level' => 3]);
      Courier::factory()->create(['level' => 4]);

      $response = $this->getJson('/api/couriers?level=2,3');

      $response->assertStatus(200)
         ->assertJsonCount(2, 'data');
   }

   public function test_can_sort_couriers_by_created_at()
   {
      $old_courier = Courier::factory()->create(['name' => 'Zebra', 'created_at' => now()->subDays(2)]);
      $new_courier = Courier::factory()->create(['name' => 'Alpha', 'created_at' => now()]);

      // Default sort (by name asc) -> Alpha should be first
      $response1 = $this->getJson('/api/couriers');
      $response1->assertJsonPath('data.0.name', 'Alpha');

      // Override sort (by created_at asc) -> Zebra should be first
      $response2 = $this->getJson('/api/couriers?sort_by=created_at');
      $response2->assertJsonPath('data.0.name', 'Zebra');
   }

   public function test_can_create_courier()
   {
      $payload = [
         'name' => 'John Doe',
         'phone_number' => '1234567890',
         'level' => 3,
      ];

      $response = $this->postJson('/api/couriers', $payload);

      $response->assertStatus(201)
         ->assertJsonFragment(['name' => 'John Doe']);

      $this->assertDatabaseHas('couriers', ['name' => 'John Doe']);
   }

   public function test_create_validates_level_bounds()
   {
      $payload = [
         'name' => 'John Doe',
         'level' => 6, // Invalid level
      ];

      $response = $this->postJson('/api/couriers', $payload);

      $response->assertStatus(422)
         ->assertJsonValidationErrors(['level']);
   }

   public function test_can_show_courier()
   {
      $courier = Courier::factory()->create();

      $response = $this->getJson('/api/couriers/' . $courier->id);

      $response->assertStatus(200)
         ->assertJsonFragment(['id' => $courier->id, 'name' => $courier->name]);
   }

   public function test_can_update_courier()
   {
      $courier = Courier::factory()->create(['name' => 'Old Name']);

      $payload = ['name' => 'New Name'];

      $response = $this->putJson('/api/couriers/' . $courier->id, $payload);

      $response->assertStatus(200)
         ->assertJsonFragment(['name' => 'New Name']);

      $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'New Name']);
   }

   public function test_can_delete_courier()
   {
      $courier = Courier::factory()->create();

      $response = $this->deleteJson('/api/couriers/' . $courier->id);

      $response->assertStatus(204);

      $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);
   }
}
