<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\ExpenseReport;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_access_routes_expenses_and_visits_index(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member]);

        $this->actingAs($member)->get(route('routes.index'))->assertOk();
        $this->actingAs($member)->get(route('expenses.index'))->assertOk();
        $this->actingAs($member)->get(route('visits.index'))->assertOk();
    }

    public function test_member_sees_others_expense_on_index_but_cannot_edit(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member]);
        $admin = User::factory()->admin()->create(['name' => 'Admin Criador']);
        $report = ExpenseReport::factory()->for($admin)->create(['collaborator' => 'Despesa do admin']);

        $this->actingAs($member)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Despesa do admin', false)
            ->assertSee('Admin Criador', false)
            ->assertDontSee('Editar', false);

        $this->actingAs($member)
            ->get(route('expenses.edit', $report))
            ->assertForbidden();
    }

    public function test_member_cannot_access_admin_modules(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member]);

        $this->actingAs($member)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($member)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($member)->get(route('visits.create'))->assertForbidden();
    }

    public function test_member_can_view_visit_and_add_comment(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member, 'name' => 'Membro Teste']);
        $customer = Customer::factory()->create(['code' => 'MB-001', 'trade_name' => 'Loja Membro']);

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => User::factory()->admin()->create()->id,
            'visited_at' => now(),
            'status' => \App\Enums\VisitStatus::Visited,
            'notes' => 'Nota inicial',
        ]);

        $this->actingAs($member)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('MB-001', false)
            ->assertDontSee('CNPJ', false);

        $this->actingAs($member)
            ->patch(route('visits.comment', $visit), ['comment' => 'Comentário do membro'])
            ->assertRedirect(route('visits.show', $visit));

        $visit->refresh();
        $this->assertStringContainsString('Comentário do membro', (string) $visit->notes);
        $this->assertStringContainsString('Membro Teste', (string) $visit->notes);
    }

    public function test_admin_can_manage_users_via_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('settings.users.store'), [
                'name' => 'Novo Membro',
                'email' => 'novo@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::Member->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'novo@example.com',
            'role' => UserRole::Member->value,
        ]);
    }

    public function test_user_can_update_profile_email_and_password(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'antes@example.com',
            'password' => Hash::make('senha-antiga'),
        ]);

        $this->actingAs($user)
            ->patch(route('settings.update'), [
                'name' => $user->name,
                'email' => 'depois@example.com',
                'current_password' => 'senha-antiga',
                'password' => 'nova-senha-forte',
                'password_confirmation' => 'nova-senha-forte',
                'preferred_navigator' => $user->preferred_navigator->value,
                'default_radius_km' => 5,
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('depois@example.com', $user->email);
        $this->assertTrue(Hash::check('nova-senha-forte', $user->password));
    }

    public function test_login_redirects_member_to_routes(): void
    {
        User::factory()->create([
            'email' => 'membro@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Member,
        ]);

        $this->post(route('login.store'), [
            'email' => 'membro@example.com',
            'password' => 'password',
        ])->assertRedirect(route('routes.index'));
    }
}