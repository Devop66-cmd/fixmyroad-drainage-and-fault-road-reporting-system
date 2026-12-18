<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('division')->nullable();
            $table->string('street_address')->nullable();
            $table->string('account_status');
            $table->string('blocked_reason')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_name');
            $table->string('actor_role');
            $table->string('action');
            $table->string('target_id')->nullable();
            $table->text('details');
            $table->string('category');
            $table->timestamps();
        });
        Schema::create('password_resets', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
            $table->string('token_hash');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
        });
    }

    public function test_registration_creates_an_authenticated_user_with_its_generated_id(): void
    {
        $this->post('/register', [
            'name' => 'Browser Test Resident',
            'email' => 'register-flow@example.test',
            'password' => 'InitialPass2026',
            'phone' => '555-0101',
            'street_address' => 'Test Street',
        ])->assertRedirect('/dashboard');

        $user = User::query()->where('email', 'register-flow@example.test')->first();

        $this->assertNotNull($user);
        $this->assertStringStartsWith('usr-', $user->id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_recovery_resets_the_account_password(): void
    {
        DB::table('users')->insert([
            'id' => 'usr-reset-test',
            'name' => 'Reset Test Resident',
            'email' => 'reset-flow@example.test',
            'password_hash' => Hash::make('BeforeReset2026'),
            'phone' => '',
            'role' => 'Community Member',
            'division' => 'Kansanga (Makindye)',
            'street_address' => '',
            'account_status' => 'active',
        ]);

        $this->from('/forgot')->post('/forgot', ['email' => 'reset-flow@example.test'])
            ->assertRedirect('/forgot')
            ->assertSessionHas('reset_url');

        $resetUrl = session('reset_url');
        parse_str((string) parse_url($resetUrl, PHP_URL_QUERY), $query);

        $this->post('/reset', [
            'token' => $query['token'],
            'password' => 'AfterReset2026',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check(
            'AfterReset2026',
            (string) User::query()->where('email', 'reset-flow@example.test')->value('password_hash')
        ));
        $this->assertNotNull(DB::table('password_resets')->whereNotNull('used_at')->first());
    }
}
