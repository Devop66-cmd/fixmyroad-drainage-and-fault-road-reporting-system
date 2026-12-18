<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('reports', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('title')->nullable();
            $table->string('category')->nullable();
            $table->string('location')->nullable();
            $table->string('status')->nullable();
            $table->string('priority')->nullable();
            $table->integer('upvotes')->default(0);
            $table->string('report_date')->nullable();
            $table->string('reported_by_email')->nullable();
            $table->string('reported_by')->nullable();
            $table->string('assigned_officer')->nullable();
            $table->integer('feedback_rating')->nullable();
            $table->string('sla_deadline')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('report_upvotes', function (Blueprint $table): void {
            $table->string('report_id');
            $table->string('user_id');
        });
        Schema::create('official_notices', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('status');
            $table->date('expires_at')->nullable();
            $table->string('category');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('target_role');
            $table->string('title');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('maintenance_tasks', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('title');
            $table->string('status');
            $table->date('next_due_date');
            $table->string('assigned_officer')->nullable();
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('setting_key')->primary();
            $table->text('setting_value');
        });
    }

    public function test_supervisor_dashboard_uses_community_scope_without_my_reports_link(): void
    {
        $user = $this->userWithRole('Supervisor');

        $this->actingAs($user)
            ->get('/dashboard?scope=mine')
            ->assertOk()
            ->assertSee('href="/dashboard?scope=all"', false)
            ->assertDontSee('href="/dashboard?scope=mine"', false);
    }

    public function test_local_council_keeps_parish_feed_and_my_reports_links(): void
    {
        $this->actingAs($this->userWithRole('Local Council'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('href="/dashboard?scope=parish"', false)
            ->assertSee('href="/dashboard?scope=mine"', false);
    }

    public function test_supervisor_profile_hides_community_hero_standing(): void
    {
        $this->actingAs($this->userWithRole('Supervisor'))
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('Kansanga Community Hero Standing');
    }

    public function test_supervisor_can_save_sla_settings(): void
    {
        $this->actingAs($this->userWithRole('Supervisor'))
            ->post('/admin', [
                'action' => 'save_sla_settings',
                'return_tab' => 'sla',
                'sla_urgent_days' => '2',
                'sla_high_days' => '4',
                'sla_medium_days' => '8',
                'sla_low_days' => '15',
            ])
            ->assertRedirect('/admin?tab=sla')
            ->assertSessionHas('status', 'SLA response policy saved.');

        $this->assertSame('2', DB::table('settings')->where('setting_key', 'sla_urgent_days')->value('setting_value'));
    }

    public function test_page_moderator_cannot_save_sla_settings(): void
    {
        $this->actingAs($this->userWithRole('Page Moderator'))
            ->post('/admin', [
                'action' => 'save_sla_settings',
                'return_tab' => 'sla',
                'sla_urgent_days' => '2',
            ])
            ->assertRedirect('/admin?tab=sla')
            ->assertSessionHas('error', 'Your role cannot perform that action.');

        $this->assertDatabaseMissing('settings', ['setting_key' => 'sla_urgent_days']);
    }

    public function test_supervisor_field_view_uses_all_crews_empty_state(): void
    {
        $this->actingAs($this->userWithRole('Supervisor'))
            ->get('/field')
            ->assertOk()
            ->assertSee('No active work orders are available.')
            ->assertSee('No open maintenance cycles are available.');
    }

    public function test_map_hides_mark_all_read_when_there_are_no_unread_alerts(): void
    {
        $this->actingAs($this->userWithRole('Community Member'))
            ->get('/map')
            ->assertOk()
            ->assertDontSee('Mark all read');
    }

    public function test_map_shows_mark_all_read_when_an_unread_alert_exists(): void
    {
        DB::table('notifications')->insert([
            'target_role' => 'All',
            'title' => 'Test alert',
            'is_read' => 0,
        ]);

        $this->actingAs($this->userWithRole('Community Member'))
            ->get('/map')
            ->assertOk()
            ->assertSee('Mark all read');
    }

    private function userWithRole(string $role): User
    {
        $user = new User();
        $user->setAttribute('id', 'test-'.strtolower(str_replace(' ', '-', $role)));
        $user->setAttribute('name', 'Test User');
        $user->setAttribute('email', 'test@example.test');
        $user->setAttribute('role', $role);
        $user->setAttribute('phone', '');
        $user->setAttribute('division', '');
        $user->setAttribute('street_address', '');

        return $user;
    }
}
