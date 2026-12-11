<?php

namespace Database\Seeders;

use App\Models\Broker;
use App\Models\Declaration;
use App\Models\HsCode;
use App\Models\Importer;
use App\Models\User;
use App\Services\DutyCalculator;
use App\Services\InvoiceService;
use App\Services\NumberGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية للعرض فقط. نسب التعريفة والأسماء والأرقام وهمية
 * ويجب استبدالها بالتعريفة الرسمية قبل أي استخدام فعلي.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create(['name' => 'مدير النظام', 'email' => 'admin@customs.test', 'password' => Hash::make(env('ADMIN_PASSWORD', 'password'))]);
        $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();

        $codes = collect([
            ['1001.99', 'قمح', 'طن', 0, 0, 0],
            ['1701.99', 'سكر مكرر', 'طن', 10, 0, 17],
            ['1507.90', 'زيوت طعام نباتية', 'طن', 10, 0, 17],
            ['3004.90', 'أدوية بشرية', 'كرتونة', 0, 0, 0],
            ['8703.23', 'سيارات ركاب (1500-3000 سي سي)', 'سيارة', 40, 20, 17],
            ['8704.21', 'شاحنات نقل بضائع', 'شاحنة', 25, 0, 17],
            ['8517.13', 'هواتف ذكية', 'جهاز', 25, 10, 17],
            ['8471.30', 'حواسيب محمولة', 'جهاز', 10, 0, 17],
            ['2402.20', 'سجائر', 'كرتونة', 40, 100, 17],
            ['6109.10', 'ملابس قطنية', 'قطعة', 40, 0, 17],
            ['8501.31', 'محركات كهربائية ومولدات صغيرة', 'وحدة', 10, 0, 17],
            ['3102.10', 'أسمدة زراعية (يوريا)', 'طن', 0, 0, 0],
        ])->mapWithKeys(fn ($c) => [$c[0] => HsCode::create([
            'code' => $c[0], 'description' => $c[1], 'unit' => $c[2],
            'duty_rate' => $c[3], 'excise_rate' => $c[4], 'vat_rate' => $c[5],
        ])]);

        $importers = collect([
            ['شركة النيل للتجارة العامة', '300100200', 'CR-11021', '0912000001', 'الخرطوم بحري'],
            ['مجموعة البحر الأحمر للاستيراد', '300100201', 'CR-11022', '0912000002', 'بورتسودان'],
            ['مؤسسة الجزيرة للمعدات الزراعية', '300100202', 'CR-11023', '0912000003', 'ود مدني'],
            ['شركة كسلا للسيارات', '300100203', 'CR-11024', '0912000004', 'كسلا'],
        ])->map(fn ($i) => Importer::create(['name' => $i[0], 'tax_id' => $i[1], 'commercial_register' => $i[2], 'phone' => $i[3], 'address' => $i[4]]));

        $brokers = collect([
            ['أحمد عثمان للتخليص الجمركي', 'BR-2041', now()->addYear()],
            ['مكتب الشرق للتخليص', 'BR-2042', now()->addMonths(5)],
            ['محمد الأمين للتخليص', 'BR-2043', now()->subMonth()], // ترخيص منتهي للتجربة
        ])->map(fn ($b) => Broker::create(['name' => $b[0], 'license_no' => $b[1], 'license_expiry' => $b[2], 'phone' => '0911'.rand(100000, 999999)]));

        $calc = app(DutyCalculator::class);
        $invoices = app(InvoiceService::class);

        // [المستورد, المخلّص, المنفذ, المنشأ, النقل, العملة, سعر الصرف, الحالة, الأصناف[[رمز, وصف, كمية, قيمة]], كم يوم مضى, دفعة جزئية؟]
        $samples = [
            [0, 0, 0, 'الصين', 'sea', 'USD', 2500, 'released', [['8517.13', 'هواتف ذكية متنوعة', 500, 60000], ['8471.30', 'حواسيب محمولة', 120, 48000]], 20, false],
            [1, 1, 0, 'الهند', 'sea', 'USD', 2500, 'paid', [['1701.99', 'سكر أبيض مكرر', 200, 110000]], 12, false],
            [3, 0, 4, 'اليابان', 'air', 'USD', 2500, 'assessed', [['8703.23', 'سيارة صالون تويوتا', 3, 54000]], 6, false],
            [2, 1, 6, 'مصر', 'land', 'EGP', 50, 'submitted', [['3102.10', 'سماد يوريا', 50, 900000], ['8501.31', 'مولدات كهربائية', 10, 450000]], 3, false],
            [1, null, 1, 'الإمارات', 'sea', 'AED', 680, 'draft', [['6109.10', 'قمصان قطنية', 2000, 40000]], 1, false],
            [0, 0, 0, 'تركيا', 'sea', 'USD', 2500, 'paid', [['1507.90', 'زيت طعام', 80, 96000], ['2402.20', 'سجائر', 100, 15000]], 9, false],
            // فاتورة متأخرة عليها دفعة جزئية (صدرت قبل 25 يوماً ومهلتها 15 يوماً)
            [2, 1, 0, 'الصين', 'sea', 'USD', 2500, 'assessed', [['8501.31', 'مولدات ديزل', 20, 30000]], 26, true],
        ];

        foreach ($samples as [$imp, $brk, $port, $origin, $mode, $cur, $rate, $status, $items, $daysAgo, $partial]) {
            $date = now()->subDays($daysAgo);
            $d = Declaration::create([
                'number' => NumberGenerator::next('declarations', 'number', 'IM'),
                'type' => 'import', 'importer_id' => $importers[$imp]->id, 'broker_id' => $brk === null ? null : $brokers[$brk]->id,
                'port' => Declaration::PORTS[$port], 'origin_country' => $origin, 'transport_mode' => $mode,
                'bill_of_lading' => 'BL-'.rand(100000, 999999), 'currency' => $cur, 'exchange_rate' => $rate,
                'status' => 'draft', 'created_by' => $admin->id,
            ]);
            foreach ($items as [$code, $desc, $qty, $val]) {
                $d->items()->create(['hs_code_id' => $codes[$code]->id, 'description' => $desc, 'quantity' => $qty, 'value_foreign' => $val]);
            }
            $calc->assess($d);

            $order = ['draft', 'submitted', 'assessed', 'paid', 'released'];
            $reached = array_search($status, $order);
            $d->forceFill([
                'status' => $status,
                'created_at' => $date,
                'submitted_at' => $reached >= 1 ? $date->copy()->addHours(2) : null,
                'assessed_at' => $reached >= 2 ? $date->copy()->addDay() : null,
                'released_at' => $reached >= 4 ? $date->copy()->addDays(3) : null,
            ])->save();

            if ($reached >= 2) {
                $invoice = $invoices->issueFor($d, $admin->id, $date->copy()->addDay());
                $payData = ['method' => 'bank', 'reference' => 'TRX-'.rand(100000, 999999)];
                if ($reached >= 3) {
                    // تُسجَّل الدفعة عبر الخدمة نفسها ليتحدّث رصيد الفاتورة، ثم تُعاد حالة البيان للمرحلة المطلوبة
                    $invoices->recordPayment($invoice, $payData + ['amount' => $d->grand_total], $admin->id, $date->copy()->addDays(2));
                    $d->update(['status' => $status]);
                } elseif ($partial) {
                    $invoices->recordPayment($invoice, $payData + ['amount' => round($d->grand_total * 0.4, 2)], $admin->id, $date->copy()->addDays(3));
                }
            }
        }
    }
}
