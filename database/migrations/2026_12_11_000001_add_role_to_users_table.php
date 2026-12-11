<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // الحساب الجديد افتراضياً: مدخل بيانات، غير مفعّل حتى يفعّله المدير
            $table->string('role')->default('clerk')->after('password');
            $table->boolean('is_active')->default(false)->after('role');
        });

        // الحسابات الموجودة قبل هذا التعديل (حساب المدير) تبقى مديراً مفعّلاً
        DB::table('users')->update(['role' => 'admin', 'is_active' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
