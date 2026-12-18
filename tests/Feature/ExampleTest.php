<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        Schema::create('reports', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('title');
            $table->string('category');
            $table->string('location');
            $table->string('status');
            $table->string('priority');
            $table->integer('upvotes');
            $table->string('report_date');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('official_notices', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('status');
            $table->date('expires_at')->nullable();
            $table->string('category');
            $table->timestamp('created_at')->nullable();
        });

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
