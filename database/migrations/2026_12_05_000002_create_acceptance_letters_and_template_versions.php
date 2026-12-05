<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_template_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->json('unknown_placeholders');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('acceptance_letters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('number', 100)->nullable()->unique();
            $table->date('letter_date')->nullable();
            $table->string('draft_path');
            $table->string('final_path')->nullable();
            $table->boolean('is_draft_stale')->default(false);
            $table->foreignId('template_version')->nullable()->constrained('letter_template_versions')->restrictOnDelete();
            $table->timestamp('generated_at');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        foreach ($this->settings() as $name => $description) {
            DB::table('settings')->insertOrIgnore(compact('name', 'description') + ['value' => null, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acceptance_letters');
        Schema::dropIfExists('letter_template_versions');
        DB::table('settings')->whereIn('name', array_keys($this->settings()))->delete();
    }

    private function settings(): array
    {
        return [
            'letter_signer_name' => 'Nama penanda tangan surat penerimaan',
            'letter_signer_rank' => 'Pangkat penanda tangan surat penerimaan',
            'letter_signer_nip' => 'NIP penanda tangan surat penerimaan',
            'letter_contact_name' => 'Nama narahubung surat penerimaan',
            'letter_contact_phone' => 'Telepon narahubung surat penerimaan',
            'letter_template_path' => 'Lokasi privat template surat penerimaan aktif',
        ];
    }
};
