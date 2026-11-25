<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // School-wide settings shown on invoices (name, logo, phone, KHR rate, footer note)
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insert(array_map(fn ($key, $value) => [
            'key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now,
        ], array_keys($defaults = [
            'school_name' => 'School Management System',
            'school_name_kh' => null,
            'school_phone' => null,
            'school_email' => null,
            'school_address' => null,
            'school_logo' => null,
            'exchange_rate' => '4100',
            'invoice_note' => 'ការបង់ប្រាក់រួច មិនអាចដកវិញបានទេ។',
            'invoice_note_en' => 'Payments are not refundable.',
        ]), $defaults));

        // Gap-free counters for student codes and invoice numbers (row-locked when incremented)
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->string('name', 50)->primary();
            $table->unsignedBigInteger('last_value')->default(0);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('auditable_type', 100)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('description', 255)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('settings');
    }
};
