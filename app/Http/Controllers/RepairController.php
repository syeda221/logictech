<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\RepairOrder;
use App\Models\RepairOrderLog;
use App\Models\VoucherMaster;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RepairController extends Controller
{
    protected $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    /**
     * Display a listing of repair jobs with KPI metrics and filters.
     */
    public function index(Request $request)
    {
        $query = RepairOrder::with(['customer', 'product', 'advanceAccount', 'finalAccount', 'receiver']);

        // Filter by Status
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'active') {
                $query->whereIn('status', ['received', 'diagnosing', 'in_progress', 'waiting_parts']);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Filter by Search Query
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('repair_no', 'like', "%{$search}%")
                  ->orWhere('item_name', 'like', "%{$search}%")
                  ->orWhere('serial_no', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'like', "%{$search}%")
                         ->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Ticket #
        if ($request->filled('ticket_no')) {
            $ticketNo = trim($request->ticket_no);
            $query->where('repair_no', 'like', "%{$ticketNo}%");
        }

        // Filter by Customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by Payment Status (Due / Received / Bill Pending)
        if ($request->filled('payment_status') && $request->payment_status !== 'all') {
            if ($request->payment_status === 'due') {
                $query->where(function ($q) {
                    $q->where('due_amount', '>', 0.05)
                      ->orWhereRaw('(GREATEST(COALESCE(total_charges, 0), COALESCE(estimated_cost, 0)) - (COALESCE(advance_paid, 0) + COALESCE(final_paid, 0))) > 0.05');
                });
            } elseif (in_array($request->payment_status, ['received', 'paid', 'nil'])) {
                $query->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->where('due_amount', '<=', 0.05)
                           ->whereRaw('(COALESCE(advance_paid, 0) + COALESCE(final_paid, 0)) > 0');
                    })->orWhere(function ($sq) {
                        $sq->whereRaw('(GREATEST(COALESCE(total_charges, 0), COALESCE(estimated_cost, 0)) - (COALESCE(advance_paid, 0) + COALESCE(final_paid, 0))) <= 0.05')
                           ->whereRaw('(COALESCE(advance_paid, 0) + COALESCE(final_paid, 0)) > 0');
                    });
                });
            } elseif ($request->payment_status === 'foc') {
                $query->where('doc_type', 'foc');
            } elseif ($request->payment_status === 'bill_pending') {
                $query->where(function ($q) {
                    $q->whereNull('doc_type')->orWhere('doc_type', '!=', 'foc');
                })->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->whereNull('total_charges')->orWhere('total_charges', '<=', 0);
                    })->where(function ($sq) {
                        $sq->whereNull('estimated_cost')->orWhere('estimated_cost', '<=', 0);
                    });
                });
            }
        }

        // Filter by Date
        if ($request->filled('from_date')) {
            $query->whereDate('received_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('received_date', '<=', $request->to_date);
        }

        $repairs = $query->latest('id')->get();

        // 4 KPI Metrics
        $totalCount = RepairOrder::count();
        $activeCount = RepairOrder::whereIn('status', ['received', 'diagnosing', 'in_progress', 'waiting_parts'])->count();
        $completedCount = RepairOrder::where('status', 'completed')->count();
        $deliveredCount = RepairOrder::where('status', 'delivered')->count();
        $revenueCollected = (float) RepairOrder::sum('advance_paid') + (float) RepairOrder::sum('final_paid');
        $totalEstimated = (float) RepairOrder::sum('estimated_cost');

        $customers = Customer::orderBy('customer_name')->limit(50)->get();
        $accounts = Account::where('status', 1)->orderBy('title')->get();

        return view('admin_panel.repair.index', compact(
            'repairs',
            'customers',
            'accounts',
            'totalCount',
            'activeCount',
            'completedCount',
            'deliveredCount',
            'revenueCollected',
            'totalEstimated'
        ));
    }

    /**
     * Show the form for creating a new repair job.
     */
    public function create()
    {
        $customers = Customer::orderBy('customer_name')->get();
        
        // Filter accounts to Cash & Bank
        $accounts = Account::whereHas('head', function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank']);
        })->orWhereIn('id', [4, 5, 7, 8, 9])->where('status', 1)->orderBy('title')->get();

        // Finished Goods products for quick selection
        $products = Product::where('item_type', 'finish_goods')
            ->orderBy('item_name')
            ->get();

        // Generate next Repair Ticket #
        $lastId = RepairOrder::latest('id')->value('id') ?? 0;
        $nextRepairNo = 'REP-' . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

        return view('admin_panel.repair.create', compact('customers', 'accounts', 'products', 'nextRepairNo'));
    }

    /**
     * Store a newly created repair job and generate customer receiving slip.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'required|string|max:50',
            'customer_address' => 'nullable|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'item_name' => 'nullable',
            'brand_model' => 'nullable',
            'serial_no' => 'nullable',
            'accessories_received' => 'nullable',
            'problem_description' => 'nullable',
            'physical_condition' => 'nullable|string',
            'technician_notes' => 'nullable|string',
            'estimated_cost' => 'nullable',
            'advance_paid' => 'nullable|numeric|min:0',
            'advance_account_id' => 'nullable|exists:accounts,id',
            'priority' => 'required|in:normal,urgent,high',
            'received_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date',
        ]);

        if (empty($validated['customer_id']) && empty($validated['customer_name'])) {
            return back()->withInput()->with('error', 'Please enter customer name or select an existing customer.');
        }

        $advancePaid = (float) ($validated['advance_paid'] ?? 0);
        if ($advancePaid > 0 && empty($validated['advance_account_id'])) {
            return back()->withInput()->with('error', 'Please select an account for the advance payment.');
        }

        // Process itemized array inputs
        $itemsData = [];
        $totalEstimatedCost = 0;
        $allItemNames = [];
        $allBrands = [];
        $allSerials = [];
        $allFaults = [];

        $itemNames   = is_array($request->item_name) ? $request->item_name : [$request->item_name];
        $brandModels = is_array($request->brand_model) ? $request->brand_model : [$request->brand_model];
        $serialNos   = is_array($request->serial_no) ? $request->serial_no : [$request->serial_no];
        $faults      = is_array($request->problem_description) ? $request->problem_description : [$request->problem_description];
        $costs       = is_array($request->estimated_cost) ? $request->estimated_cost : [$request->estimated_cost];

        foreach ($itemNames as $idx => $rawName) {
            $name = trim((string)$rawName);
            if ($name === '') continue;
            
            $brand  = trim((string)($brandModels[$idx] ?? ''));
            $serial = trim((string)($serialNos[$idx] ?? ''));
            $fault  = trim((string)($faults[$idx] ?? ''));
            $cost   = (float)($costs[$idx] ?? 0);

            $totalEstimatedCost += $cost;
            $allItemNames[] = $name;
            if ($brand !== '') $allBrands[] = $brand;
            if ($serial !== '') $allSerials[] = $serial;
            if ($fault !== '') $allFaults[] = $fault;

            $itemsData[] = [
                'sn' => count($itemsData) + 1,
                'desc' => $name,
                'item_name' => $name,
                'brand_model' => $brand,
                'serial_no' => $serial,
                'problem_description' => $fault,
                'qty' => 1,
                'rate' => $cost,
                'gross' => $cost,
                'gst_pct' => 0,
                'gst_amt' => 0,
                'total' => $cost,
                'estimated_cost' => $cost,
            ];
        }

        if (empty($itemsData)) {
            return back()->withInput()->with('error', 'Please enter at least one repair item.');
        }

        $primaryItemName  = implode(', ', $allItemNames);
        $primaryBrand     = !empty($allBrands) ? implode(', ', array_unique($allBrands)) : null;
        $primarySerial    = !empty($allSerials) ? implode(', ', array_unique($allSerials)) : null;
        $problemPayload   = json_encode($itemsData);

        try {
            DB::beginTransaction();

            // Next Repair No
            $lastId = RepairOrder::latest('id')->value('id') ?? 0;
            $repairNo = 'REP-' . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

            $accessories = $request->accessories_received;
            if (is_array($accessories)) {
                $accessories = implode(', ', array_filter($accessories));
            }

            $dueAmount = max(0, $totalEstimatedCost - $advancePaid);

            // Create Repair Order
            $repair = RepairOrder::create([
                'repair_no' => $repairNo,
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'] ?? null,
                'product_id' => $validated['product_id'] ?? null,
                'item_name' => $primaryItemName,
                'brand_model' => $primaryBrand,
                'serial_no' => $primarySerial,
                'accessories_received' => $accessories,
                'problem_description' => $problemPayload,
                'physical_condition' => $validated['physical_condition'] ?? null,
                'technician_notes' => $validated['technician_notes'] ?? null,
                'estimated_cost' => $totalEstimatedCost,
                'service_charges' => 0,
                'parts_charges' => 0,
                'total_charges' => $totalEstimatedCost,
                'advance_paid' => $advancePaid,
                'advance_account_id' => $advancePaid > 0 ? $validated['advance_account_id'] : null,
                'due_amount' => $dueAmount,
                'status' => 'received',
                'priority' => $validated['priority'],
                'received_date' => $validated['received_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'received_by' => Auth::id(),
            ]);

            // If advance payment was received, record Voucher
            if ($advancePaid > 0 && $repair->advance_account_id) {
                $this->recordPaymentVoucher(
                    $repair,
                    $repair->advance_account_id,
                    $advancePaid,
                    $repair->received_date->format('Y-m-d'),
                    "Advance for Repair #{$repair->repair_no} - {$repair->item_name}"
                );
            }

            // Create Audit Log
            RepairOrderLog::create([
                'repair_order_id' => $repair->id,
                'user_id' => Auth::id(),
                'action' => 'created',
                'to_status' => 'received',
                'amount' => $advancePaid,
                'account_id' => $repair->advance_account_id,
                'notes' => "Product received for repair. Advance collected: Rs. " . number_format($advancePaid, 2),
            ]);

            DB::commit();

            return redirect()->route('repair.show', $repair->id)
                ->with('success', "Repair Ticket #{$repair->repair_no} created successfully! Customer receipt & invoice is ready.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error creating repair order: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified repair job / customer intake receipt.
     */
    public function show($id)
    {
        $repair = RepairOrder::with([
            'customer',
            'product',
            'advanceAccount',
            'finalAccount',
            'receiver',
            'deliverer',
            'logs.user',
            'logs.account'
        ])->findOrFail($id);

        $accounts = Account::whereHas('head', function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank']);
        })->orWhereIn('id', [4, 5, 7, 8, 9])->where('status', 1)->orderBy('title')->get();

        return view('admin_panel.repair.show', compact('repair', 'accounts'));
    }

    /**
     * Show the form for editing an existing repair job.
     */
    public function edit($id)
    {
        $repair = RepairOrder::with(['customer', 'product', 'advanceAccount'])->findOrFail($id);

        $customers = Customer::orderBy('customer_name')->get();

        $accounts = Account::whereHas('head', function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank']);
        })->orWhereIn('id', [4, 5, 7, 8, 9])->where('status', 1)->orderBy('title')->get();

        $products = Product::where('item_type', 'finish_goods')
            ->orderBy('item_name')
            ->get();

        $itemsData = [];
        if (!empty($repair->problem_description) && is_string($repair->problem_description) && (str_starts_with(trim($repair->problem_description), '[') || str_starts_with(trim($repair->problem_description), '{'))) {
            $decoded = json_decode($repair->problem_description, true);
            if (is_array($decoded)) {
                $itemsData = $decoded;
            }
        }
        $reportedDefect = $repair->reported_defect;

        return view('admin_panel.repair.edit', compact('repair', 'customers', 'accounts', 'products', 'itemsData', 'reportedDefect'));
    }

    /**
     * Update an existing repair job details.
     */
    public function update(Request $request, $id)
    {
        $repair = RepairOrder::findOrFail($id);

        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'required|string|max:50',
            'customer_address' => 'nullable|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'item_name' => 'required|string|max:255',
            'brand_model' => 'nullable|string|max:150',
            'serial_no' => 'nullable|string|max:150',
            'problem_description' => 'required|string',
            'accessories_received' => 'nullable|string|max:255',
            'physical_condition' => 'nullable|string|max:255',
            'technician_notes' => 'nullable|string',
            'received_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date',
            'priority' => 'required|in:normal,high,urgent',
            'status' => 'required|in:received,diagnosing,in_progress,waiting_parts,completed,delivered,cancelled',
            'estimated_cost' => 'nullable|numeric|min:0',
            'advance_paid' => 'nullable|numeric|min:0',
            'advance_account_id' => 'nullable|exists:accounts,id',
        ]);

        if (empty($validated['customer_id']) && empty($validated['customer_name'])) {
            return back()->withInput()->with('error', 'Please enter customer name or select an existing customer.');
        }

        $estimatedCost = (float) ($validated['estimated_cost'] ?? 0);
        $advancePaid = (float) ($validated['advance_paid'] ?? 0);

        if ($advancePaid > 0 && empty($validated['advance_account_id'])) {
            return back()->withInput()->with('error', 'Please select an account for the advance payment.');
        }

        // Format problem_description preserving detailed invoice rows if present
        $existingItems = json_decode($repair->problem_description, true);
        if (is_array($existingItems) && count($existingItems) > 0 && isset($existingItems[0]['desc'])) {
            if (count($existingItems) === 1) {
                $existingItems[0]['item_name'] = $validated['item_name'];
                $existingItems[0]['desc'] = $validated['item_name'];
                $existingItems[0]['brand_model'] = $validated['brand_model'] ?? '';
                $existingItems[0]['serial_no'] = $validated['serial_no'] ?? '';
                $existingItems[0]['problem_description'] = $validated['problem_description'];
                $costForRate = (float)$repair->total_charges > 0 ? (float)$repair->total_charges : $estimatedCost;
                if ($costForRate > 0) {
                    $existingItems[0]['rate'] = $costForRate;
                    $existingItems[0]['gross'] = $costForRate;
                    $existingItems[0]['total'] = $costForRate;
                }
                $existingItems[0]['estimated_cost'] = $estimatedCost;
                $problemPayload = json_encode($existingItems);
            } else {
                $problemPayload = $repair->problem_description;
            }
        } else {
            $costForRate = (float)$repair->total_charges > 0 ? (float)$repair->total_charges : $estimatedCost;
            $itemsData = [
                [
                    'sn' => 1,
                    'desc' => $validated['item_name'],
                    'item_name' => $validated['item_name'],
                    'brand_model' => $validated['brand_model'] ?? '',
                    'serial_no' => $validated['serial_no'] ?? '',
                    'problem_description' => $validated['problem_description'],
                    'qty' => 1,
                    'rate' => $costForRate,
                    'gross' => $costForRate,
                    'gst_pct' => 0,
                    'gst_amt' => 0,
                    'total' => $costForRate,
                    'estimated_cost' => $estimatedCost,
                ]
            ];
            $problemPayload = json_encode($itemsData);
        }

        try {
            DB::beginTransaction();

            $oldStatus = $repair->status;
            $oldAdvance = (float) $repair->advance_paid;

            // Compute total charges & due amount
            $totalCharges = (float) $repair->total_charges > 0 ? (float) $repair->total_charges : $estimatedCost;
            $finalPaid = (float) $repair->final_paid;
            $dueAmount = max(0, $totalCharges - $advancePaid - $finalPaid);

            $repair->update([
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'] ?? null,
                'product_id' => $validated['product_id'] ?? null,
                'item_name' => $validated['item_name'],
                'brand_model' => $validated['brand_model'] ?? null,
                'serial_no' => $validated['serial_no'] ?? null,
                'problem_description' => $problemPayload,
                'accessories_received' => $validated['accessories_received'] ?? null,
                'physical_condition' => $validated['physical_condition'] ?? null,
                'technician_notes' => $validated['technician_notes'] ?? null,
                'received_date' => $validated['received_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'estimated_cost' => $estimatedCost,
                'total_charges' => $totalCharges,
                'advance_paid' => $advancePaid,
                'advance_account_id' => $advancePaid > 0 ? $validated['advance_account_id'] : null,
                'due_amount' => $dueAmount,
            ]);

            // If advance payment was newly introduced or changed, record voucher
            if ($advancePaid > 0 && $repair->advance_account_id && $advancePaid > $oldAdvance) {
                $additionalAdvance = $advancePaid - $oldAdvance;
                $this->recordPaymentVoucher(
                    $repair,
                    $repair->advance_account_id,
                    $additionalAdvance,
                    $repair->received_date->format('Y-m-d'),
                    "Advance Adjustment for Repair #{$repair->repair_no} - {$repair->item_name}"
                );
            }

            // Create Audit Log
            RepairOrderLog::create([
                'repair_order_id' => $repair->id,
                'user_id' => Auth::id(),
                'action' => 'updated',
                'from_status' => $oldStatus,
                'to_status' => $repair->status,
                'amount' => $advancePaid,
                'account_id' => $repair->advance_account_id,
                'notes' => 'Repair job intake details updated.',
            ]);

            DB::commit();

            return redirect()->route('repair.show', $repair->id)
                ->with('success', "Repair Job #{$repair->repair_no} updated successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating repair order: ' . $e->getMessage());
        }
    }

    /**
     * Update repair status and diagnostic notes.
     */
    public function updateStatus(Request $request, $id)
    {
        $repair = RepairOrder::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:received,diagnosing,in_progress,waiting_parts,completed,cancelled',
            'technician_notes' => 'nullable|string',
            'log_note' => 'nullable|string',
        ]);

        $prevStatus = $repair->status;
        $repair->status = $validated['status'];

        if (!empty($validated['technician_notes'])) {
            $repair->technician_notes = $validated['technician_notes'];
        }

        $repair->save();

        // Audit Trail
        RepairOrderLog::create([
            'repair_order_id' => $repair->id,
            'user_id' => Auth::id(),
            'action' => 'status_updated',
            'from_status' => $prevStatus,
            'to_status' => $repair->status,
            'notes' => $validated['log_note'] ?? "Status changed from {$prevStatus} to {$repair->status}",
        ]);

        if ($validated['status'] === 'completed' || $validated['status'] === 'delivered') {
            return redirect()->route('repair.print.a4', $repair->id)
                ->with('success', "Order marked as Completed! Printable Invoice generated.");
        }

        return back()->with('success', "Status updated to " . $repair->status_label);
    }

    /**
     * Deliver item to customer, finalize bill, and collect payment.
     */
    public function deliver(Request $request, $id)
    {
        $repair = RepairOrder::findOrFail($id);

        $validated = $request->validate([
            'service_charges' => 'nullable|numeric|min:0',
            'parts_charges' => 'nullable|numeric|min:0',
            'final_paid' => 'nullable|numeric|min:0',
            'final_account_id' => 'nullable|exists:accounts,id',
            'delivery_date' => 'nullable|date',
            'delivery_notes' => 'nullable|string',
        ]);

        $serviceCharges = isset($validated['service_charges']) ? (float) $validated['service_charges'] : (float) ($repair->service_charges > 0 ? $repair->service_charges : $repair->estimated_cost);
        $partsCharges = isset($validated['parts_charges']) ? (float) $validated['parts_charges'] : (float) $repair->parts_charges;
        $totalCharges = ($serviceCharges + $partsCharges) > 0 ? ($serviceCharges + $partsCharges) : (float) ($repair->total_charges > 0 ? $repair->total_charges : $repair->estimated_cost);

        $finalPaid = isset($validated['final_paid']) ? (float) $validated['final_paid'] : (float) $repair->final_paid;
        $finalAccountId = $validated['final_account_id'] ?? $repair->final_account_id;

        if ($finalPaid > 0 && empty($finalAccountId)) {
            return back()->with('error', 'Please select an account to deposit the final payment.');
        }

        $totalPaid = $repair->advance_paid + $finalPaid;
        $dueAmount = max(0, $totalCharges - $totalPaid);

        $deliveredAt = !empty($validated['delivery_date']) 
            ? \Carbon\Carbon::parse($validated['delivery_date'])->setTimeFrom(now()) 
            : now();

        try {
            DB::beginTransaction();

            $prevStatus = $repair->status;

            // Update single item rate/total in problem_description to match final totalCharges
            $currentItems = json_decode($repair->problem_description, true);
            $newProblemDesc = $repair->problem_description;
            if (is_array($currentItems) && count($currentItems) === 1) {
                $currentItems[0]['rate'] = $totalCharges;
                $currentItems[0]['gross'] = $totalCharges;
                $currentItems[0]['total'] = $totalCharges;
                if (empty($currentItems[0]['desc'])) {
                    $currentItems[0]['desc'] = $currentItems[0]['item_name'] ?? $repair->item_name;
                }
                $newProblemDesc = json_encode($currentItems);
            }

            $repair->update([
                'service_charges' => $serviceCharges,
                'parts_charges' => $partsCharges,
                'total_charges' => $totalCharges,
                'problem_description' => $newProblemDesc,
                'final_paid' => $finalPaid,
                'final_account_id' => $finalPaid > 0 ? $finalAccountId : null,
                'due_amount' => $dueAmount,
                'status' => 'delivered',
                'delivery_notes' => $validated['delivery_notes'] ?? null,
                'delivered_at' => $deliveredAt,
                'delivered_by' => Auth::id(),
            ]);

            // Record final payment voucher if paid > 0
            if ($finalPaid > 0 && $repair->final_account_id) {
                $this->recordPaymentVoucher(
                    $repair,
                    $repair->final_account_id,
                    $finalPaid,
                    $deliveredAt->format('Y-m-d'),
                    "Final Settlement for Repair #{$repair->repair_no} - {$repair->item_name}"
                );
            }

            // Create Audit Log
            $logNotes = !empty($validated['delivery_notes'])
                ? "Item delivered. Remarks: " . $validated['delivery_notes']
                : "Item delivered to customer. Final Bill: Rs. " . number_format($totalCharges, 2);

            RepairOrderLog::create([
                'repair_order_id' => $repair->id,
                'user_id' => Auth::id(),
                'action' => 'delivered',
                'from_status' => $prevStatus,
                'to_status' => 'delivered',
                'amount' => $finalPaid,
                'account_id' => $repair->final_account_id,
                'notes' => $logNotes,
            ]);

            DB::commit();

            return redirect()->route('repair.print.a4', $repair->id)
                ->with('success', "Item delivered successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error processing delivery: ' . $e->getMessage());
        }
    }

    /**
     * Delete / Cancel a repair order.
     */
    public function destroy($id)
    {
        $repair = RepairOrder::findOrFail($id);
        $repairNo = $repair->repair_no;
        $repair->delete();

        return redirect()->route('repair.index')->with('success', "Repair ticket #{$repairNo} has been deleted.");
    }

    /**
     * Print 80mm thermal receipt / job slip.
     */
    public function printThermal($id)
    {
        $repair = RepairOrder::with(['customer', 'product', 'advanceAccount', 'finalAccount', 'receiver', 'deliverer'])->findOrFail($id);
        return view('admin_panel.repair.print_thermal', compact('repair'));
    }

    /**
     * Print A4 Job Card & Customer Intake Receipt.
     */
    public function printA4($id)
    {
        $repair = RepairOrder::with(['customer', 'product', 'advanceAccount', 'finalAccount', 'receiver', 'deliverer'])->findOrFail($id);
        return view('admin_panel.repair.print_a4', compact('repair'));
    }

    /**
     * Print A4 Technical Job Sheet & Customer Intake Receipt.
     */
    public function printJobSheet($id)
    {
        $repair = RepairOrder::with(['customer', 'product', 'advanceAccount', 'finalAccount', 'receiver', 'deliverer'])->findOrFail($id);
        return view('admin_panel.repair.print_jobsheet', compact('repair'));
    }

    /**
     * Helper to create double-entry receipt voucher
     */
    protected function recordPaymentVoucher(RepairOrder $repair, int $accountId, float $amount, string $date, string $narration)
    {
        if ($amount <= 0 || !$accountId) {
            return;
        }

        try {
            $balanceService = app(\App\Services\BalanceService::class);
            $receivableAccountId = $balanceService->getAccountsReceivableId();

            $voucherData = [
                'voucher_type' => VoucherMaster::TYPE_RECEIPT,
                'date' => $date,
                'status' => VoucherMaster::STATUS_POSTED,
                'party_type' => $repair->customer_id ? Customer::class : null,
                'party_id' => $repair->customer_id ?? null,
                'remarks' => $narration,
            ];

            $lines = [
                [
                    'account_id' => $accountId,
                    'debit' => $amount,
                    'credit' => 0,
                    'narration' => "Cash In: {$narration}"
                ],
                [
                    'account_id' => $receivableAccountId,
                    'debit' => 0,
                    'credit' => $amount,
                    'narration' => "Payment Received: {$narration}",
                    'party_type' => $repair->customer_id ? Customer::class : null,
                    'party_id' => $repair->customer_id ?? null,
                ]
            ];

            $this->voucherService->createVoucher($voucherData, $lines, Auth::id());

        } catch (\Exception $e) {
            \Log::warning("RepairController voucher creation failed: " . $e->getMessage());
        }
    }

    /**
     * Save edited A4 Invoice or Quotation details & update Accounts/Ledger if Invoice.
     */
    public function saveA4(Request $request, $id)
    {
        $repair = RepairOrder::findOrFail($id);

        $validated = $request->validate([
            'doc_type' => 'required|in:quotation,invoice',
            'items' => 'nullable|array',
            'subject' => 'nullable|string',
            'total_charges' => 'nullable|numeric|min:0',
            'advance_paid' => 'nullable|numeric|min:0',
            'due_amount' => 'nullable|numeric|min:0',
            'customer_name' => 'nullable|string|max:255',
            'received_date' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $docType = $validated['doc_type'];
            $repair->doc_type = $docType;

            if (isset($validated['subject'])) {
                $repair->subject = trim($validated['subject']);
            }

            if (isset($validated['total_charges'])) {
                $repair->total_charges = (float)$validated['total_charges'];
                $repair->estimated_cost = (float)$validated['total_charges'];
            }

            if (isset($validated['advance_paid'])) {
                $repair->advance_paid = (float)$validated['advance_paid'];
            }

            if (isset($validated['due_amount'])) {
                $repair->due_amount = (float)$validated['due_amount'];
            }

            if (!empty($validated['customer_name'])) {
                $repair->customer_name = trim($validated['customer_name']);
            }

            if (!empty($validated['received_date'])) {
                try {
                    $repair->received_date = date('Y-m-d', strtotime($validated['received_date']));
                } catch (\Exception $e) {}
            }

            if (isset($validated['items']) && is_array($validated['items'])) {
                $formattedItems = [];
                foreach ($validated['items'] as $it) {
                    $desc = trim($it['desc'] ?? '');
                    if ($desc === '' && empty($it['total'])) continue;
                    $qty = isset($it['qty']) ? (float)$it['qty'] : 1;
                    $rate = isset($it['rate']) ? (float)$it['rate'] : 0;
                    $gross = isset($it['gross']) ? (float)$it['gross'] : ($qty * $rate);
                    $gst_pct = isset($it['gst_pct']) ? (float)$it['gst_pct'] : 0;
                    $gst_amt = isset($it['gst_amt']) ? (float)$it['gst_amt'] : round($gross * ($gst_pct / 100), 2);
                    $total = isset($it['total']) ? (float)$it['total'] : ($gross + $gst_amt);

                    $formattedItems[] = [
                        'sn' => $it['sn'] ?? (count($formattedItems) + 1),
                        'desc' => $desc,
                        'item_name' => $desc,
                        'qty' => $qty,
                        'rate' => $rate,
                        'gross' => $gross,
                        'gst_pct' => $gst_pct,
                        'gst_amt' => $gst_amt,
                        'total' => $total,
                        'estimated_cost' => $total,
                        'problem_description' => $desc,
                    ];
                }
                $repair->problem_description = json_encode($formattedItems);
            }

            $repair->save();

            // Handle Ledger & Accounts Reflection
            $remarksQuery = "Repair Invoice #{$repair->repair_no}";
            
            // Search for existing Repair Invoice Voucher
            $existingVoucher = VoucherMaster::where('remarks', $remarksQuery)->first();

            if ($docType === 'quotation') {
                // If saved as Quotation: DO NOT affect ledger. Remove existing voucher/journal entry if present.
                if ($existingVoucher) {
                    \App\Models\JournalEntry::where('source_type', VoucherMaster::class)
                        ->where('source_id', $existingVoucher->id)
                        ->delete();
                    $existingVoucher->details()->delete();
                    $existingVoucher->delete();
                }
            } else {
                // If saved as Invoice: REFLECT in accounts & ledger!
                $totalAmount = (float)$repair->total_charges;

                if ($repair->customer_id || $repair->customer_name) {
                    $balanceService = app(\App\Services\BalanceService::class);
                    $journalService = app(\App\Services\JournalEntryService::class);
                    
                    $receivableAccountId = $balanceService->getAccountsReceivableId();
                    $salesAccountId = $balanceService->getSalesRevenueId();
                    $date = $repair->received_date ? $repair->received_date->format('Y-m-d') : date('Y-m-d');
                    $customer = $repair->customer_id ? Customer::find($repair->customer_id) : null;

                    if ($existingVoucher) {
                        $voucher = $existingVoucher;
                        $voucher->update([
                            'date' => $date,
                            'party_type' => $customer ? Customer::class : null,
                            'party_id' => $customer ? $customer->id : null,
                            'total_amount' => $totalAmount,
                            'status' => VoucherMaster::STATUS_POSTED,
                        ]);

                        // Delete existing details & journal entries for clean update
                        \App\Models\JournalEntry::where('source_type', VoucherMaster::class)
                            ->where('source_id', $voucher->id)
                            ->delete();
                        $voucher->details()->delete();
                    } else {
                        $prefix = 'JV';
                        $year = date('Y');
                        $lastVoucher = VoucherMaster::where('voucher_type', VoucherMaster::TYPE_JOURNAL)
                            ->where('voucher_no', 'like', "{$prefix}-{$year}-%")
                            ->orderBy('id', 'desc')
                            ->first();

                        $nextNum = 1;
                        if ($lastVoucher) {
                            $parts = explode('-', $lastVoucher->voucher_no);
                            $nextNum = (int)end($parts) + 1;
                        }
                        $voucherNo = sprintf('%s-%s-%04d', $prefix, $year, $nextNum);

                        $voucher = VoucherMaster::create([
                            'voucher_type' => VoucherMaster::TYPE_JOURNAL,
                            'voucher_no' => $voucherNo,
                            'date' => $date,
                            'party_type' => $customer ? Customer::class : null,
                            'party_id' => $customer ? $customer->id : null,
                            'total_amount' => $totalAmount,
                            'remarks' => $remarksQuery,
                            'status' => VoucherMaster::STATUS_POSTED,
                            'created_by' => Auth::id(),
                            'posted_at' => now(),
                        ]);
                    }

                    if ($totalAmount > 0) {
                        // Line 1: Debit Receivable (Customer)
                        \App\Models\VoucherDetail::create([
                            'voucher_master_id' => $voucher->id,
                            'account_id' => $receivableAccountId,
                            'debit' => $totalAmount,
                            'credit' => 0,
                            'narration' => "{$remarksQuery} - {$repair->item_name}",
                        ]);

                        // Line 2: Credit Repair Revenue
                        \App\Models\VoucherDetail::create([
                            'voucher_master_id' => $voucher->id,
                            'account_id' => $salesAccountId,
                            'debit' => 0,
                            'credit' => $totalAmount,
                            'narration' => "{$remarksQuery} - {$repair->item_name}",
                        ]);

                        // Journal Entry 1: Dr Receivable with Customer Party
                        $journalService->recordEntry(
                            $voucher,
                            $receivableAccountId,
                            $totalAmount,
                            0,
                            "{$remarksQuery} - {$repair->item_name}",
                            $date,
                            $customer
                        );

                        // Journal Entry 2: Cr Sales Revenue
                        $journalService->recordEntry(
                            $voucher,
                            $salesAccountId,
                            0,
                            $totalAmount,
                            "{$remarksQuery} - {$repair->item_name}",
                            $date
                        );
                    }

                    // --- ADVANCE RECEIPT VOUCHER & CUSTOMER LEDGER SYNC ---
                    $advanceRemarks = "Advance Receipt for Repair #{$repair->repair_no} - {$repair->item_name}";
                    $existingAdvanceVoucher = VoucherMaster::where('remarks', 'like', "Advance%#{$repair->repair_no}%")->first();
                    $advanceAmount = (float)$repair->advance_paid;

                    if ($advanceAmount > 0) {
                        $cashAccountId = $repair->advance_account_id ?: $balanceService->getCashAccountId();
                        if (!$cashAccountId) {
                            $cashAcc = Account::where('account_code', 'CASH')
                                ->orWhere('title', 'like', '%Cash%')
                                ->first();
                            $cashAccountId = $cashAcc ? $cashAcc->id : 4;
                        }

                        if ($existingAdvanceVoucher) {
                            $advVoucher = $existingAdvanceVoucher;
                            $advVoucher->update([
                                'date' => $date,
                                'party_type' => $customer ? Customer::class : null,
                                'party_id' => $customer ? $customer->id : null,
                                'total_amount' => $advanceAmount,
                                'status' => VoucherMaster::STATUS_POSTED,
                            ]);

                            \App\Models\JournalEntry::where('source_type', VoucherMaster::class)
                                ->where('source_id', $advVoucher->id)
                                ->delete();
                            $advVoucher->details()->delete();
                        } else {
                            $prefix = 'RV';
                            $year = date('Y');
                            $lastRV = VoucherMaster::where('voucher_type', VoucherMaster::TYPE_RECEIPT)
                                ->where('voucher_no', 'like', "{$prefix}-{$year}-%")
                                ->orderBy('id', 'desc')
                                ->first();

                            $nextRVNum = 1;
                            if ($lastRV) {
                                $parts = explode('-', $lastRV->voucher_no);
                                $nextRVNum = (int)end($parts) + 1;
                            }
                            $rvNo = sprintf('%s-%s-%04d', $prefix, $year, $nextRVNum);

                            $advVoucher = VoucherMaster::create([
                                'voucher_type' => VoucherMaster::TYPE_RECEIPT,
                                'voucher_no' => $rvNo,
                                'date' => $date,
                                'party_type' => $customer ? Customer::class : null,
                                'party_id' => $customer ? $customer->id : null,
                                'total_amount' => $advanceAmount,
                                'remarks' => $advanceRemarks,
                                'status' => VoucherMaster::STATUS_POSTED,
                                'created_by' => Auth::id(),
                                'posted_at' => now(),
                            ]);
                        }

                        // Line 1: Debit Cash/Bank
                        \App\Models\VoucherDetail::create([
                            'voucher_master_id' => $advVoucher->id,
                            'account_id' => $cashAccountId,
                            'debit' => $advanceAmount,
                            'credit' => 0,
                            'narration' => "Cash In: {$advanceRemarks}",
                        ]);

                        // Line 2: Credit Accounts Receivable (Customer)
                        \App\Models\VoucherDetail::create([
                            'voucher_master_id' => $advVoucher->id,
                            'account_id' => $receivableAccountId,
                            'debit' => 0,
                            'credit' => $advanceAmount,
                            'party_type' => $customer ? Customer::class : null,
                            'party_id' => $customer ? $customer->id : null,
                            'narration' => "Payment from Customer: {$advanceRemarks}",
                        ]);

                        // Journal Entry 1: Dr Cash/Bank
                        $journalService->recordEntry(
                            $advVoucher,
                            $cashAccountId,
                            $advanceAmount,
                            0,
                            "Cash In: {$advanceRemarks}",
                            $date
                        );

                        // Journal Entry 2: Cr Accounts Receivable with Customer party (Reduces customer balance in ledger!)
                        $journalService->recordEntry(
                            $advVoucher,
                            $receivableAccountId,
                            0,
                            $advanceAmount,
                            "Advance Payment Received: {$advanceRemarks}",
                            $date,
                            $customer
                        );
                    } elseif ($existingAdvanceVoucher && $advanceAmount <= 0) {
                        \App\Models\JournalEntry::where('source_type', VoucherMaster::class)
                            ->where('source_id', $existingAdvanceVoucher->id)
                            ->delete();
                        $existingAdvanceVoucher->details()->delete();
                        $existingAdvanceVoucher->delete();
                    }
                }
            }

            // Log activity
            RepairOrderLog::create([
                'repair_order_id' => $repair->id,
                'user_id' => Auth::id(),
                'action' => 'a4_saved',
                'to_status' => $repair->status,
                'amount' => $repair->total_charges,
                'notes' => "A4 " . ucfirst($docType) . " saved live from screen. Bill: Rs. " . number_format($repair->total_charges, 2) . ($docType === 'quotation' ? ' (Quotation - No Ledger Impact)' : ' (Invoice - Ledger Reflected)'),
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "Saved successfully as " . ucfirst($docType) . "!" . ($docType === 'quotation' ? " (No ledger impact)" : " (Reflected in accounts & ledger)"),
                'doc_type' => $docType,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle FOC Repairing (Free of Cost / Repaired in Warranty) without ledger impact
     */
    public function toggleFoc($id)
    {
        $repair = RepairOrder::findOrFail($id);

        if ($repair->doc_type === 'foc') {
            $repair->doc_type = 'invoice';
            $repair->save();

            RepairOrderLog::create([
                'repair_order_id' => $repair->id,
                'user_id' => Auth::id(),
                'action' => 'foc_removed',
                'from_status' => $repair->status,
                'to_status' => $repair->status,
                'amount' => 0,
                'notes' => 'FOC Repairing (Warranty) status removed.',
            ]);

            return redirect()->back()->with('success', "Ticket #{$repair->repair_no}: FOC Repairing status removed.");
        }

        $repair->doc_type = 'foc';
        $repair->service_charges = 0;
        $repair->parts_charges = 0;
        $repair->total_charges = 0;
        $repair->estimated_cost = 0;
        $repair->due_amount = 0;
        $repair->save();

        RepairOrderLog::create([
            'repair_order_id' => $repair->id,
            'user_id' => Auth::id(),
            'action' => 'foc_marked',
            'from_status' => $repair->status,
            'to_status' => $repair->status,
            'amount' => 0,
            'notes' => 'Marked as FOC Repairing (Free of Cost / Repaired in Warranty — No ledger impact).',
        ]);

        return redirect()->back()->with('success', "Ticket #{$repair->repair_no} marked as FOC Repairing (Free of Cost / Warranty).");
    }
}
