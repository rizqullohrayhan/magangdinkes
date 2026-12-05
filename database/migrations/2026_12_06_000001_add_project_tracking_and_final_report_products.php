<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->string('tracking_url', 2048)->nullable());

        Schema::create('task_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('label')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('final_report_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 10);
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('sort_order');
            $table->softDeletes();
            $table->timestamps();
            $table->index(['placement_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_report_products');
        Schema::dropIfExists('task_links');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('tracking_url'));
    }
};
