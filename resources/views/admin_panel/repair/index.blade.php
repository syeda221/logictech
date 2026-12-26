@extends('admin_panel.layout.app')

@section('content')
    <style>
        /* ==========================================================================
           Enterprise ERP Design System - Repairing & Service Management
           ========================================================================== */
        :root {
            --erp-bg-card: #ffffff;
            --erp-border: #e2e8f0;
            --erp-border-subtle: #f1f5f9;
            --erp-text-main: #0f172a;
            --erp-text-muted: #64748b;
            --erp-text-light: #94a3b8;
            --erp-primary: #2563eb;
            --erp-primary-hover: #1d4ed8;
            --erp-success: #059669;
            --erp-warning: #d97706;
            --erp-danger: #dc2626;
        }

        .erp-page-header {
            margin-bottom: 1.5rem;
        }
        .erp-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .erp-subtitle {
            font-size: 0.815rem;
            color: #64748b;
            margin-top: 0.15rem;
            margin-bottom: 0;
        }

        /* Top Action Buttons */
        .btn-erp-primary {
            background-color: #2563eb;
            border: 1px solid #1d4ed8;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 0.815rem;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.2);
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
        }
        .btn-erp-primary:hover {
            background-color: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.3);
        }

        .btn-erp-outline {
            background-color: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #334155 !important;
            font-weight: 600;
            font-size: 0.815rem;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
        }
        .btn-erp-outline:hover {
            background-color: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a !important;
        }

        /* KPI Metric Cards */
        .erp-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .erp-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 6px 16px -2px rgba(0, 0, 0, 0.07);
            transform: translateY(-2px);
        }
        .erp-kpi-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .erp-kpi-value {
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .erp-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        /* Main Data Card & Table Container */
        .erp-main-card {
            background: #ffffff;
            border: 1.5px solid #dbeafe;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(37, 99, 235, 0.04);
            overflow: visible !important;
        }
        .erp-table-responsive {
            border-radius: 8px;
            width: 100%;
            overflow-x: auto;
            min-height: 380px;
            padding-bottom: 120px;
        }
        .erp-table-responsive .dropdown-menu {
            z-index: 1060 !important;
        }
        .erp-table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin-bottom: 0;
            border: 1.5px solid #bfdbfe !important;
            border-radius: 8px;
        }
        .erp-table thead th {
            background-color: #eff6ff !important;
            color: #1e40af !important;
            font-weight: 700 !important;
            font-size: 0.70rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            padding: 0.65rem 0.5rem !important;
            border: 1px solid #bfdbfe !important;
            border-bottom: 2px solid #60a5fa !important;
            white-space: nowrap;
            vertical-align: middle !important;
        }
        .erp-table tbody td {
            padding: 0.55rem 0.5rem !important;
            font-size: 0.78rem !important;
            color: #334155 !important;
            border: 1px solid #dbeafe !important;
            vertical-align: middle !important;
            background-color: #ffffff;
            transition: background-color 0.15s ease;
        }
        .erp-table tbody tr:hover td {
            background-color: #f0f7ff !important;
        }

        /* Bill Tag */
        .erp-bill-tag {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            font-size: 0.76rem;
            color: #2563eb;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 0.2rem 0.45rem;
            border-radius: 5px;
            display: inline-block;
        }

        /* Avatar */
        .erp-avatar {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.70rem;
            font-weight: 700;
            flex-shrink: 0;
            background-color: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
        }

        /* Status Badges */
        .erp-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.55rem;
            border-radius: 50px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.15;
            white-space: nowrap;
        }
        .badge-received {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .badge-diagnosing {
            background-color: #f5f3ff;
            color: #6d28d9;
            border: 1px solid #ddd6fe;
        }
        .badge-in-progress {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .badge-waiting-parts {
            background-color: #fff7ed;
            color: #c2410c;
            border: 1px solid #ffedd5;
        }
        .badge-completed {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .badge-delivered {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .badge-cancelled {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        /* Action Buttons */
        .btn-erp-table-action {
            background-color: #ffffff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-weight: 600;
            border-radius: 6px;
            height: 26px;
            padding: 0 0.55rem;
            font-size: 0.70rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            transition: all 0.15s ease;
            white-space: nowrap;
            text-decoration: none;
        }
        .btn-erp-table-action:hover,
        .btn-erp-table-action:focus,
        .btn-erp-table-action[aria-expanded="true"] {
            background-color: #eff6ff;
            border-color: #3b82f6;
            color: #1e40af;
            box-shadow: 0 2px 4px rgba(37, 99, 235, 0.15);
        }

        /* DataTables Modern ERP Controls */
        .dataTables_wrapper {
            font-size: 0.80rem;
        }
        .dataTables_wrapper .dataTables_length {
            margin-bottom: 0.85rem;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 6px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.78rem !important;
            color: #0f172a !important;
            outline: none !important;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 6px !important;
            padding: 0.3rem 0.6rem 0.3rem 2rem !important;
            font-size: 0.78rem !important;
            color: #0f172a !important;
            outline: none !important;
            background-color: #ffffff !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233b82f6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3ccircle cx='11' cy='11' r='8'%3e%3c/circle%3e%3cline x1='21' y1='21' x2='16.65' y2='16.65'%3e%3c/line%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: 8px center !important;
            background-size: 13px 13px !important;
            transition: all 0.15s ease-in-out !important;
            min-width: 220px;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 6px !important;
            padding: 4px 10px !important;
            font-size: 0.76rem !important;
            font-weight: 600 !important;
            border: 1px solid #cbd5e1 !important;
            background: #ffffff !important;
            color: #334155 !important;
            margin: 0 2px !important;
            cursor: pointer;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
        }

        /* Custom ERP Filter Toolbar Box System */
        .erp-filter-box {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1.5px solid #bfdbfe;
            border-radius: 7px;
            padding: 0 10px;
            height: 32px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.15s ease-in-out;
        }
        .erp-filter-box:focus-within {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .erp-filter-box i {
            color: #2563eb;
            font-size: 0.75rem;
            margin-right: 6px;
            flex-shrink: 0;
        }
        .erp-filter-box input, 
        /* Select2 Ajax Dropdown in Repair Filter Toolbar */
        .erp-filter-box .select2-container {
            flex: 1;
            min-width: 0;
            width: 100% !important;
        }
        .erp-filter-box .select2-container .select2-selection--single {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            height: 30px !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding-left: 2px !important;
            padding-right: 20px !important;
            font-size: 0.78rem !important;
            color: #0f172a !important;
            line-height: normal !important;
            font-weight: 500 !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px !important;
            right: 0 !important;
        }
                /* Select2 Dropdown Popup Custom Styling */
        .select2-dropdown {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
            z-index: 99999 !important;
            font-size: 0.8rem !important;
        }
        .select2-search--dropdown {
            padding: 6px !important;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 6px !important;
            padding: 6px 10px !important;
            font-size: 0.8rem !important;
            outline: none !important;
            width: 100% !important;
        }
        .select2-search--dropdown .select2-search__field:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
        }
        .select2-results__option {
            padding: 6px 10px !important;
            font-size: 0.8rem !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 16px !important;
            font-size: 1rem !important;
            color: #94a3b8 !important;
            line-height: 30px !important;
        }
        
        .erp-filter-box select {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            font-size: 0.78rem !important;
            color: #0f172a !important;
            padding: 0 !important;
            height: 100% !important;
            line-height: normal !important;
            margin: 0 !important;
        }
        /* Select2 Ajax Dropdown in Repair Filter Toolbar */
        .erp-filter-box .select2-container {
            flex: 1;
            min-width: 0;
            width: 100% !important;
        }
        .erp-filter-box .select2-container .select2-selection--single {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            height: 30px !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding-left: 2px !important;
            padding-right: 20px !important;
            font-size: 0.78rem !important;
            color: #0f172a !important;
            line-height: normal !important;
            font-weight: 500 !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px !important;
            right: 0 !important;
        }
                /* Select2 Dropdown Popup Custom Styling */
        .select2-dropdown {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
            z-index: 99999 !important;
            font-size: 0.8rem !important;
        }
        .select2-search--dropdown {
            padding: 6px !important;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 6px !important;
            padding: 6px 10px !important;
            font-size: 0.8rem !important;
            outline: none !important;
            width: 100% !important;
        }
        .select2-search--dropdown .select2-search__field:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
        }
        .select2-results__option {
            padding: 6px 10px !important;
            font-size: 0.8rem !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }
        .erp-filter-box .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 16px !important;
            font-size: 1rem !important;
            color: #94a3b8 !important;
            line-height: 30px !important;
        }
        
        .erp-filter-box select {
            cursor: pointer;
            width: 100%;
        }
    </style>

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container-fluid py-4">

                {{-- Page Header --}}
                <div class="erp-page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h1 class="erp-title">
                            <i class="fas fa-tools text-primary"></i> Repairing &amp; Service Management
                        </h1>
                        <p class="erp-subtitle">Manage customer repair intake, diagnostic job sheets, technician status &amp; account payments</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a class="btn-erp-outline" href="{{ route('sale.index') }}">
                            <i class="fas fa-receipt"></i> Sales Ledger
                        </a>
                        <a class="btn-erp-primary" href="{{ route('repair.create') }}">
                            <i class="fas fa-plus-circle"></i> + Receive Product / New Job
                        </a>
                    </div>
                </div>

                {{-- Metric KPI Cards --}}
                <div class="row g-3 mb-4">
                    <div class="col-xl-3 col-sm-6">
                        <div class="erp-kpi-card">
                            <div>
                                <div class="erp-kpi-label">Total Repair Jobs</div>
                                <div class="erp-kpi-value text-primary font-monospace">{{ $totalCount }}</div>
                            </div>
                            <div class="erp-kpi-icon" style="background-color: #eff6ff; color: #2563eb;">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                        <div class="erp-kpi-card">
                            <div>
                                <div class="erp-kpi-label">Active in Workshop</div>
                                <div class="erp-kpi-value text-warning font-monospace">{{ $activeCount }}</div>
                            </div>
                            <div class="erp-kpi-icon" style="background-color: #fffbeb; color: #d97706;">
                                <i class="fas fa-wrench"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                        <div class="erp-kpi-card">
                            <div>
                                <div class="erp-kpi-label">Ready for Pickup</div>
                                <div class="erp-kpi-value text-success font-monospace">{{ $completedCount }}</div>
                            </div>
                            <div class="erp-kpi-icon" style="background-color: #ecfdf5; color: #059669;">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                        <div class="erp-kpi-card">
                            <div>
                                <div class="erp-kpi-label">Revenue Collected</div>
                                <div class="erp-kpi-value text-dark font-monospace">Rs {{ number_format($revenueCollected, 2) }}</div>
                            </div>
                            <div class="erp-kpi-icon" style="background-color: #eff6ff; color: #3b82f6;">
                                <i class="fas fa-coins"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status Filter Tabs --}}
                <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                    <a href="{{ route('repair.index', array_merge(request()->except('status'), ['status' => 'all'])) }}"
                       class="btn btn-sm {{ !request('status') || request('status') === 'all' ? 'btn-primary fw-bold' : 'btn-white border text-secondary' }}"
                       style="border-radius: 20px; padding: 4px 14px; font-size: 0.75rem;">
                        <i class="fas fa-list me-1"></i> All Jobs ({{ $totalCount }})
                    </a>
                    <a href="{{ route('repair.index', array_merge(request()->except('status'), ['status' => 'active'])) }}"
                       class="btn btn-sm {{ request('status') === 'active' ? 'btn-warning text-white fw-bold' : 'btn-white border text-secondary' }}"
                       style="border-radius: 20px; padding: 4px 14px; font-size: 0.75rem;">
                        <i class="fas fa-spinner fa-spin me-1"></i> Active in Workshop ({{ $activeCount }})
                    </a>
                    <a href="{{ route('repair.index', array_merge(request()->except('status'), ['status' => 'completed'])) }}"
                       class="btn btn-sm {{ request('status') === 'completed' ? 'btn-success text-white fw-bold' : 'btn-white border text-secondary' }}"
                       style="border-radius: 20px; padding: 4px 14px; font-size: 0.75rem;">
                        <i class="fas fa-check me-1"></i> Ready / Completed ({{ $completedCount }})
                    </a>
                    <a href="{{ route('repair.index', array_merge(request()->except('status'), ['status' => 'delivered'])) }}"
                       class="btn btn-sm {{ request('status') === 'delivered' ? 'btn-secondary text-white fw-bold' : 'btn-white border text-secondary' }}"
                       style="border-radius: 20px; padding: 4px 14px; font-size: 0.75rem;">
                        <i class="fas fa-box me-1"></i> Delivered ({{ $deliveredCount }})
                    </a>
                </div>

                {{-- Main Data Card --}}
                <div class="erp-main-card">
                    <div class="px-4 py-3 bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3" style="border-color: #dbeafe !important;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-dark" style="font-size: 0.90rem;">
                                <i class="fas fa-table text-primary me-1"></i> Repair Jobs Register
                            </span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 font-monospace" style="font-size: 0.70rem;">
                                {{ $repairs->count() }} Records
                            </span>
                        </div>

                        {{-- Filter Toolbar: Filter by Ticket # & Filter by Customer --}}
                        <form action="{{ route('repair.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap mb-0">
                            @if(request('status'))
                                <input type="hidden" name="status" value="{{ request('status') }}">
                            @endif

                            <div class="erp-filter-box" style="width: 150px;">
                                <i class="fas fa-ticket-alt"></i>
                                <input type="text" name="ticket_no" placeholder="Ticket #" value="{{ request('ticket_no') }}" class="font-monospace fw-semibold">
                            </div>

                            <div class="erp-filter-box" style="width: 220px;">
                                <i class="fas fa-user"></i>
                                @php
                                    $selectedRepairCustId = request('customer_id');
                                    $selectedRepairCust = ($selectedRepairCustId && (!isset($customers) || !$customers->contains('id', $selectedRepairCustId))) 
                                        ? \App\Models\Customer::find($selectedRepairCustId) 
                                        : null;
                                @endphp
                                <select name="customer_id" id="repair_customer_id" class="form-select select2-customer-ajax" style="width: 100%;">
                                    <option value="">All Customers</option>
                                    @if($selectedRepairCust)
                                        <option value="{{ $selectedRepairCust->id }}" selected>
                                            {{ $selectedRepairCust->customer_id ? $selectedRepairCust->customer_id . ' — ' : '' }}{{ $selectedRepairCust->customer_name }}{{ $selectedRepairCust->mobile ? ' (' . $selectedRepairCust->mobile . ')' : '' }}
                                        </option>
                                    @endif
                                    @if(isset($customers))
                                        @foreach ($customers as $c)
                                            <option value="{{ $c->id }}" {{ (string)$c->id === (string)$selectedRepairCustId ? 'selected' : '' }}>
                                                {{ $c->customer_id ? $c->customer_id . ' — ' : '' }}{{ $c->customer_name }}{{ $c->mobile ? ' (' . $c->mobile . ')' : '' }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="erp-filter-box" style="width: 185px;">
                                <i class="fas fa-money-bill-wave"></i>
                                <select name="payment_status">
                                    <option value="">All Payments</option>
                                    <option value="due" {{ request('payment_status') == 'due' ? 'selected' : '' }}>⚠️ Payment Due</option>
                                    <option value="received" {{ request('payment_status') == 'received' ? 'selected' : '' }}>✅ Received / Cleared</option>
                                    <option value="bill_pending" {{ request('payment_status') == 'bill_pending' ? 'selected' : '' }}>⏳ Bill Pending</option>
                                    <option value="foc" {{ request('payment_status') == 'foc' ? 'selected' : '' }}>🛡️ FOC / Warranty</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-sm btn-primary px-3 fw-bold d-inline-flex align-items-center gap-1.5 shadow-sm" style="border-radius: 7px; height: 32px; font-size: 0.76rem; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); border: none;">
                                <i class="fas fa-filter"></i> Filter
                            </button>

                            @if(request('ticket_no') || request('customer_id') || request('payment_status') || request('search') || (request('status') && request('status') !== 'all'))
                                <a href="{{ route('repair.index', request()->only('status')) }}" class="btn btn-sm btn-outline-secondary px-2.5 d-inline-flex align-items-center gap-1" style="border-radius: 7px; height: 32px; font-size: 0.75rem; background-color: #f8fafc;" title="Reset Filters">
                                    <i class="fas fa-undo"></i> Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="p-3">
                        <div class="table-responsive erp-table-responsive">
                            <table id="repair-table" class="erp-table table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 45px;">ID</th>
                                        <th style="min-width: 110px;">Ticket #</th>
                                        <th style="min-width: 140px;">Customer</th>
                                        <th style="min-width: 150px;">Product / Device</th>
                                        <th style="min-width: 160px;">Reported Defect</th>
                                        <th class="text-center" style="min-width: 95px;">RECV. DATE</th>
                                        <th class="text-center" style="min-width: 105px;">DELIVERY DATE</th>
                                        <th class="text-end" style="min-width: 100px;">Bill Amount</th>
                                        <th class="text-end text-success" style="min-width: 105px;">Paid Amount</th>
                                        <th class="text-end text-danger" style="min-width: 105px;">Balance Amount</th>
                                        <th class="text-center" style="min-width: 110px;">Status</th>
                                        <th class="text-center" style="width: 110px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($repairs as $repair)
                                        @php
                                            $initial = strtoupper(substr($repair->customer_display_name, 0, 1));
                                            $isWalkin = empty($repair->customer_id);
                                        @endphp
                                        <tr>
                                            {{-- ID --}}
                                            <td class="text-center font-monospace text-muted fw-bold" data-order="{{ $repair->id }}">
                                                #{{ $repair->id }}
                                            </td>

                                            {{-- Ticket # --}}
                                            <td>
                                                <a href="{{ route('repair.show', $repair->id) }}" class="erp-bill-tag text-decoration-none">
                                                    {{ $repair->repair_no }}
                                                </a>
                                                @if($repair->priority === 'urgent')
                                                    <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger ms-1" style="font-size: 0.62rem;">Urgent</span>
                                                @endif
                                            </td>

                                            {{-- Customer --}}
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="erp-avatar">
                                                        {{ $initial }}
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold text-dark" style="font-size: 0.78rem;">{{ $repair->customer_display_name }}</div>
                                                        <div class="text-muted small" style="font-size: 0.68rem;">
                                                            <i class="fas fa-phone-alt me-1 text-secondary" style="font-size: 0.60rem;"></i>{{ $repair->customer_display_phone }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- Product / Device --}}
                                            <td>
                                                <strong class="text-dark" style="font-size: 0.78rem;">{{ $repair->item_name }}</strong>
                                                @if($repair->brand_model || $repair->serial_no)
                                                    <div class="text-muted small" style="font-size: 0.68rem;">
                                                        {{ $repair->brand_model }} {{ $repair->serial_no ? '• S/N: '.$repair->serial_no : '' }}
                                                    </div>
                                                @endif
                                                @if($repair->accessories_received)
                                                    <div class="text-secondary small" style="font-size: 0.65rem;" title="Accessories: {{ $repair->accessories_received }}">
                                                        <i class="fas fa-plug text-muted me-1"></i>{{ Str::limit($repair->accessories_received, 20) }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- Reported Defect --}}
                                            <td>
                                                @php
                                                    $cleanDefect = $repair->reported_defect;
                                                    $hasValidDefect = !empty($cleanDefect) && $cleanDefect !== '—' && $cleanDefect !== '[]';
                                                @endphp
                                                @if($hasValidDefect)
                                                    <div class="text-dark fw-medium" style="font-size: 0.74rem;" title="{{ $cleanDefect }}">
                                                        <i class="fas fa-wrench text-danger me-1" style="font-size: 0.68rem;"></i>{{ Str::limit($cleanDefect, 60) }}
                                                    </div>
                                                @else
                                                    <div class="text-muted fst-italic" style="font-size: 0.72rem;">
                                                        <i class="fas fa-tools text-muted me-1" style="font-size: 0.68rem;"></i>General Inspection &amp; Service
                                                    </div>
                                                @endif
                                                @if($repair->accessories_received)
                                                    <div class="text-secondary small mt-0.5" style="font-size: 0.67rem;" title="Accessories: {{ $repair->accessories_received }}">
                                                        <i class="fas fa-plug text-primary me-1"></i>Acc: {{ Str::limit($repair->accessories_received, 28) }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- Received Date --}}
                                            <td class="text-center font-monospace text-muted" data-order="{{ $repair->received_date->timestamp }}">
                                                {{ $repair->received_date->format('d/m/Y') }}
                                            </td>

                                            {{-- Delivery Date --}}
                                            <td class="text-center font-monospace" data-order="{{ optional($repair->expected_delivery_date)->timestamp ?? 0 }}">
                                                @if($repair->expected_delivery_date)
                                                    <span class="{{ $repair->expected_delivery_date->isPast() && $repair->status !== 'delivered' ? 'text-danger fw-bold' : 'text-muted' }}">
                                                        {{ $repair->expected_delivery_date->format('d/m/Y') }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>

                                            {{-- Bill Amount --}}
                                            <td class="text-end font-monospace text-dark fw-semibold">
                                                @php
                                                    $billAmt = ($repair->total_charges > 0) ? (float)$repair->total_charges : (float)$repair->estimated_cost;
                                                    $totalPaid = (float)$repair->advance_paid + (float)$repair->final_paid;
                                                    $calcDue = max(0, $billAmt - $totalPaid);
                                                    $due = ($calcDue <= 0.01) ? 0 : max((float)$repair->due_amount, $calcDue);
                                                @endphp
                                                {{ number_format($billAmt, 2) }}
                                            </td>

                                            {{-- Paid Amount --}}
                                            <td class="text-end font-monospace text-success fw-bold" data-order="{{ $totalPaid }}">
                                                {{ number_format($totalPaid, 2) }}
                                                @if($repair->advance_paid > 0 && $repair->final_paid > 0)
                                                    <div class="text-muted small" style="font-size: 0.62rem;" title="Adv: {{ number_format($repair->advance_paid, 2) }} | Recv: {{ number_format($repair->final_paid, 2) }}">
                                                        <span class="text-secondary">Adv: {{ number_format($repair->advance_paid) }}</span> + <span>Rec: {{ number_format($repair->final_paid) }}</span>
                                                    </div>
                                                @elseif($repair->advanceAccount)
                                                    <div class="text-muted small" style="font-size: 0.62rem;" title="Account: {{ $repair->advanceAccount->title }}">
                                                        <i class="fas fa-wallet text-secondary me-1"></i>{{ Str::limit($repair->advanceAccount->title, 10) }}
                                                    </div>
                                                @elseif($repair->finalAccount)
                                                    <div class="text-muted small" style="font-size: 0.62rem;" title="Account: {{ $repair->finalAccount->title }}">
                                                        <i class="fas fa-wallet text-secondary me-1"></i>{{ Str::limit($repair->finalAccount->title, 10) }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- Balance Amount --}}
                                            <td class="text-end font-monospace" data-order="{{ $repair->doc_type === 'foc' ? 0 : ($billAmt <= 0 ? -1 : $due) }}">
                                                @if($repair->doc_type === 'foc')
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1 fw-bold" style="font-size: 0.72rem; border-radius: 4px; display: inline-block;">
                                                        <i class="fas fa-shield-alt me-1"></i>FOC / Warranty
                                                    </span>
                                                @elseif($billAmt <= 0)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 fw-semibold" style="font-size: 0.72rem; border-radius: 4px; display: inline-block;">
                                                        <i class="fas fa-clock me-1 text-warning"></i>Bill Pending
                                                    </span>
                                                @elseif($due > 0.01)
                                                    <span class="badge text-white px-2 py-1 font-monospace" style="background-color: #ef4444 !important; font-size: 0.78rem; font-weight: 700; border-radius: 4px; display: inline-block; box-shadow: 0 1px 3px rgba(239, 68, 68, 0.3);">
                                                        {{ number_format($due, 2) }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold" style="font-size: 0.74rem; border-radius: 4px; display: inline-block;">
                                                        <i class="fas fa-check-circle me-1"></i>Received
                                                    </span>
                                                @endif
                                            </td>

                                            {{-- Status Badge --}}
                                            <td class="text-center">
                                                <span class="erp-badge {{ $repair->status_badge_class }}">
                                                    @if($repair->status === 'received')
                                                        <i class="fas fa-inbox"></i>
                                                    @elseif($repair->status === 'in_progress')
                                                        <i class="fas fa-wrench"></i>
                                                    @elseif($repair->status === 'completed')
                                                        <i class="fas fa-check-circle"></i>
                                                    @elseif($repair->status === 'delivered')
                                                        <i class="fas fa-handshake"></i>
                                                    @else
                                                        <i class="fas fa-circle" style="font-size: 5px;"></i>
                                                    @endif
                                                    {{ $repair->status_label }}
                                                </span>
                                                @if($repair->status === 'delivered')
                                                    @php
                                                        $finalDelDate = $repair->delivered_at ?? $repair->updated_at;
                                                    @endphp
                                                    @if($finalDelDate)
                                                        <div class="mt-1" style="font-size: 0.68rem; line-height: 1.25;">
                                                            <span class="text-muted" style="font-size: 0.65rem;">Delivery Date:</span>
                                                            <div class="font-monospace fw-bold text-dark" style="font-size: 0.72rem;">{{ $finalDelDate->format('d-M-Y') }}</div>
                                                        </div>
                                                    @endif
                                                    @if(!empty($repair->delivery_notes))
                                                        <div class="mt-1 text-secondary fst-italic text-break" style="font-size: 0.66rem; line-height: 1.2; max-width: 140px; margin: 0 auto;" title="{{ $repair->delivery_notes }}">
                                                            <i class="fas fa-comment-alt text-muted me-1" style="font-size: 0.6rem;"></i>{{ Str::limit($repair->delivery_notes, 35) }}
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>

                                                     {{-- Action Dropdown --}}
                                                     <td class="pe-2 text-center text-nowrap">
                                                         <div class="dropdown d-inline-block">
                                                             <button class="btn btn-erp-table-action dropdown-toggle shadow-none" type="button" data-toggle="dropdown" data-bs-toggle="dropdown" data-display="static" data-bs-display="static" aria-expanded="false">
                                                                 <i class="fas fa-ellipsis-v small me-1"></i> Actions
                                                             </button>
                                                             <ul class="dropdown-menu dropdown-menu-right dropdown-menu-end border-0 shadow-lg rounded-3 py-2" style="min-width: 175px;">
                                                                 <li>
                                                                     <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('repair.show', $repair->id) }}">
                                                                         <i class="fas fa-eye text-primary fa-fw"></i> View Details
                                                                     </a>
                                                                 </li>
                                                                 <li>
                                                                     <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-primary fw-semibold" href="{{ route('repair.edit', $repair->id) }}">
                                                                         <i class="fas fa-edit text-primary fa-fw"></i> Edit Job
                                                                     </a>
                                                                 </li>
                                                                 <li>
                                                                     <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('repair.print.jobsheet', $repair->id) }}" target="_blank">
                                                                         <i class="fas fa-clipboard-list text-info fa-fw"></i> Job Sheet
                                                                     </a>
                                                                 </li>
                                                                 <li>
                                                                     <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('repair.print.a4', $repair->id) }}" target="_blank">
                                                                         <i class="fas fa-file-invoice-dollar text-danger fa-fw"></i> Invoice
                                                                     </a>
                                                                 </li>
                                                                 <li>
                                                                     <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('repair.print.thermal', $repair->id) }}" target="_blank">
                                                                         <i class="fas fa-receipt text-secondary fa-fw"></i> Thermal Slip
                                                                     </a>
                                                                 </li>
                                                                 <li>
                                                                     <form action="{{ route('repair.toggle_foc', $repair->id) }}" method="POST" class="m-0" onsubmit="return confirm('{{ $repair->doc_type === 'foc' ? 'Remove FOC Repairing status from this ticket?' : 'Mark this ticket as FOC Repairing (Free of Cost / Warranty)? Charges will be set to 0 with no ledger impact.' }}');">
                                                                         @csrf
                                                                         <button type="submit" class="dropdown-item d-flex align-items-center gap-2 py-2 {{ $repair->doc_type === 'foc' ? 'text-secondary' : 'text-info fw-semibold' }}">
                                                                             <i class="fas fa-shield-alt fa-fw"></i>
                                                                             {{ $repair->doc_type === 'foc' ? 'Remove FOC Status' : 'FOC Repairing' }}
                                                                         </button>
                                                                     </form>
                                                                 </li>
                                                                 @if($repair->status !== 'delivered' && $repair->status !== 'cancelled')
                                                                     <li><hr class="dropdown-divider my-1"></li>
                                                                     <li>
                                                                         <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-warning fw-semibold" href="javascript:void(0);"
                                                                            data-bs-toggle="modal" data-bs-target="#statusModal{{ $repair->id }}"
                                                                            data-toggle="modal" data-target="#statusModal{{ $repair->id }}">
                                                                             <i class="fas fa-tasks text-warning fa-fw"></i> Update Status
                                                                         </a>
                                                                     </li>
                                                                     <li>
                                                                         <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-success fw-semibold" href="javascript:void(0);"
                                                                            data-bs-toggle="modal" data-bs-target="#deliverModal{{ $repair->id }}"
                                                                            data-toggle="modal" data-target="#deliverModal{{ $repair->id }}">
                                                                             <i class="fas fa-truck-loading text-success fa-fw"></i> Deliver &amp; Payment
                                                                         </a>
                                                                     </li>
                                                                 @endif
                                                             </ul>
                                                         </div>
                                                     </td>
                                         </tr>
                                     @endforeach
                                 </tbody>
                             </table>
                         </div>
                     </div>
                 </div>
                 {{-- Modals Container --}}
                 @foreach ($repairs as $repair)
                     {{-- Modal: Update Status --}}
                     @if($repair->status !== 'delivered')
                     <div class="modal fade" id="statusModal{{ $repair->id }}" tabindex="-1" aria-hidden="true">
                         <div class="modal-dialog modal-dialog-centered">
                             <div class="modal-content text-start border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                                 <form action="{{ route('repair.status.update', $repair->id) }}" method="POST">
                                     @csrf
                                     <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
                                         <div>
                                             <h6 class="modal-title font-weight-bold mb-0 text-white" style="font-size: 0.95rem; letter-spacing: -0.01em;">
                                                 <i class="fas fa-tasks text-primary me-2"></i> Update Repair Status
                                             </h6>
                                             <small class="text-white-50" style="font-size: 0.72rem;">
                                                 Ticket #<span class="font-monospace text-warning fw-bold">{{ $repair->repair_no }}</span>
                                             </small>
                                         </div>
                                         <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                                     </div>
                                     <div class="modal-body p-4" style="background-color: #f8fafc;">
                                         
                                         {{-- Item Summary Info Card --}}
                                         <div class="p-3 mb-3 bg-white rounded-3 border shadow-sm" style="border-color: #e2e8f0 !important; border-left: 4px solid #2563eb !important;">
                                             <div class="d-flex justify-content-between align-items-start mb-1">
                                                 <div class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $repair->item_name }}</div>
                                                 <span class="erp-badge {{ $repair->status_badge_class }}" style="font-size: 0.65rem;">
                                                     {{ $repair->status_label }}
                                                 </span>
                                             </div>
                                             <div class="text-muted small mb-1" style="font-size: 0.73rem;">
                                                 <i class="fas fa-user text-secondary me-1"></i><strong>Customer:</strong> {{ $repair->customer_display_name }} ({{ $repair->customer_display_phone }})
                                             </div>
                                             @if($repair->brand_model || $repair->serial_no)
                                                 <div class="text-secondary small" style="font-size: 0.70rem;">
                                                     <i class="fas fa-microchip me-1 text-primary"></i>{{ $repair->brand_model }} {{ $repair->serial_no ? '• S/N: '.$repair->serial_no : '' }}
                                                 </div>
                                             @endif
                                         </div>

                                         <div class="mb-3">
                                             <label class="form-label small fw-bold text-dark">
                                                 <i class="fas fa-exchange-alt text-primary me-1"></i>Select New Status <span class="text-danger">*</span>
                                             </label>
                                             <select name="status" class="form-select form-select-sm border-primary-subtle fw-bold" style="font-size: 0.82rem; height: 38px; border-radius: 8px;" required>
                                                 <option value="received" {{ $repair->status === 'received' ? 'selected' : '' }}>📥 Received (Product Intake)</option>
                                                 <option value="in_progress" {{ $repair->status === 'in_progress' ? 'selected' : '' }}>⚙️ In Progress (Under Repair)</option>
                                                 <option value="completed" {{ $repair->status === 'completed' ? 'selected' : '' }}>✅ Completed (Ready for Pickup)</option>
                                                 <option value="cancelled" {{ $repair->status === 'cancelled' ? 'selected' : '' }}>❌ Cancelled / Unrepairable</option>
                                             </select>
                                         </div>

                                         <div class="mb-3">
                                             <label class="form-label small fw-bold text-dark">
                                                 <i class="fas fa-stethoscope text-primary me-1"></i>Technician Diagnostic Notes
                                             </label>
                                             <textarea name="technician_notes" class="form-control form-control-sm border-primary-subtle" rows="3" placeholder="e.g. Main power supply capacitor replaced, circuit re-soldered, load tested under 220V..." style="border-radius: 8px; font-size: 0.78rem;">{{ $repair->technician_notes }}</textarea>
                                         </div>

                                     </div>
                                     <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                                         <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal" data-dismiss="modal" style="border-radius: 6px; font-size: 0.78rem;">
                                             Cancel
                                         </button>
                                         <button type="submit" class="btn btn-sm btn-primary px-4 fw-bold shadow-sm" style="border-radius: 6px; font-size: 0.78rem;">
                                             <i class="fas fa-save me-1"></i> Save Status Update
                                         </button>
                                     </div>
                                 </form>
                             </div>
                         </div>
                     </div>

                     {{-- Modal: Deliver Product --}}
                     <div class="modal fade" id="deliverModal{{ $repair->id }}" tabindex="-1" aria-hidden="true">
                         <div class="modal-dialog modal-dialog-centered">
                             <div class="modal-content text-start border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                                 <form action="{{ route('repair.deliver', $repair->id) }}" method="POST">
                                     @csrf
                                     <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #047857 0%, #059669 100%);">
                                         <div>
                                             <h6 class="modal-title font-weight-bold mb-0 text-white" style="font-size: 0.95rem;">
                                                 <i class="fas fa-truck me-2"></i> Deliver Product
                                             </h6>
                                             <small class="text-white-50" style="font-size: 0.72rem;">
                                                 Ticket #<span class="font-monospace text-white fw-bold">{{ $repair->repair_no }}</span>
                                             </small>
                                         </div>
                                         <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                                     </div>
                                     <div class="modal-body p-4" style="background-color: #f8fafc;">
                                         
                                         <div class="alert alert-success border-success-subtle py-2 px-3 mb-3 rounded-3 small" style="background-color: #ecfdf5; font-size: 0.75rem;">
                                             <div class="fw-bold text-success mb-0.5"><i class="fas fa-check-circle me-1"></i>{{ $repair->item_name }}</div>
                                             <div class="text-secondary"><strong>Customer:</strong> {{ $repair->customer_display_name }} ({{ $repair->customer_display_phone }})</div>
                                             @php
                                                 $mPaid = (float)($repair->advance_paid ?? 0) + (float)($repair->final_paid ?? 0);
                                             @endphp
                                             @if($mPaid > 0)
                                                 <div class="text-dark font-monospace fw-bold mt-1">
                                                     Paid Amount: <span class="text-success">Rs. {{ number_format($mPaid, 2) }}</span>
                                                 </div>
                                             @endif
                                         </div>

                                         <div class="mb-3">
                                             <label class="form-label small fw-bold text-dark">Delivery Date <span class="text-danger">*</span></label>
                                             <input type="date" name="delivery_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ $repair->delivered_at ? $repair->delivered_at->format('Y-m-d') : date('Y-m-d') }}" style="border-radius: 8px; height: 36px;" required>
                                         </div>

                                         <div class="mb-1">
                                             <label class="form-label small fw-bold text-dark">Delivery Remarks</label>
                                             <input type="text" name="delivery_notes" class="form-control form-control-sm" value="{{ $repair->delivery_notes }}" placeholder="e.g. Tested in front of customer, handed over safely" style="border-radius: 8px; font-size: 0.78rem;">
                                         </div>
                                     </div>
                                     <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between align-items-center">
                                         <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal" data-dismiss="modal" style="border-radius: 6px; font-size: 0.78rem;">
                                             Cancel
                                         </button>
                                         <button type="submit" class="btn btn-sm btn-success px-4 fw-bold shadow-sm" style="border-radius: 6px; font-size: 0.78rem;">
                                             <i class="fas fa-check-circle me-1"></i> Complete Delivery &amp; Save
                                         </button>
                                     </div>
                                 </form>
                             </div>
                         </div>
                     </div>
                     @endif
                @endforeach

            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        (function initRepairCustomer() {
            function bindRepairSelect2() {
                if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) {
                    setTimeout(bindRepairSelect2, 60);
                    return;
                }
                var $sel = $('#repair_customer_id');
                if (!$sel.length) return;

                $sel.select2({
                    placeholder: 'All Customers',
                    allowClear: true,
                    width: '100%',
                    ajax: {
                        url: '{{ route("salecustomers.index") }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                type: 'all',
                                search: params.term || ''
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: [
                                    { id: '', text: 'All Customers' }
                                ].concat(data.map(function(c) {
                                    var label = c.customer_name;
                                    if (c.customer_id) {
                                        label = c.customer_id + ' — ' + label;
                                    }
                                    if (c.mobile) {
                                        label += ' (' + c.mobile + ')';
                                    }
                                    return {
                                        id: c.id,
                                        text: label
                                    };
                                }))
                            };
                        },
                        cache: true
                    }
                });

                $sel.on('select2:select select2:clear change', function(e) {
                    if (e.target === this) {
                        $(this).closest('form').submit();
                    }
                });
            }
            bindRepairSelect2();
        })();

        $(document).ready(function() {
            try {
                if ($.fn.DataTable && $.fn.DataTable.isDataTable('#repair-table')) {
                    $('#repair-table').DataTable().destroy();
                }
                if ($.fn.DataTable) {
                    $('#repair-table').DataTable({
                        destroy: true,
                        stateSave: false,
                        bStateSave: false,
                        pageLength: 100,
                        iDisplayLength: 100,
                        lengthMenu: [
                            [100, 250, 500, -1],
                            ["100 entries", "250 entries", "500 entries", "All (Unlimited)"]
                        ],
                        order: [
                            [0, 'desc']
                        ],
                        language: {
                            search: "",
                            searchPlaceholder: "Search ticket, customer, device...",
                            lengthMenu: "Show _MENU_",
                            info: "Showing _START_ to _END_ of _TOTAL_ repair jobs",
                            paginate: {
                                previous: '<i class="fas fa-chevron-left"></i>',
                                next: '<i class="fas fa-chevron-right"></i>'
                            }
                        }
                    });
                }
            } catch(e) {
                console.warn('DataTable notice:', e);
            }

            // Auto-detect viewport space: open dropdown upward (dropup) if near bottom
            $(document).on('show.bs.dropdown', '.dropdown', function () {
                var $btn = $(this).find('[data-toggle="dropdown"], [data-bs-toggle="dropdown"]');
                if ($btn.length) {
                    var offset = $btn.offset();
                    var spaceBelow = $(window).height() - (offset.top - $(window).scrollTop()) - $btn.outerHeight();
                    if (spaceBelow < 280) {
                        $(this).addClass('dropup');
                    } else {
                        $(this).removeClass('dropup');
                    }
                }
            });
        });
    </script>
@endsection