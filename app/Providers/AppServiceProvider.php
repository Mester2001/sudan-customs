<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // صلاحيات المدير: اعتماد التقدير، الرفض، الإفراج، تسجيل الدفعات، التعريفة، المستخدمون
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // الاستضافة تنهي HTTPS أمام التطبيق وتمرّر HTTP عادياً، فنفرض https في الروابط
        // حتى لا يحظر المتصفح ملفات التصميم (محتوى مختلط)
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // وضع العرض التجريبي على Vercel: نظام الملفات للقراءة فقط عدا /tmp،
        // فتُنشأ قاعدة SQLite مؤقتة في /tmp وتُعبّأ بالبيانات التجريبية عند أول طلب.
        // تنبيه: هذه البيانات تُمسح عند إعادة تشغيل الخادم، وليست مناسبة للاستخدام الفعلي.
        if (env('VERCEL_DEMO')) {
            URL::forceScheme('https');

            $db = config('database.connections.sqlite.database');
            if (! file_exists($db)) {
                touch($db);
                Artisan::call('migrate', ['--force' => true, '--seed' => true]);
            }
        }
    }
}
