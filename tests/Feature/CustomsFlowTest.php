<?php

namespace Tests\Feature;

use App\Models\Broker;
use App\Models\Declaration;
use App\Models\HsCode;
use App\Models\Importer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_with_sample_data(): void
    {
        $this->seed();
        $this->actingAs(User::first());

        $urls = [
            '/', '/declarations', '/declarations/create', '/payments', '/hs-codes', '/hs-codes/create',
            '/importers', '/importers/create', '/brokers', '/brokers/create',
            '/declarations?status=assessed&type=import&q=IM', '/payments?method=bank&q=RC', '/?from=2026-01-01&to=2026-12-31',
        ];
        foreach (Declaration::all() as $d) {
            $urls[] = "/declarations/{$d->id}";
            if ($d->isEditable()) {
                $urls[] = "/declarations/{$d->id}/edit";
            }
        }
        foreach (Payment::all() as $p) {
            $urls[] = "/payments/{$p->id}/receipt";
        }
        foreach (\App\Models\Invoice::all() as $inv) {
            $urls[] = "/invoices/{$inv->id}";
        }
        array_push($urls, '/invoices', '/invoices?status=overdue', '/invoices?status=partial&q=INV');
        $urls[] = '/hs-codes/'.HsCode::first()->id.'/edit';
        $urls[] = '/importers/'.Importer::first()->id.'/edit';
        $urls[] = '/brokers/'.Broker::first()->id.'/edit';

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pagination_renders_beyond_one_page(): void
    {
        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < 25; $i++) {
            HsCode::create(['code' => '9999.'.str_pad($i, 2, '0', STR_PAD_LEFT), 'description' => "بند $i", 'unit' => 'وحدة']);
        }
        $this->get('/hs-codes')->assertOk()->assertSee('التالي');
        $this->get('/hs-codes?page=2')->assertOk()->assertSee('9999.24');
    }

    public function test_self_registration_creates_inactive_clerk_until_admin_activates(): void
    {
        $this->get('/register')->assertOk();
        // محاولة رفع الصلاحية من النموذج يجب أن تُتجاهل
        $this->post('/register', [
            'name' => 'موظف جديد', 'email' => 'new@customs.test', 'role' => 'admin', 'is_active' => 1,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $u = User::where('email', 'new@customs.test')->first();
        $this->assertSame('clerk', $u->role);
        $this->assertFalse($u->is_active);

        // لا يستطيع الدخول قبل التفعيل
        $this->post('/login', ['email' => 'new@customs.test', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // المدير يفعّله
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/users')->assertOk()->assertSee('new@customs.test');
        $this->put("/users/{$u->id}", ['name' => $u->name, 'email' => $u->email, 'role' => 'clerk', 'is_active' => 1])
            ->assertRedirect('/users');
        $this->assertTrue($u->fresh()->is_active);
        $this->post('/logout');

        $this->post('/login', ['email' => 'new@customs.test', 'password' => 'secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
    }

    public function test_clerk_cannot_perform_admin_actions(): void
    {
        $this->seed();
        $clerk = User::factory()->clerk()->create();
        $this->actingAs($clerk);

        $submitted = Declaration::where('status', 'submitted')->first();
        $paid = Declaration::where('status', 'paid')->first();
        $assessed = Declaration::where('status', 'assessed')->whereHas('invoice')->first();

        $this->post("/declarations/{$submitted->id}/assess")->assertForbidden();
        $this->post("/declarations/{$submitted->id}/reject", ['reason' => 'x'])->assertForbidden();
        $this->post("/declarations/{$submitted->id}/return")->assertForbidden();
        $this->post("/declarations/{$paid->id}/release")->assertForbidden();
        $this->post("/invoices/{$assessed->invoice->id}/payments", ['amount' => 1, 'method' => 'cash'])->assertForbidden();
        $this->get('/hs-codes/create')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->assertSame('submitted', $submitted->fresh()->status);

        // ما يستطيعه: إنشاء وتقديم البيانات والاطلاع
        $this->get('/hs-codes')->assertOk()->assertDontSee('+ بند جديد');
        $this->get("/declarations/{$submitted->id}")->assertOk()->assertDontSee('اعتماد التقدير وتثبيت الرسوم');
        $this->get("/invoices/{$assessed->invoice->id}")->assertOk()->assertDontSee('تسجيل دفعة');
        $this->get('/declarations/create')->assertOk();
    }

    public function test_deactivated_user_is_logged_out_and_admin_cannot_lock_self_out(): void
    {
        $clerk = User::factory()->clerk()->create();
        $this->actingAs($clerk)->get('/')->assertOk();
        $clerk->forceFill(['is_active' => false])->save();
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();

        $admin = User::factory()->create();
        $this->actingAs($admin)->put("/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'clerk', 'is_active' => 1]);
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_full_declaration_lifecycle_and_duty_calculation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $hs = HsCode::create(['code' => '8703.23', 'description' => 'سيارات', 'unit' => 'سيارة', 'duty_rate' => 40, 'excise_rate' => 20, 'vat_rate' => 17]);
        $importer = Importer::create(['name' => 'مستورد', 'tax_id' => '111']);

        $this->post('/declarations', [
            'type' => 'import', 'importer_id' => $importer->id, 'port' => Declaration::PORTS[0],
            'origin_country' => 'اليابان', 'transport_mode' => 'sea', 'currency' => 'USD', 'exchange_rate' => 2500,
            'items' => [['hs_code_id' => $hs->id, 'description' => 'سيارة', 'quantity' => 3, 'value_foreign' => 54000]],
        ])->assertRedirect();

        $d = Declaration::first();
        // 135,000,000 + رسم 54,000,000 + إنتاج 37,800,000 + ق.م 38,556,000 + خدمات 1,350,000
        $this->assertEquals(135000000, (float) $d->customs_value);
        $this->assertEquals(131706000, (float) $d->grand_total);
        $this->assertSame('draft', $d->status);

        $this->post("/declarations/{$d->id}/submit")->assertRedirect();
        $this->post("/declarations/{$d->id}/assess")->assertRedirect();
        $this->assertSame('assessed', $d->fresh()->status);

        // اعتماد التقدير يُصدر فاتورة بنفس المبلغ ومهلة 15 يوماً
        $invoice = $d->fresh()->invoice;
        $this->assertNotNull($invoice);
        $this->assertSame('INV-'.now()->year.'-000001', $invoice->number);
        $this->assertEquals(131706000, (float) $invoice->total);
        $this->assertSame(now()->addDays(15)->toDateString(), $invoice->due_date->toDateString());
        $this->assertSame('unpaid', $invoice->status);

        // تغيير التعريفة بعد التقدير لا يغيّر البيان ولا الفاتورة
        $hs->update(['duty_rate' => 5]);

        // سداد جزئي ثم الباقي
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 1706000, 'method' => 'cash'])->assertRedirect();
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->assertSame('assessed', $d->fresh()->status);
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 999999999, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 130000000, 'method' => 'bank'])->assertSessionHasErrors('reference');
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 130000000, 'method' => 'bank', 'reference' => 'TRX1'])->assertRedirect();

        $d->refresh();
        $invoice->refresh();
        $this->assertSame('paid', $d->status);
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(131706000, (float) $invoice->total);
        $this->assertEquals(131706000, (float) $invoice->paid);
        $this->assertEquals(0, $invoice->balance());
        $this->assertSame('RC-'.now()->year.'-000002', Payment::latest('id')->first()->receipt_no);
        $this->assertSame($invoice->id, Payment::latest('id')->first()->invoice_id);

        // فاتورة مسددة لا تقبل دفعات إضافية
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 1, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->get("/invoices/{$invoice->id}")->assertOk()->assertSee($invoice->number)->assertDontSee('تسجيل دفعة');

        $this->post("/declarations/{$d->id}/release")->assertRedirect();
        $this->assertSame('released', $d->fresh()->status);
    }

    public function test_export_pays_service_fee_only(): void
    {
        $this->actingAs(User::factory()->create());
        $hs = HsCode::create(['code' => '1207.40', 'description' => 'سمسم', 'unit' => 'طن', 'duty_rate' => 10, 'vat_rate' => 17]);
        $importer = Importer::create(['name' => 'مصدّر', 'tax_id' => '222']);

        $this->post('/declarations', [
            'type' => 'export', 'importer_id' => $importer->id, 'port' => Declaration::PORTS[0],
            'origin_country' => 'السودان', 'transport_mode' => 'sea', 'currency' => 'USD', 'exchange_rate' => 2500,
            'items' => [['hs_code_id' => $hs->id, 'description' => 'سمسم', 'quantity' => 10, 'value_foreign' => 100]],
        ]);

        $d = Declaration::first();
        $this->assertStringStartsWith('EX-', $d->number);
        $this->assertEquals(0, (float) $d->duty_total + (float) $d->vat_total);
        $this->assertEquals(5000, (float) $d->grand_total); // الحد الأدنى لرسوم الخدمات
    }

    public function test_expired_broker_blocks_submission(): void
    {
        $this->actingAs(User::factory()->create());
        $hs = HsCode::create(['code' => '1001.99', 'description' => 'قمح', 'unit' => 'طن']);
        $importer = Importer::create(['name' => 'مستورد', 'tax_id' => '333']);
        $broker = Broker::create(['name' => 'مخلّص', 'license_no' => 'B1', 'license_expiry' => now()->subDay()]);

        $this->post('/declarations', [
            'type' => 'import', 'importer_id' => $importer->id, 'broker_id' => $broker->id, 'port' => Declaration::PORTS[0],
            'origin_country' => 'روسيا', 'transport_mode' => 'sea', 'currency' => 'USD', 'exchange_rate' => 2500,
            'items' => [['hs_code_id' => $hs->id, 'description' => 'قمح', 'quantity' => 1, 'value_foreign' => 1000]],
        ]);
        $d = Declaration::first();
        $this->post("/declarations/{$d->id}/submit")->assertSessionHas('error');
        $this->assertSame('draft', $d->fresh()->status);
    }

    public function test_seed_has_consistent_invoices(): void
    {
        $this->seed();
        // كل بيان مُقدَّر أو بعده له فاتورة، ورصيد الفاتورة يطابق مجموع دفعاتها
        foreach (Declaration::whereIn('status', ['assessed', 'paid', 'released'])->get() as $d) {
            $this->assertNotNull($d->invoice, $d->number);
            $this->assertEquals((float) $d->invoice->paid, (float) $d->invoice->payments()->sum('amount'));
        }
        $this->assertSame(1, \App\Models\Invoice::overdue()->count());
        $this->assertSame('partial', \App\Models\Invoice::overdue()->first()->status);
    }

    public function test_rejecting_assessed_declaration_cancels_invoice_and_reassessment_reissues(): void
    {
        $this->actingAs(User::factory()->create());
        $hs = HsCode::create(['code' => '1001.99', 'description' => 'قمح', 'unit' => 'طن', 'duty_rate' => 10]);
        $importer = Importer::create(['name' => 'مستورد', 'tax_id' => '555']);
        $this->post('/declarations', [
            'type' => 'import', 'importer_id' => $importer->id, 'port' => Declaration::PORTS[0],
            'origin_country' => 'روسيا', 'transport_mode' => 'sea', 'currency' => 'USD', 'exchange_rate' => 2500,
            'items' => [['hs_code_id' => $hs->id, 'description' => 'قمح', 'quantity' => 1, 'value_foreign' => 1000]],
        ]);
        $d = Declaration::first();
        $this->post("/declarations/{$d->id}/submit");
        $this->post("/declarations/{$d->id}/assess");
        $invoice = $d->fresh()->invoice;

        $this->post("/declarations/{$d->id}/reject", ['reason' => 'خطأ في القيمة']);
        $this->assertSame('cancelled', $invoice->fresh()->status);
        $this->post("/invoices/{$invoice->id}/payments", ['amount' => 1, 'method' => 'cash'])->assertSessionHasErrors('amount');

        // تصحيح وإعادة تقديم: تصدر فاتورة جديدة بدل الملغاة
        $this->post("/declarations/{$d->id}/return");
        $this->post("/declarations/{$d->id}/submit");
        $this->post("/declarations/{$d->id}/assess")->assertRedirect();
        $new = $d->fresh()->invoice;
        $this->assertSame('unpaid', $new->status);
        $this->assertNotSame($invoice->id, $new->id);
        $this->assertSame(1, \App\Models\Invoice::count());
    }

    public function test_overdue_is_computed_from_due_date(): void
    {
        $this->seed();
        $inv = \App\Models\Invoice::where('status', 'unpaid')->first();
        $this->assertFalse($inv->isOverdue());
        $this->travel(30)->days();
        $this->assertTrue($inv->fresh()->isOverdue());
        $this->assertSame('متأخرة', $inv->fresh()->statusLabel());
    }

    public function test_edit_and_reject_flow(): void
    {
        $this->actingAs(User::factory()->create());
        $hs = HsCode::create(['code' => '1001.99', 'description' => 'قمح', 'unit' => 'طن', 'duty_rate' => 0, 'vat_rate' => 0]);
        $importer = Importer::create(['name' => 'مستورد', 'tax_id' => '444']);
        $payload = [
            'type' => 'import', 'importer_id' => $importer->id, 'port' => Declaration::PORTS[0],
            'origin_country' => 'روسيا', 'transport_mode' => 'sea', 'currency' => 'USD', 'exchange_rate' => 2500,
            'items' => [['hs_code_id' => $hs->id, 'description' => 'قمح', 'quantity' => 1, 'value_foreign' => 1000]],
        ];
        $this->post('/declarations', $payload);
        $d = Declaration::first();

        $payload['items'][] = ['hs_code_id' => $hs->id, 'description' => 'قمح 2', 'quantity' => 2, 'value_foreign' => 3000];
        $this->put("/declarations/{$d->id}", $payload)->assertRedirect();
        $this->assertCount(2, $d->fresh()->items);

        $this->post("/declarations/{$d->id}/submit");
        $this->put("/declarations/{$d->id}", $payload)->assertForbidden();
        $this->post("/declarations/{$d->id}/reject", ['reason' => 'مستندات ناقصة'])->assertRedirect();
        $this->assertSame('rejected', $d->fresh()->status);
        $this->post("/declarations/{$d->id}/return")->assertRedirect();
        $this->assertSame('draft', $d->fresh()->status);
    }
}
