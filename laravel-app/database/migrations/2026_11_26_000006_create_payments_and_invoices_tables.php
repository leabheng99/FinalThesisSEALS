<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Financial records. Nothing here is ever edited or deleted: a mistake is corrected by VOIDING
     * the payment (its invoice is voided with it) and a returned amount is a separate REFUND row.
     * Foreign keys to users are RESTRICT so the person who received money can never disappear.
     */
    public function up(): void
    {
        // One enrollment -> many payments (instalments) and refunds
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('type', ['payment', 'refund'])->default('payment');
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['cash', 'bank_transfer', 'mobile_banking', 'card', 'other']);
            $table->string('reference_no', 100)->nullable()->index();
            // Balance of the enrollment immediately before / after this transaction
            $table->decimal('balance_before', 12, 2);
            $table->decimal('balance_after', 12, 2);
            // Client-generated key: re-sending the same request (double click, retry) never pays twice
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->enum('status', ['completed', 'voided'])->default('completed');
            $table->string('reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['enrollment_id', 'status']);
            $table->index(['type', 'status', 'payment_date']);
        });

        // One payment -> one invoice (receipt). payment_id is UNIQUE.
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->unique();
            $table->foreignId('payment_id')->unique()->constrained('payments')->restrictOnDelete()->cascadeOnUpdate();
            // Issuing branch (used for filtering; the invoice keeps it even if the class is moved later)
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('issue_date');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('previous_balance', 12, 2);
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('balance_due', 12, 2);
            $table->string('currency', 3)->default('USD');
            // KHR per 1 USD at the time of issue
            $table->decimal('exchange_rate', 12, 2);
            // Student / class / branch details as printed at issue time (later edits do not change history)
            $table->json('snapshot');
            $table->enum('status', ['issued', 'void'])->default('issued')->index();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();

            $table->index('issue_date');
        });

        // One invoice -> one or more lines
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('description', 255);
            $table->unsignedSmallInteger('quantity');
            $table->string('unit_label', 20)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_totals_check CHECK (
                total = subtotal - discount_amount AND balance_due = previous_balance - amount_paid AND amount_paid > 0)');
            DB::statement('ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_amount_check CHECK (amount >= 0 AND quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payments');
    }
};
