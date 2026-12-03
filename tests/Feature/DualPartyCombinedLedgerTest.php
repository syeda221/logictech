<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorLedger;
use App\Services\BalanceService;
use App\Services\JournalEntryService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DualPartyCombinedLedgerTest extends TestCase
{
    use DatabaseTransactions;

    private function createAuthorizedUser(): User
    {
        $user = User::factory()->create();
        $perms = [
            'customers.view',
            'customers.create',
            'customers.edit',
            'vendors.view',
            'vendors.create',
            'vendors.edit',
            'customer.ledger.view',
            'vendor.ledger.view',
        ];
        foreach ($perms as $name) {
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $user->givePermissionTo($perm);
        }
        return $user;
    }

    public function test_creating_vendor_as_both_auto_creates_linked_customer_with_zero_opening_balance(): void
    {
        $user = $this->createAuthorizedUser();

        $resp = $this->actingAs($user)
            ->post('/vendor/store', [
                'name'            => 'Dual Vendor Traders ' . rand(100, 999),
                'phone'           => '03001112233',
                'opening_balance' => 50000,
                'address'         => 'Industrial Area Lahore',
                'is_both'         => '1',
            ]);

        $resp->assertStatus(302);

        $vendor = Vendor::where('phone', '03001112233')->latest('id')->first();
        $this->assertNotNull($vendor);
        $this->assertTrue((bool) $vendor->is_both);
        $this->assertNotNull($vendor->linked_customer_id);
        $this->assertEquals(50000.0, (float) $vendor->opening_balance);

        $customer = Customer::find($vendor->linked_customer_id);
        $this->assertNotNull($customer);
        $this->assertEquals($vendor->name, $customer->customer_name);
        $this->assertTrue((bool) $customer->is_both);
        $this->assertEquals($vendor->id, $customer->linked_vendor_id);
        $this->assertEquals(0.0, (float) $customer->opening_balance);

        // Appears in both Sale customer search and Vendor ajax list
        $this->actingAs($user)
            ->getJson('/sale/customers?search=' . urlencode($vendor->name))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);

        $this->actingAs($user)
            ->getJson('/vendors/ajax-list?q=' . urlencode($vendor->name))
            ->assertOk()
            ->assertJsonFragment(['id' => $vendor->id]);
    }

    public function test_creating_customer_as_both_auto_creates_linked_vendor_with_zero_opening_balance(): void
    {
        $user = $this->createAuthorizedUser();

        $custName = 'Dual Customer Industries ' . rand(100, 999);
        $resp = $this->actingAs($user)
            ->post('/customers/store', [
                'customer_type'   => 'Main Customer',
                'customer_name'   => $custName,
                'mobile'          => '03119998877',
                'opening_balance' => 30000,
                'address'         => 'Karachi SITE',
                'is_both'         => '1',
            ]);

        $resp->assertStatus(302);

        $customer = Customer::where('customer_name', $custName)->first();
        $this->assertNotNull($customer);
        $this->assertTrue((bool) $customer->is_both);
        $this->assertNotNull($customer->linked_vendor_id);
        $this->assertEquals(30000.0, (float) $customer->opening_balance);

        $vendor = Vendor::find($customer->linked_vendor_id);
        $this->assertNotNull($vendor);
        $this->assertEquals($custName, $vendor->name);
        $this->assertTrue((bool) $vendor->is_both);
        $this->assertEquals($customer->id, $vendor->linked_customer_id);
        $this->assertEquals(0.0, (float) $vendor->opening_balance);

        $vLedger = VendorLedger::where('vendor_id', $vendor->id)->first();
        $this->assertNotNull($vLedger);
        $this->assertEquals(0.0, (float) $vLedger->opening_balance);
    }

    public function test_linking_existing_customer_when_enabling_is_both_on_vendor(): void
    {
        $user = $this->createAuthorizedUser();

        $customer = Customer::create([
            'customer_id'     => 'CUST-LNK-' . rand(1000, 9999),
            'customer_name'   => 'Existing Dual Partner',
            'mobile'          => '03211234567',
            'customer_type'   => 'Main Customer',
            'opening_balance' => 10000,
            'status'          => 'active',
        ]);

        $vendor = Vendor::create([
            'name'            => 'Existing Dual Partner',
            'type'            => 'local',
            'phone'           => '03211234567',
            'opening_balance' => 5000,
            'is_active'       => true,
        ]);

        $beforeCount = Customer::count();

        $this->actingAs($user)
            ->post('/vendor/store', [
                'id'                 => $vendor->id,
                'name'               => $vendor->name,
                'phone'              => $vendor->phone,
                'is_both'            => '1',
                'linked_customer_id' => $customer->id,
            ])
            ->assertStatus(302);

        $this->assertEquals($beforeCount, Customer::count());

        $vendor->refresh();
        $customer->refresh();

        $this->assertTrue((bool) $vendor->is_both);
        $this->assertTrue((bool) $customer->is_both);
        $this->assertEquals($customer->id, $vendor->linked_customer_id);
        $this->assertEquals($vendor->id, $customer->linked_vendor_id);
    }

    public function test_combined_ledger_calculates_net_balance_and_exposes_both_sales_and_purchases(): void
    {
        $user = $this->createAuthorizedUser();
        $this->actingAs($user);

        // 1. Create dual vendor with 20,000 Cr opening balance
        $this->post('/vendor/store', [
            'name'            => 'Combined Math Party ' . rand(100, 999),
            'phone'           => '03451234567',
            'opening_balance' => 20000,
            'is_both'         => '1',
        ])->assertStatus(302);

        $vendor = Vendor::where('phone', '03451234567')->latest('id')->first();
        $customer = Customer::findOrFail($vendor->linked_customer_id);

        $balanceService = app(BalanceService::class);
        $journalService = app(JournalEntryService::class);
        $transactionService = app(TransactionService::class);

        $today = now()->format('Y-m-d');
        $cashAccountId = $balanceService->getCashAccountId();
        $apId = $balanceService->getAccountsPayableId();

        // 2. Vendor Purchase 60,000 Cr
        $purchase = Purchase::create([
            'branch_id'       => 1,
            'warehouse_id'    => 1,
            'vendor_id'       => $vendor->id,
            'purchase_date'   => $today,
            'invoice_no'      => 'PUR-TST-' . rand(1000, 9999),
            'subtotal'        => 60000,
            'discount'        => 0,
            'extra_cost'      => 0,
            'net_amount'      => 60000,
            'paid_amount'     => 0,
            'due_amount'      => 60000,
            'status_purchase' => 'approved',
        ]);
        $transactionService->createPurchaseVoucher($purchase);

        // 3. Vendor Payment 10,000 Dr -> Vendor closing = 20k + 60k - 10k = 70,000 Cr
        $journalService->recordEntry(
            $purchase,
            $apId,
            10000,
            0,
            'Payment to Vendor',
            $today,
            $vendor
        );

        // 4. Customer Sale 100,000 Dr & Receipt 15,000 Cr -> Customer closing = 85,000 Dr
        $saleInv = 'INV-TST-' . rand(1000, 9999);
        $balanceService->createSaleVoucher($customer, 100000, $saleInv, $today);
        $balanceService->createReceiptVoucher($customer, 15000, $cashAccountId, $today, 'Receipt Test');

        // 5. Verify BalanceService::getCombinedLedger()
        $combined = $balanceService->getCombinedLedger($customer->id, $vendor->id, '2000-01-01', $today);

        $this->assertTrue($combined['is_combined']);
        $this->assertEquals(85000.0, (float) $combined['customer_closing']);
        $this->assertEquals(70000.0, (float) $combined['vendor_closing']);
        $this->assertEquals(15000.0, (float) $combined['closing_balance']); // 85,000 Dr - 70,000 Cr = +15,000 Dr

        $entryTypes = collect($combined['transactions'])->pluck('entry_type')->all();
        $this->assertContains('Purchase', $entryTypes);
        $this->assertContains('Sale', $entryTypes);
        $this->assertContains('Payment', $entryTypes);
        $this->assertContains('Receipt', $entryTypes);

        // 6. Verify Vendor Ledger Report AJAX endpoint (combine=0 vs combine=1)
        $vendSingle = $this->getJson(route('report.vendor.ledger.fetch', [
            'vendor_id'  => $vendor->id,
            'start_date' => '2000-01-01',
            'end_date'   => $today,
            'combine'    => 0,
        ]))->assertOk()->json();
        $this->assertEquals(70000.0, (float) $vendSingle['closing_balance']);
        $this->assertArrayNotHasKey('is_combined', $vendSingle);

        $vendCombined = $this->getJson(route('report.vendor.ledger.fetch', [
            'vendor_id'  => $vendor->id,
            'start_date' => '2000-01-01',
            'end_date'   => $today,
            'combine'    => 1,
        ]))->assertOk()->json();
        $this->assertTrue($vendCombined['is_combined']);
        $this->assertEquals(15000.0, (float) $vendCombined['closing_balance']);

        // 7. Verify Customer Ledger Report AJAX endpoint (combine=0 vs combine=1)
        $custSingle = $this->getJson(route('report.customer.ledger.fetch', [
            'customer_id' => $customer->id,
            'start_date'  => '2000-01-01',
            'end_date'    => $today,
            'combine'     => 0,
        ]))->assertOk()->json();
        $this->assertEquals(85000.0, (float) $custSingle['closing_balance']);

        $custCombined = $this->getJson(route('report.customer.ledger.fetch', [
            'customer_id' => $customer->id,
            'start_date'  => '2000-01-01',
            'end_date'    => $today,
            'combine'     => 1,
        ]))->assertOk()->json();
        $this->assertTrue($custCombined['is_combined']);
        $this->assertEquals(15000.0, (float) $custCombined['closing_balance']);

        // 8. Verify direct blade ledger routes render cleanly in combined mode
        $this->get(route('customers.ledger', ['customer_id' => $customer->id, 'combine' => 1]))
            ->assertOk()
            ->assertSee('Combined Ledger Active');

        $this->get(route('vendor.ledger', ['vendor' => $vendor->id, 'combine' => 1]))
            ->assertOk()
            ->assertSee('Combined Statement');
    }

    public function test_combined_ledger_returns_negative_payable_when_purchases_exceed_sales(): void
    {
        $user = $this->createAuthorizedUser();
        $this->actingAs($user);

        $this->post('/customers/store', [
            'customer_type'   => 'Main Customer',
            'customer_name'   => 'Payable Net Party ' . rand(100, 999),
            'mobile'          => '03335556677',
            'opening_balance' => 0,
            'is_both'         => '1',
        ])->assertStatus(302);

        $customer = Customer::where('mobile', '03335556677')->latest('id')->first();
        $vendor = Vendor::findOrFail($customer->linked_vendor_id);

        $balanceService = app(BalanceService::class);
        $transactionService = app(TransactionService::class);
        $today = now()->format('Y-m-d');

        // Purchase 100,000 Cr
        $purchase = Purchase::create([
            'branch_id'       => 1,
            'warehouse_id'    => 1,
            'vendor_id'       => $vendor->id,
            'purchase_date'   => $today,
            'invoice_no'      => 'PUR-PAY-' . rand(1000, 9999),
            'subtotal'        => 100000,
            'discount'        => 0,
            'extra_cost'      => 0,
            'net_amount'      => 100000,
            'paid_amount'     => 0,
            'due_amount'      => 100000,
            'status_purchase' => 'approved',
        ]);
        $transactionService->createPurchaseVoucher($purchase);

        // Sale 40,000 Dr
        $balanceService->createSaleVoucher($customer, 40000, 'INV-PAY-' . rand(1000, 9999), $today);

        $combined = $balanceService->getCombinedLedger($customer->id, $vendor->id, '2000-01-01', $today);
        $this->assertEquals(-60000.0, (float) $combined['closing_balance']); // 60,000 Cr Payable
    }
}
