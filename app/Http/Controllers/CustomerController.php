<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\CustomerPayment;
use App\Models\SalesOfficer;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    // ////////////
    // 🔹 Load customers list by type
    public function saleindex(Request $request)
    {
        $type   = $request->type;
        $search = $request->search ?? $request->term ?? $request->q ?? '';

        $query = Customer::query();

        if ($type && $type !== 'all') {
            $query->where('customer_type', $type);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_id',   'like', "%{$search}%")
                  ->orWhere('mobile',        'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('customer_name')->limit(50)->get();

        return response()->json($customers);
    }

    // 🔹 Single customer detail
    public function show($id)
    {
        $customer = Customer::findOrFail($id);

        $data = $customer->toArray();
        $data['previous_balance'] = $customer->previous_balance;
        $data['balance_range'] = $customer->balance_range ?? 0;

        // Map status to remarks if needed by frontend
        $data['remarks'] = $customer->status ?? '';

        return response()->json($data);
    }

    // //////////

    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search_id')) {
            $query->where('customer_id', 'like', '%' . $request->search_id . '%');
        }

        if ($request->filled('search_name')) {
            $term = $request->search_name;
            $query->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', "%{$term}%")
                  ->orWhere('mobile', 'like', "%{$term}%")
                  ->orWhere('email_address', 'like', "%{$term}%")
                  ->orWhere('ntn', 'like', "%{$term}%")
                  ->orWhere('strn', 'like', "%{$term}%")
                  ->orWhere('address', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $customers = $query->latest()->get();

        $kpiMetrics = [
            'total_customers'    => Customer::count(),
            'active_customers'   => Customer::where('status', 'active')->count(),
            'inactive_customers' => Customer::where('status', 'inactive')->count(),
            'total_credit_limit' => (float) Customer::sum('balance_range'),
        ];

        return view('admin_panel.customers.index', compact('customers', 'kpiMetrics'));
    }

    public function toggleStatus($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->status = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->save();

        return redirect()->back()->with('success', 'Customer status updated.');
    }

    // Add this in CustomerController
    public function getCustomerLedger($id)
    {
        $ledger = CustomerLedger::where('customer_id', $id)->latest()->first();

        return response()->json([
            'closing_balance' => $ledger->closing_balance,
        ]);
    }

    public function markInactive($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->status = 'inactive';
        $customer->save();

        return redirect()->route('customers.index')->with('success', 'Customer marked as inactive.');
    }

    public function inactiveCustomers()
    {
        $customers = Customer::where('status', 'inactive')->latest()->get();

        return view('admin_panel.customers.inactive', compact('customers'));
    }

    public function create()
    {
        $latestId = 'CUST-'.str_pad(Customer::max('id') + 1, 4, '0', STR_PAD_LEFT);
        $salesOfficers = SalesOfficer::orderBy('name')->get();
        $zones = Zone::orderBy('zone')->get();
        $availableVendors = \App\Models\Vendor::where(function ($q) {
            $q->where('is_both', false)->orWhereNull('linked_customer_id');
        })->orderBy('name')->get(['id', 'name', 'phone']);

        return view('admin_panel.customers.create', compact('latestId', 'salesOfficers', 'zones', 'availableVendors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'      => 'nullable|unique:customers',
            'customer_name'    => 'nullable',
            'customer_name_ur' => 'nullable',
            'cnic'             => 'nullable',
            'ntn'              => 'nullable',
            'strn'             => 'nullable',
            'filer_type'       => 'nullable',
            'zone'             => 'nullable',
            'contact_person'   => 'nullable',
            'mobile'           => 'nullable',
            'email_address'    => 'nullable|email',
            'contact_person_2' => 'nullable',
            'mobile_2'         => 'nullable',
            'email_address_2'  => 'nullable|email',
            'opening_balance'  => 'nullable|numeric',
            'balance_range'    => 'nullable|numeric',
            'address'          => 'nullable',
            'customer_type'    => 'nullable',
            'sales_officer_id' => 'nullable|exists:sales_officers,id',
            'payment_reminder_date' => 'nullable|date',
            'reminder_day'     => 'nullable|string',
            'is_both'          => 'nullable|boolean',
            'linked_vendor_id' => 'nullable|exists:vendors,id',
        ]);

        $isBoth = $request->boolean('is_both');
        $linkVendorId = $request->filled('linked_vendor_id') ? (int) $request->input('linked_vendor_id') : null;
        unset($data['is_both'], $data['linked_vendor_id']);

        if (empty($data['customer_id'])) {
            $data['customer_id'] = 'CUST-'.str_pad(\App\Models\Customer::max('id') + 1, 4, '0', STR_PAD_LEFT);
        }

        $data['opening_balance'] = isset($data['opening_balance']) && is_numeric($data['opening_balance']) ? (float)$data['opening_balance'] : 0.00;

        // Customer create
        $customer = Customer::create($data);

        // Ledger & Journal me entry agar opening balance dia gaya ho
        $opening = (float) ($data['opening_balance'] ?? 0);

        if ($opening > 0) {
            $balanceService = app(\App\Services\BalanceService::class);
            $balanceService->syncCustomerOpeningBalance($customer, 0, $opening);
        }

        $linkedVendor = null;
        if ($isBoth) {
            try {
                $linkedVendor = app(\App\Services\DualPartyService::class)
                    ->syncFromCustomer($customer, true, $linkVendorId);
                $customer->refresh();
            } catch (\InvalidArgumentException $e) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                }
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Customer created successfully.',
                'customer' => $customer,
                'linked_vendor' => $linkedVendor,
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function edit($id)
    {
        $customer = Customer::with('linkedVendor')->findOrFail($id);
        $salesOfficers = SalesOfficer::orderBy('name')->get();
        $zones = Zone::orderBy('zone')->get();
        $availableVendors = \App\Models\Vendor::where(function ($q) use ($customer) {
            $q->where('is_both', false)
              ->orWhereNull('linked_customer_id')
              ->orWhere('id', $customer->linked_vendor_id);
        })->orderBy('name')->get(['id', 'name', 'phone']);

        $hasVendorTransactions = $customer->linked_vendor_id
            ? app(\App\Services\DualPartyService::class)->vendorHasTransactions((int) $customer->linked_vendor_id)
            : false;

        return view('admin_panel.customers.edit', compact('customer', 'salesOfficers', 'zones', 'availableVendors', 'hasVendorTransactions'));
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $oldOpeningBalance = (float) ($customer->opening_balance ?? 0);

        $request->validate([
            'is_both'          => 'nullable|boolean',
            'linked_vendor_id' => 'nullable|exists:vendors,id',
        ]);

        $data = $request->except(['_token', 'is_both', 'linked_vendor_id']);
        $customer->update($data);

        $newOpeningBalance = isset($data['opening_balance']) ? (float) $data['opening_balance'] : $oldOpeningBalance;

        // Synchronize opening balance in CustomerLedger and JournalEntry
        $balanceService = app(\App\Services\BalanceService::class);
        $balanceService->syncCustomerOpeningBalance($customer, $oldOpeningBalance, $newOpeningBalance);

        $isBoth = $request->boolean('is_both');
        $linkVendorId = $request->filled('linked_vendor_id') ? (int) $request->input('linked_vendor_id') : null;

        try {
            app(\App\Services\DualPartyService::class)
                ->syncFromCustomer($customer->fresh(), $isBoth, $linkVendorId);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);
        if ($customer->linked_vendor_id) {
            app(\App\Services\DualPartyService::class)->unlinkFromCustomer($customer);
        }
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    // customer ledger start

    // Customer Ledger View
    public function customer_ledger(Request $request)
    {
        if (Auth::check()) {
            
            $customers = Customer::with('linkedVendor')->orderBy('customer_name')->get();
            $ledgerData = collect([]);
            $openingBalance = 0;
            $closingBalance = 0;
            $isCombined = false;
            $selectedCustomer = null;
            $linkedVendor = null;
            $customerClosing = 0;
            $vendorClosing = 0;
            
            if ($request->filled('customer_id')) {
                // Auto-sync any unsynced receipt vouchers
                \App\Http\Controllers\VoucherController::syncOrphanReceiptsVouchers();

                // Use Balance Service for accurate Statement
                $balanceService = app(\App\Services\BalanceService::class);
                
                $startDate = '2000-01-01';
                if ($request->filled('from_date')) {
                    try {
                        $startDate = \Carbon\Carbon::createFromFormat('d/m/Y', $request->from_date)->format('Y-m-d');
                    } catch (\Exception $e) {
                        $startDate = date('Y-m-d', strtotime($request->from_date));
                    }
                }

                $endDate = date('Y-m-d');
                if ($request->filled('to_date')) {
                    try {
                        $endDate = \Carbon\Carbon::createFromFormat('d/m/Y', $request->to_date)->format('Y-m-d');
                    } catch (\Exception $e) {
                        $endDate = date('Y-m-d', strtotime($request->to_date));
                    }
                }

                $selectedCustomer = Customer::with('linkedVendor')->find($request->customer_id);
                $wantCombine = $request->boolean('combine');

                if ($wantCombine && $selectedCustomer && $selectedCustomer->isDualParty()) {
                    $data = $balanceService->getCombinedLedger(
                        $selectedCustomer->id,
                        (int) $selectedCustomer->linked_vendor_id,
                        $startDate,
                        $endDate
                    );
                    $isCombined = true;
                    $linkedVendor = $data['vendor'];
                    $customerClosing = (float) ($data['customer_closing'] ?? 0);
                    $vendorClosing = (float) ($data['vendor_closing'] ?? 0);
                } else {
                    $data = $balanceService->getCustomerLedger($request->customer_id, $startDate, $endDate);
                }
                
                $openingBalance = $data['opening_balance'];
                $closingBalance = $data['closing_balance'] ?? $openingBalance;
                
                // Batch-load Sale product names & subject line for Sale Invoice entries
                $saleInvoiceNos = [];
                foreach ($data['transactions'] as $t) {
                    $descText = $t['description'] ?? '';
                    if (preg_match('/Sale Invoice #([A-Za-z0-9_-]+)/i', $descText, $m)) {
                        $saleInvoiceNos[] = $m[1];
                    }
                }
                $saleDetailsMap = [];
                if (!empty($saleInvoiceNos)) {
                    $salesLookup = \App\Models\Sale::whereIn('invoice_no', array_unique($saleInvoiceNos))
                        ->with(['items.product'])
                        ->get();
                    foreach ($salesLookup as $s) {
                        $prods = $s->items->map(function ($it) {
                            $name = trim((string) ($it->product_name ?: ($it->product->item_name ?? '')));
                            return $name;
                        })->filter()->unique()->values()->all();

                        $saleDetailsMap[$s->invoice_no] = [
                            'products' => implode(', ', $prods),
                            'subject' => trim((string) ($s->reference ?? '')),
                        ];
                    }
                }

                // transform for view
                $ledgerData = collect($data['transactions'])->map(function($t) use ($data, $saleDetailsMap) {
                    $descText = $t['description'] ?? '';
                    $products = '';
                    $subject = '';
                    if (preg_match('/Sale Invoice #([A-Za-z0-9_-]+)/i', $descText, $m)) {
                        $invNo = $m[1];
                        if (isset($saleDetailsMap[$invNo])) {
                            $products = $saleDetailsMap[$invNo]['products'];
                            $subject = $saleDetailsMap[$invNo]['subject'];
                        }
                    }

                    return (object) [
                        'created_at' => \Carbon\Carbon::parse($t['date']),
                        'customer' => $data['customer'],
                        'description' => $descText,
                        'products' => $products,
                        'subject' => $subject,
                        'debit' => $t['debit'],
                        'credit' => $t['credit'],
                        'closing_balance' => $t['balance'],
                        'party_role' => $t['party_role'] ?? 'Customer',
                        'entry_type' => $t['entry_type'] ?? (($t['debit'] ?? 0) > 0 ? 'Sale' : 'Receipt'),
                        'previous_balance' => $t['balance'] - ($t['debit'] - $t['credit']) 
                    ];
                });
                
            }

            return view('admin_panel.customers.customer_ledger', [
                'CustomerLedgers' => $ledgerData,
                'customers' => $customers,
                'opening_balance' => $openingBalance,
                'closing_balance' => $closingBalance,
                'is_combined' => $isCombined,
                'selectedCustomer' => $selectedCustomer,
                'linkedVendor' => $linkedVendor,
                'customer_closing' => $customerClosing,
                'vendor_closing' => $vendorClosing,
            ]);
            
        } else {
            return redirect()->back();
        }
    }
    // customer payment start

    // View all customer payments
    public function customer_payments()
    {
        $payments = CustomerPayment::with('customer')->orderByDesc('id')->get();
        $customers = Customer::all();

        return view('admin_panel.customers.customer_payments', compact('payments', 'customers'));
    }

    // Store a customer payment
    public function store_customer_payment(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'amount' => 'required|numeric|min:0',
            'adjustment_type' => 'required|in:plus,minus',
            'payment_method' => 'nullable|string',
            'payment_date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        $userId = Auth::id();

        // Save the payment
        CustomerPayment::create([
            'customer_id' => $request->customer_id,
            'admin_or_user_id' => $userId,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'payment_date' => $request->payment_date,
            'note' => $request->note,
        ]);

        // Get latest ledger record to calculate new balance
        $latestLedger = CustomerLedger::where('customer_id', $request->customer_id)->latest()->first();

        // Default to opening balance if no ledger exists, or 0
        // If no ledger exists, we assume previous balance is opening balance of customer?
        // But checking 'customers' table again is safer.
        $previousBalance = 0;
        if ($latestLedger) {
            $previousBalance = $latestLedger->closing_balance;
        } else {
            $cust = Customer::find($request->customer_id);
            $previousBalance = $cust->opening_balance ?? 0;
        }

        // Calculate new balance
        $newBalance = $request->adjustment_type === 'plus'
            ? $previousBalance + $request->amount
            : $previousBalance - $request->amount;

        // Create NEW ledger record (Preserve History)
        CustomerLedger::create([
            'customer_id' => $request->customer_id,
            'admin_or_user_id' => $userId,
            'previous_balance' => $previousBalance,
            'opening_balance' => 0, // This is not an "opening" entry, so 0 or null
            'closing_balance' => $newBalance,
            'description' => 'Payment: '.($request->note ?? $request->payment_method),
        ]);

        // Update customer reminder: If they made a payment, set next reminder to +7 days
        $cust = Customer::find($request->customer_id);
        if ($cust) {
            $updateData = [
                'reminder_snoozed_at' => null // clear snooze
            ];

            if ($newBalance > 0) {
                // Only auto-reschedule if they DON'T use a fixed weekly day
                if (!$cust->reminder_day) {
                    $updateData['payment_reminder_date'] = date('Y-m-d', strtotime('+7 days'));
                }
            } else {
                // Clear dynamic date if balance settled
                $updateData['payment_reminder_date'] = null;
            }

            $cust->update($updateData);
        }

        return back()->with('success', 'Payment adjusted and ledger updated.');
    }

    public function snoozeReminder($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->update([
            'reminder_snoozed_at' => date('Y-m-d'),
            // Re-appear next day means we keep the scheduled date as today or past, 
            // but the snooze logic will prevent it from showing today.
        ]);

        return response()->json(['success' => true]);
    }

    public function getReminders()
    {
        $today = date('Y-m-d');
        $todayDay = date('l'); // Monday, Tuesday, etc.
        
        $customers = Customer::where(function($q) use ($today, $todayDay) {
                $q->where(function($sq) use ($today) {
                    $sq->whereNotNull('payment_reminder_date')
                       ->where('payment_reminder_date', '<=', $today);
                })
                ->orWhere('reminder_day', $todayDay);
            })
            ->where(function($q) use ($today) {
                $q->whereNull('reminder_snoozed_at')
                  ->orWhere('reminder_snoozed_at', '<', $today);
            })
            ->get();

        $customerIds = $customers->pluck('id')->toArray();
        $balances = \App\Models\JournalEntry::where('party_type', Customer::class)
            ->whereIn('party_id', $customerIds)
            ->selectRaw('party_id, COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->groupBy('party_id')
            ->pluck('balance', 'party_id');

        $reminders = $customers->map(function($c) use ($balances) {
            $balance = (float) ($balances[$c->id] ?? 0);
            if ($balance > 0) {
                return [
                    'id' => $c->id,
                    'name' => $c->customer_name,
                    'balance' => $balance,
                    'date' => $c->reminder_day ?? $c->payment_reminder_date
                ];
            }
            return null;
        })->filter()->values();

        return response()->json(['reminders' => $reminders]);
    }

    public function destroy_payment($id)
    {
        $payment = CustomerPayment::findOrFail($id);

        $customerId = $payment->customer_id;
        $amount = $payment->amount;

        // Latest ledger record for that customer
        $ledger = CustomerLedger::where('customer_id', $customerId)
            ->orderBy('id', 'desc')
            ->first();
        if ($ledger) {
            $ledger->closing_balance += $amount;
            $ledger->save();
        }

        // Delete the payment entry
        $payment->delete();

        return redirect()->back()->with('success', 'Payment deleted and customer ledger updated successfully.');
    }

    public function getByType(Request $request)
    {
        $type = $request->get('type');

        $customers = Customer::where('customer_type', $type)->get(['id', 'customer_name']);

        return response()->json(['customers' => $customers]);
    }
}
