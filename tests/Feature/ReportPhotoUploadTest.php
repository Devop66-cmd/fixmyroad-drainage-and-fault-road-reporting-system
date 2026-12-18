<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportPhotoUploadTest extends TestCase
{
    private string $temporaryPublicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fixmyroad-public-'.bin2hex(random_bytes(6));
        mkdir($this->temporaryPublicPath, 0775, true);
        $this->app->usePublicPath($this->temporaryPublicPath);

        Schema::create('users', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('email');
            $table->string('password_hash');
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('division')->nullable();
            $table->string('street_address')->nullable();
            $table->string('account_status');
        });
        Schema::create('reports', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('title');
            $table->string('category');
            $table->text('description');
            $table->string('location');
            $table->string('area');
            $table->float('lat');
            $table->float('lng');
            $table->string('priority');
            $table->string('status');
            $table->string('reported_by');
            $table->string('reported_by_email');
            $table->string('report_date');
            $table->string('sla_deadline');
            $table->integer('upvotes');
            $table->string('before_photo')->nullable();
        });
        Schema::create('report_upvotes', function (Blueprint $table): void {
            $table->string('report_id');
            $table->string('user_id');
        });
        Schema::create('report_updates', function (Blueprint $table): void {
            $table->id();
            $table->string('report_id');
            $table->string('timestamp_label');
            $table->text('text');
            $table->string('author');
            $table->string('update_type');
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('notif_type');
            $table->string('target_role');
            $table->string('report_id')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_name');
            $table->string('actor_role');
            $table->string('action');
            $table->string('target_id')->nullable();
            $table->text('details');
            $table->string('category');
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('setting_key')->primary();
            $table->text('setting_value');
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryPublicPath);

        parent::tearDown();
    }

    public function test_report_photo_upload_succeeds_when_gd_is_unavailable(): void
    {
        $user = new User();
        $user->forceFill([
            'id' => 'photo-test-user',
            'name' => 'Photo Test Resident',
            'email' => 'photo-test@example.test',
            'role' => 'Community Member',
            'phone' => '',
            'division' => 'Kansanga (Makindye)',
            'street_address' => '',
            'account_status' => 'active',
        ]);

        $this->actingAs($user)->post('/report', [
            'title' => 'Blocked drainage photo test',
            'category' => 'Blocked Drainage',
            'priority' => 'Medium',
            'location' => 'Ggaba Road, Kansanga, Makindye',
            'description' => 'A blocked drain needs inspection by the road crew.',
            'lat' => '0.283500',
            'lng' => '32.609500',
            'photo' => UploadedFile::fake()->createWithContent(
                'fault.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jZ3cAAAAASUVORK5CYII=')
            ),
        ])->assertRedirect();

        $report = DB::table('reports')->first();

        $this->assertNotNull($report);
        $this->assertNotEmpty($report->before_photo);
        $this->assertFileExists(public_path($report->before_photo));
        if (!function_exists('imagejpeg') || !function_exists('imagedestroy') || !function_exists('imagecreatefrompng')) {
            $this->assertSame('png', pathinfo($report->before_photo, PATHINFO_EXTENSION));
        }
    }
}
