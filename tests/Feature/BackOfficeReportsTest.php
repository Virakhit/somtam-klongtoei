<?php

namespace Tests\Feature;

use App\Enums\BackOfficeRole;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\Payments\CheckoutService;
use App\Services\Reports\SalesReport;
use App\Services\TableSessionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackOfficeReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_endpoints_require_a_shop_or_admin_account(): void
    {
        $routes = ['back-office.reports.index', 'back-office.reports.export'];

        foreach ($routes as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        foreach ([BackOfficeRole::Employee, null] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));

            foreach ($routes as $route) {
                $this->get(route($route))->assertForbidden();
            }
        }

        foreach ([BackOfficeRole::Shop, BackOfficeRole::Admin] as $role) {
            $this->actingAs(User::factory()->create(['back_office_role' => $role]));
            $this->get(route($role->dashboardRoute()))->assertOk()->assertSee(route($routes[0]));
            $this->get(route($routes[0]))->assertOk()->assertSee('รายงานยอดขาย');
            $this->get(route($routes[1]))->assertOk()->assertDownload();
        }
    }

    public function test_report_and_csv_agree_on_confirmed_net_sales_and_snapshot_rankings_at_bangkok_day_boundaries(): void
    {
        $shop = User::factory()->create(['back_office_role' => BackOfficeRole::Shop]);
        $this->actingAs($shop);
        $table = Table::create(['name' => 'โต๊ะ 1']);
        $menu = MenuItem::create(['name' => 'ชื่อในเมนูปัจจุบัน', 'price_satang' => 10000]);
        $snapshot = 'ส้มตำปู, "เผ็ดน้อย"';
        $formula = '=1+1';

        $before = $this->makeSession($table, $shop, '2026-11-22 16:59:59', 70000);
        $this->addOrder($before, $menu, 'ก่อนช่วง', 45);

        $start = $this->makeSession($table, $shop, '2026-11-22 17:00:00', 9950);
        $this->addOrder($start, $menu, $snapshot, 3);
        $this->addOrder($start, $menu, 'B ลาบหมู', 2);
        $this->addOrder($start, $menu, $snapshot, 200, OrderStatus::Cancelled);

        $end = $this->makeSession($table, $shop, '2026-11-24 16:59:59', 20405);
        $this->addOrder($end, $menu, $snapshot, 4);
        $this->addOrder($end, $menu, 'A ไก่ย่าง', 2);
        $this->addOrder($end, $menu, $formula, 1);

        $after = $this->makeSession($table, $shop, '2026-11-24 17:00:00', 50000);
        $this->addOrder($after, $menu, 'หลังช่วง', 60);

        $unpaid = $this->makeSession($table, $shop);
        $this->addOrder($unpaid, $menu, 'ยังไม่ยืนยัน', 99);

        $menu->delete();
        $dates = ['from' => '2026-11-23', 'to' => '2026-11-24'];
        $export = route('back-office.reports.export', $dates);
        $menuItems = [
            ['name' => $snapshot, 'quantity' => 7],
            ['name' => 'A ไก่ย่าง', 'quantity' => 2],
            ['name' => 'B ลาบหมู', 'quantity' => 2],
            ['name' => $formula, 'quantity' => 1],
        ];

        $this->get(route('back-office.reports.index', $dates))
            ->assertOk()
            ->assertSee($export)
            ->assertSee('303.55')
            ->assertSee(SalesReport::RANKING_DESCRIPTION)
            ->assertSeeInOrder([$snapshot, 'A ไก่ย่าง', 'B ลาบหมู', $formula])
            ->assertDontSee('ชื่อในเมนูปัจจุบัน')
            ->assertDontSee('ก่อนช่วง')
            ->assertDontSee('หลังช่วง')
            ->assertDontSee('ยังไม่ยืนยัน')
            ->assertViewHas('report', function (SalesReport $report) use ($menuItems): bool {
                $this->assertSame(30355, $report->netSatang);
                $this->assertSame(2, $report->confirmedSessions);
                $this->assertSame($menuItems, $report->menuItems);

                return true;
            });

        $response = $this->get($export)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('sales-report-2026-11-23-2026-11-24.csv');

        $this->assertSame([
            ['วันที่เริ่มต้น', 'วันที่สิ้นสุด', 'เขตเวลา', 'ยอดขายสุทธิ (บาท)', 'รอบที่ยืนยันชำระ', 'เกณฑ์จัดอันดับเมนู'],
            ['2026-11-23', '2026-11-24', 'Asia/Bangkok', '303.55', '2', SalesReport::RANKING_DESCRIPTION],
            [null],
            ['อันดับ', 'เมนู', 'จำนวนที่ขาย'],
            ['1', $snapshot, '7'],
            ['2', 'A ไก่ย่าง', '2'],
            ['3', 'B ลาบหมู', '2'],
            ['4', "'".$formula, '1'],
        ], $this->csvRows($response));
    }

    public function test_empty_report_defaults_to_today_in_bangkok_and_exports_zero_sales(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 18:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Admin]));

        $this->get(route('back-office.reports.index'))->assertOk()
            ->assertSee('value="2026-11-23"', false)
            ->assertSee('ไม่มีรอบที่ยืนยันชำระในช่วงวันที่เลือก')
            ->assertSee('ไม่มีรายการเมนูในช่วงวันที่เลือก')
            ->assertSee('0.00');

        $response = $this->get(route('back-office.reports.export'))->assertOk()
            ->assertDownload('sales-report-2026-11-23-2026-11-23.csv');

        $rows = $this->csvRows($response);
        $this->assertCount(4, $rows);
        $this->assertSame(['2026-11-23', '2026-11-23', 'Asia/Bangkok', '0.00', '0', SalesReport::RANKING_DESCRIPTION], $rows[1]);
    }

    public function test_a_real_checkout_enters_the_report_on_its_bangkok_confirmation_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-22 16:59:00', 'UTC'));

        $table = Table::create(['name' => 'โต๊ะ 2']);
        $session = app(TableSessionService::class)->open($table);
        $menu = MenuItem::create(['name' => 'จิ้มจุ่ม', 'price_satang' => 61275, 'is_available' => true]);
        $menuRowLabel = '<th scope="row">'.e($menu->name).'</th>';

        $this->postJson(route('ordering.orders.store', $session->qr_token), [
            'request_id' => (string) Str::uuid(),
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->travelTo(CarbonImmutable::parse('2026-11-22 17:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));
        $this->get(route('back-office.reports.index'))->assertOk()->assertDontSee($menuRowLabel, false);

        $quote = app(CheckoutService::class)->quote($session);
        $this->post(route('back-office.payments.confirm', $session), [
            'quote_version' => $quote->version(),
            'received_baht' => '1225.50',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('back-office.reports.index'))->assertOk()
            ->assertSee('1,225.50')
            ->assertSee($menuRowLabel, false);
        $this->get(route('back-office.reports.index', ['from' => '2026-11-22', 'to' => '2026-11-22']))
            ->assertOk()
            ->assertSee('ไม่มีรอบที่ยืนยันชำระในช่วงวันที่เลือก')
            ->assertDontSee($menuRowLabel, false);
    }

    public function test_missing_source_tables_are_distinguished_from_an_empty_report(): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Admin]));
        Schema::drop('payments');

        $this->get(route('back-office.reports.index'))->assertOk()
            ->assertSee('ข้อมูลสำหรับรายงานยังไม่พร้อมใช้งาน')
            ->assertDontSee('ดาวน์โหลด CSV')
            ->assertDontSee('0.00');
        $this->get(route('back-office.reports.export'))->assertServiceUnavailable();
    }

    #[DataProvider('invalidRanges')]
    public function test_both_endpoints_reject_invalid_ranges(array $dates, string $field): void
    {
        $this->actingAs(User::factory()->create(['back_office_role' => BackOfficeRole::Shop]));

        $response = $this->get(route('back-office.reports.index', $dates))
            ->assertRedirect(route('back-office.reports.index'))
            ->assertSessionHasErrorsIn('reports', $field);

        $sessionCookie = config('session.cookie');
        $this->withCookie($sessionCookie, $response->getCookie($sessionCookie)->getValue())
            ->get(route('back-office.reports.index'))
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('ดาวน์โหลด CSV');

        $this->getJson(route('back-office.reports.export', $dates))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidRanges(): array
    {
        return [
            'reversed' => [['from' => '2026-11-24', 'to' => '2026-11-23'], 'to'],
            'missing end' => [['from' => '2026-11-23'], 'to'],
            'missing start' => [['to' => '2026-11-23'], 'from'],
            'impossible date' => [['from' => '2026-02-30', 'to' => '2026-03-01'], 'from'],
            'utc year zero' => [['from' => '0001-01-01', 'to' => '0001-01-01'], 'from'],
            'malformed query' => [['from' => ['2026-11-23'], 'to' => '2026-11-24'], 'from'],
        ];
    }

    private function makeSession(Table $table, User $shop, ?string $confirmedAt = null, int $netSatang = 0): TableSession
    {
        $token = Str::random(48);
        $session = new TableSession;
        $session->forceFill([
            'table_id' => $table->id,
            'qr_token' => $token,
            'qr_token_hash' => hash('sha256', $token),
            'opened_at' => '2026-11-21 10:00:00',
            'closed_at' => $confirmedAt,
        ])->save();

        if ($confirmedAt !== null) {
            Payment::create([
                'table_session_id' => $session->id,
                'net_satang' => $netSatang,
                'discount_satang' => 50,
                'confirmed_by' => $shop->id,
                'confirmed_at' => $confirmedAt,
            ]);
        }

        return $session;
    }

    private function addOrder(TableSession $session, MenuItem $menu, string $name, int $quantity, OrderStatus $status = OrderStatus::Served): void
    {
        $order = Order::create([
            'table_session_id' => $session->id,
            'source' => OrderSource::Qr,
            'status' => $status,
            'total_satang' => 5000 * $quantity,
            'request_id' => (string) Str::uuid(),
            'request_hash' => hash('sha256', $name),
        ]);
        $order->items()->create([
            'menu_item_id' => $menu->id,
            'menu_item_name' => $name,
            'quantity' => $quantity,
            'base_price_satang' => 5000,
            'options_snapshot' => [],
            'unit_price_satang' => 5000,
            'line_total_satang' => 5000 * $quantity,
        ]);
    }

    private function csvRows(TestResponse $response): array
    {
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        return array_map(
            fn (string $line): array => str_getcsv($line, ',', '"', ''),
            explode("\r\n", rtrim(substr($csv, 3), "\r\n")),
        );
    }
}
