<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // التعريفة الجمركية: رمز النظام المنسق (HS) ونسب الرسوم
        Schema::create('hs_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();          // مثال: 8703.23
            $table->string('description');                  // وصف البند بالعربي
            $table->string('unit', 20)->default('وحدة');    // وحدة القياس
            $table->decimal('duty_rate', 5, 2)->default(0);   // الرسم الجمركي %
            $table->decimal('excise_rate', 5, 2)->default(0); // رسم الإنتاج (الضريبة الانتقائية) %
            $table->decimal('vat_rate', 5, 2)->default(17);   // القيمة المضافة %
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // المستوردون / المصدّرون
        Schema::create('importers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id', 30)->unique();           // الرقم الضريبي
            $table->string('commercial_register', 30)->nullable(); // السجل التجاري
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        // المخلّصون الجمركيون المرخّصون
        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('license_no', 30)->unique();
            $table->date('license_expiry');
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        // البيان الجمركي
        Schema::create('declarations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();     // IM-2026-000001
            $table->string('type', 10);                 // import | export
            $table->foreignId('importer_id')->constrained()->restrictOnDelete();
            $table->foreignId('broker_id')->nullable()->constrained()->nullOnDelete();
            $table->string('port');                     // منفذ الدخول/الخروج
            $table->string('origin_country');           // بلد المنشأ
            $table->string('transport_mode', 10);       // sea | air | land
            $table->string('bill_of_lading')->nullable(); // رقم البوليصة
            $table->string('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 14, 4);    // سعر الصرف مقابل الجنيه
            $table->string('status', 15)->default('draft');
            $table->decimal('customs_value', 18, 2)->default(0); // القيمة الجمركية بالجنيه
            $table->decimal('duty_total', 18, 2)->default(0);
            $table->decimal('excise_total', 18, 2)->default(0);
            $table->decimal('vat_total', 18, 2)->default(0);
            $table->decimal('service_fee', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        // أصناف البيان
        Schema::create('declaration_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hs_code_id')->constrained()->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 14, 3);
            $table->decimal('value_foreign', 18, 2);   // القيمة (CIF) بالعملة الأجنبية
            $table->decimal('customs_value', 18, 2)->default(0); // بالجنيه
            // نسخ النسب وقت التقدير حتى لا يتغير البيان لو تغيّرت التعريفة لاحقاً
            $table->decimal('duty_rate', 5, 2)->default(0);
            $table->decimal('excise_rate', 5, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->decimal('duty', 18, 2)->default(0);
            $table->decimal('excise', 18, 2)->default(0);
            $table->decimal('vat', 18, 2)->default(0);
            $table->timestamps();
        });

        // المدفوعات والإيصالات
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->constrained()->restrictOnDelete();
            $table->string('receipt_no', 30)->unique();  // RC-2026-000001
            $table->decimal('amount', 18, 2);
            $table->string('method', 15);                // cash | bank | electronic
            $table->string('reference')->nullable();     // رقم الحوالة/العملية
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('declaration_items');
        Schema::dropIfExists('declarations');
        Schema::dropIfExists('brokers');
        Schema::dropIfExists('importers');
        Schema::dropIfExists('hs_codes');
    }
};
