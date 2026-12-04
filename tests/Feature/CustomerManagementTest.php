<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->admin()->create();
    }

    public function test_customer_crud_flow(): void
    {
        $this->actingAs($this->user)
            ->get(route('customers.create'))
            ->assertOk();

        $response = $this->actingAs($this->user)->post(route('customers.store'), [
            'code' => '42',
            'trade_name' => 'Loja Teste',
            'legal_name' => 'Loja Teste LTDA',
            'status' => CustomerStatus::Active->value,
            'visit_status' => VisitStatus::Pending->value,
            'latitude' => -23.55,
            'longitude' => -46.63,
        ]);

        $customer = Customer::query()->where('code', '42')->first();
        $this->assertNotNull($customer);

        $response->assertRedirect(route('customers.show', $customer));

        $this->actingAs($this->user)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Loja Teste');

        $this->actingAs($this->user)
            ->put(route('customers.update', $customer), [
                'code' => '42',
                'trade_name' => 'Loja Teste Atualizada',
                'legal_name' => 'Loja Teste LTDA',
                'status' => CustomerStatus::Active->value,
                'visit_status' => VisitStatus::Pending->value,
                'latitude' => -23.55,
                'longitude' => -46.63,
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->assertSame('Loja Teste Atualizada', $customer->fresh()->trade_name);

        $this->actingAs($this->user)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertNull($customer->fresh());
    }

    public function test_duplicate_code_is_rejected(): void
    {
        Customer::factory()->create(['code' => 'ABC123']);

        $this->actingAs($this->user)
            ->from(route('customers.create'))
            ->post(route('customers.store'), [
                'code' => 'ABC123',
                'trade_name' => 'Outro',
                'status' => CustomerStatus::Active->value,
                'visit_status' => VisitStatus::Pending->value,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_search_returns_matching_customer(): void
    {
        Customer::factory()->create(['trade_name' => 'Alpha Comércio']);
        Customer::factory()->create(['trade_name' => 'Beta Serviços']);

        $this->actingAs($this->user)
            ->get(route('customers.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Comércio')
            ->assertDontSee('Beta Serviços');
    }
}