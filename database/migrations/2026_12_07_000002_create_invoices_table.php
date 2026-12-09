<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // فاتورة الرسوم: تُصدر عند اعتماد تقدير البيان، وتحمل نسخة ثابتة من تفصيل الرسوم وقت الإصدار
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // INV-2026-000001
            $table->foreignId('declaration_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('importer_id')->constrained()->restrictOnDelete();
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('customs_value', 18, 2);
            $table->decimal('duty', 18, 2);
            $table->decimal('excise', 18, 2);
            $table->decimal('vat', 18, 2);
            $table->decimal('service_fee', 18, 2);
            $table->decimal('total', 18, 2);
            $table->decimal('paid', 18, 2)->default(0);
            $table->string('status', 10)->default('unpaid'); // unpaid | partial | paid | cancelled
            $table->string('cancel_reason')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('declaration_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::dropIfExists('invoices');
    }
};
