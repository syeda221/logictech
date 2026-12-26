@extends('admin_panel.layout.app')

@section('content')
<style>
    /* Standardized Sale Report Pattern Styling */
    .sale-report-container {
        padding: 10px 14px;
        background: #f1f5f9;
        min-height: calc(100vh - 75px);
    }
    .sale-filter-label {
        margin-right: 4px !important;
        margin-bottom: 0 !important;
        white-space: nowrap;
        font-weight: 700;
        font-size: .78rem;
        color: #475569;
    }
    .summary-pill-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        overflow-x: auto;
        white-space: nowrap;
    }
    .stat-pill {
        flex: 1 1 0px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        text-align: center;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    }
    .stat-pill .stat-label {
        font-size: .60rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 1px;
    }
    .stat-pill .stat-val {
        font-size: .88rem;
        font-weight: 800;
        line-height: 1.2;
    }

    /* Mobile Cards Styling */
    .mob-card {
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .mob-metric-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 10px 6px;
        text-align: center;
        height: 100%;
    }
    .mob-metric-label {
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
    }
    .mob-metric-val {
        font-size: 14px;
        font-weight: 800;
    }

    /* Table Styling with Sticky Header */
    .sale-table-wrap {
        height: calc(100vh - 250px);
        max-height: calc(100vh - 250px);
        min-height: 380px;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
    }
    .report-table {
        font-size: .78rem;
        margin-bottom: 0;
    }
    .report-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #eff6ff !important;
        color: #1e40af !important;
        font-size: .75rem;
        font-weight: 700;
        padding: 9px 10px;
        border-bottom: 2px solid #60a5fa !important;
        border-right: 1px solid #bfdbfe;
        white-space: nowrap;
    }

    .balance-positive {
        color: #16a34a;
        font-weight: bold;
    }
    .balance-negative {
        color: #dc2626;
        font-weight: bold;
    }

    .ledger-total-strip {
        background-color: #0f172a !important;
        border-top: 2.5px solid #eab308 !important;
        border-bottom: 2.5px solid #0f172a !important;
    }
    .ledger-total-strip td {
        background-color: #0f172a !important;
        color: #f8fafc !important;
        padding: 8px 12px !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
        border-color: #1e293b !important;
        border-top: 2.5px solid #eab308 !important;
        border-bottom: 2.5px solid #0f172a !important;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        body { 
            background: #ffffff !important; 
            font-size: 10.5px !important; 
            color: #000000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print, nav, .rt_nav_header, .top_nav, header, .sidebar, .navbar, footer, .d-md-none, #ledgerMobileContainer, .mob-card, .summary-pill-bar, #ledgerHeader, .card.no-print, #ledgerFormDesk, #ledgerFormMob, form, input, select, button, .btn { 
            display: none !important; 
        }
        .sale-report-container { 
            padding: 0 !important; 
            background: #fff !important; 
            min-height: auto !important;
        }
        .card { 
            border: none !important; 
            box-shadow: none !important; 
            margin-bottom: 0 !important; 
            padding: 0 !important;
            background: transparent !important;
        }
        .card-body {
            padding: 0 !important;
        }
        .d-none.d-md-block, .d-print-block, .print-header-box { 
            display: block !important; 
        }
        .sale-table-wrap { 
            height: auto !important; 
            max-height: none !important; 
            min-height: auto !important;
            overflow: visible !important; 
            border: none !important; 
            border-radius: 0 !important;
            background: #fff !important;
        }
        .report-table { 
            width: 100% !important; 
            border-collapse: collapse !important;
            font-size: 10px !important; 
            margin-bottom: 0 !important;
            table-layout: auto !important;
        }
        .report-table th, .report-table td { 
            border: 1px solid #94a3b8 !important; 
            padding: 5px 6px !important; 
            vertical-align: middle !important;
            color: #000000 !important;
        }
        .report-table thead th { 
            background-color: #f1f5f9 !important; 
            color: #0f172a !important; 
            font-weight: 700 !important;
            position: static !important;
            border-bottom: 2px solid #475569 !important;
        }
        .report-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .ledger-total-strip td { 
            background-color: #0f172a !important; 
            color: #ffffff !important; 
            -webkit-print-color-adjust: exact !important; 
            print-color-adjust: exact !important; 
            font-weight: bold !important;
        }
        .badge {
            border: none !important;
            padding: 0 !important;
            background: transparent !important;
            color: #000000 !important;
            font-weight: normal !important;
            font-size: 10px !important;
        }
    }
</style>

<div class="sale-report-container">

    {{-- DESKTOP FILTER HEADER CARD (d-none d-md-block Standard Pattern) --}}
    <div class="card border-0 shadow-sm mb-2 no-print d-none d-md-block" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <form id="ledgerFormDesk">
                
                {{-- Top Section: Left Title, Mid Dates with Gap, Last Buttons --}}
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-2 pb-2 border-bottom">
                    
                    {{-- Left Title --}}
                    <div class="d-flex align-items-center me-3">
                        <span class="fw-bold text-dark fs-6 text-nowrap" style="letter-spacing: -0.2px;">
                            <i class="fas fa-file-invoice-dollar text-primary me-2"></i>Customer Ledger Report
                        </span>
                    </div>

                    {{-- Mid Dates with Explicit Spacing Gap --}}
                    <div class="d-flex align-items-center me-auto flex-wrap" style="gap: 16px !important;">
                        <div class="d-flex align-items-center gap-1">
                            <label for="start_date_desk" class="sale-filter-label mb-0 ms-1 me-1">Start:</label>
                            <input type="date" name="start_date" id="start_date_desk" class="form-control form-control-sm fw-bold startDateInput" value="2000-01-01" style="height: 32px; width: 135px; font-size: .78rem; border-radius: 6px;">
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <label for="end_date_desk" class="sale-filter-label mb-0 ms-2 me-1">End:</label>
                            <input type="date" name="end_date" id="end_date_desk" class="form-control form-control-sm fw-bold endDateInput" value="{{ date('Y-m-d') }}" style="height: 32px; width: 135px; font-size: .78rem; border-radius: 6px;">
                        </div>
                    </div>

                    {{-- Last Buttons with X-Axis Gap --}}
                    <div class="d-flex align-items-center ms-auto" style="gap: 10px !important;">
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-bold d-inline-flex align-items-center btnSearchTrigger" style="height: 32px; border-radius: 6px; font-size: .78rem; margin-right: 8px !important;">
                            <i class="fas fa-filter me-1"></i> Generate
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm px-3 fw-bold align-items-center btnCombineTrigger" style="display: none; height: 32px; border-radius: 6px; font-size: .78rem; margin-right: 8px !important;" title="Combine Customer + Vendor Ledger">
                            <i class="fas fa-layer-group me-1"></i> <span class="combine-btn-text">Combine</span>
                        </button>
                        <button type="button" class="btn btn-light border btn-sm px-3 fw-bold text-secondary d-inline-flex align-items-center btnResetTrigger" style="height: 32px; border-radius: 6px; font-size: .78rem; margin-right: 8px !important;">
                            <i class="fas fa-undo me-1"></i> Reset
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-bold d-inline-flex align-items-center btnPrintReport" style="height: 32px; border-radius: 6px; font-size: .78rem;">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                    </div>
                </div>

                {{-- Bottom Section: Zone, Customer, Quick Filter --}}
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="zone_id_desk" class="sale-filter-label mb-1">Zone:</label>
                        <select name="zone_id" id="zone_id_desk" class="form-select form-select-sm select2 zoneSelect">
                            <option value="">-- All Zones --</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}">{{ $z->zone }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="customer_id_desk" class="sale-filter-label mb-1">Customer:</label>
                        <select name="customer_id" id="customer_id_desk" class="form-select form-select-sm select2 customerSelect">
                            <option value="all" data-zone="" data-is-both="0">-- All Customers --</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}"
                                        data-zone="{{ $c->zone }}"
                                        data-is-both="{{ !empty($c->is_both) && !empty($c->linked_vendor_id) ? '1' : '0' }}"
                                        data-linked-vendor-id="{{ $c->linked_vendor_id ?? '' }}">
                                    {{ $c->customer_name }}@if(!empty($c->is_both) && !empty($c->linked_vendor_id)) (Both)@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="quick_filter_desk" class="sale-filter-label mb-1 d-block">Quick Filter:</label>
                        <select id="quick_filter_desk" class="form-control form-control-sm quickFilterSelect" style="height: 34px !important; font-size: .78rem; border-radius: 6px !important; border: 1px solid #cbd5e1 !important; background-color: #ffffff !important;">
                            <option value="custom">Custom Range</option>
                            <option value="daily">Daily (Today)</option>
                            <option value="weekly">Weekly (This Week)</option>
                            <option value="monthly">Monthly (This Month)</option>
                            <option value="yearly">Yearly (This Year)</option>
                        </select>
                    </div>
                </div>

            </form>
        </div>
    </div>

    {{-- MOBILE FILTER HEADER CARD (d-md-none With Top Margin to Prevent Navbar Overlap) --}}
    <div class="card border-0 shadow-sm mb-3 no-print d-md-none mt-2" style="border-radius: 12px;">
        <div class="card-body p-3">
            <form id="ledgerFormMob">
                <div class="row g-2">
                    <div class="col-12 mb-1">
                        <span class="fw-bold text-dark fs-6">
                            <i class="fas fa-file-invoice-dollar text-primary me-2"></i>Customer Ledger
                        </span>
                    </div>

                    {{-- 1. Zone --}}
                    <div class="col-12 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">Zone</label>
                        <select name="zone_id" class="form-select form-select-sm select2 zoneSelect">
                            <option value="">-- All Zones --</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}">{{ $z->zone }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 2. Customer --}}
                    <div class="col-12 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">Customer</label>
                        <select name="customer_id" class="form-select form-select-sm select2 customerSelect">
                            <option value="all" data-zone="" data-is-both="0">-- All Customers --</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}"
                                        data-zone="{{ $c->zone }}"
                                        data-is-both="{{ !empty($c->is_both) && !empty($c->linked_vendor_id) ? '1' : '0' }}"
                                        data-linked-vendor-id="{{ $c->linked_vendor_id ?? '' }}">
                                    {{ $c->customer_name }}@if(!empty($c->is_both) && !empty($c->linked_vendor_id)) (Both)@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3. Quick Filter --}}
                    <div class="col-12 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">Quick Filter</label>
                        <select class="form-control form-control-sm quickFilterSelect" style="font-size: 11px; height: 34px !important; border-radius: 6px !important; border: 1px solid #cbd5e1 !important; background-color: #ffffff !important;">
                            <option value="custom">Custom Range</option>
                            <option value="daily">Daily (Today)</option>
                            <option value="weekly">Weekly (This Week)</option>
                            <option value="monthly">Monthly (This Month)</option>
                            <option value="yearly">Yearly (This Year)</option>
                        </select>
                    </div>

                    {{-- 4. Start & End Date --}}
                    <div class="col-6 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">Start Date</label>
                        <input type="date" name="start_date" id="start_date_mob" class="form-control form-control-sm startDateInput" value="2000-01-01" style="font-size: 11px;">
                    </div>
                    <div class="col-6 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">End Date</label>
                        <input type="date" name="end_date" id="end_date_mob" class="form-control form-control-sm endDateInput" value="{{ date('Y-m-d') }}" style="font-size: 11px;">
                    </div>

                    {{-- 5. Full Width Generate & Combine Buttons --}}
                    <div class="col-12 my-2 d-flex gap-2">
                        <button type="button" class="btn btn-primary flex-fill py-2 fw-bold rounded-3 shadow-sm btnSearchTrigger" style="background-color: #3b82f6; border-color: #3b82f6; font-size: 13px;">
                            <i class="fas fa-filter me-1"></i> Generate Report
                        </button>
                        <button type="button" class="btn btn-outline-primary flex-fill py-2 fw-bold rounded-3 shadow-sm btnCombineTrigger" style="display: none; font-size: 13px;">
                            <i class="fas fa-layer-group me-1"></i> <span class="combine-btn-text">Combine</span>
                        </button>
                    </div>

                    {{-- 6. Centralized Reset & Print Actions With Horizontal Gap --}}
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-center gap-2 pt-1" style="gap: 10px !important;">
                            <button type="button" class="btn btn-light border btn-sm flex-fill fw-bold text-secondary btnResetTrigger" style="font-size: 11px; margin-right: 8px !important;">
                                <i class="fas fa-undo me-1"></i> Reset
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill fw-bold btnPrintReport" style="font-size: 11px;">
                                <i class="fas fa-print me-1"></i> Print
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- DESKTOP SUMMARY METRIC PILL BAR (d-none d-md-block) --}}
    <div class="card border-0 shadow-sm mb-2 d-none d-md-block" style="border-radius: 10px; background: #ffffff;">
        <div class="card-body p-2">
            <div class="summary-pill-bar">
                
                <div class="stat-pill" style="background: #f8fafc; border-color: #cbd5e1;">
                    <div class="stat-label text-muted">Opening Balance</div>
                    <div class="stat-val text-dark" id="pillOpeningBalance">Rs 0.00</div>
                </div>

                <div class="stat-pill" style="background: #fef2f2; border-color: #fca5a5;">
                    <div class="stat-label text-danger">Total Debit (Dr)</div>
                    <div class="stat-val text-danger" id="pillTotalDebit">Rs 0.00</div>
                </div>

                <div class="stat-pill" style="background: #f0fdf4; border-color: #86efac;">
                    <div class="stat-label text-success">Total Credit (Cr)</div>
                    <div class="stat-val text-success" id="pillTotalCredit">Rs 0.00</div>
                </div>

                <div class="stat-pill" style="background: #f0f9ff; border-color: #bae6fd;">
                    <div class="stat-label text-info">Net Closing Balance</div>
                    <div class="stat-val text-primary" id="pillClosingBalance">Rs 0.00</div>
                </div>

            </div>
        </div>
    </div>

    {{-- MOBILE SUMMARY METRIC GRID (2 Columns col-6 d-md-none) --}}
    <div class="row g-2 mb-3 d-md-none no-print px-1">
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-wallet text-muted me-1"></i>Opening</span>
                <div class="mob-metric-val text-dark mt-1" id="mobPillOpeningBalance">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-arrow-up text-danger me-1"></i>Debit (Dr)</span>
                <div class="mob-metric-val text-danger mt-1" id="mobPillTotalDebit">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-arrow-down text-success me-1"></i>Credit (Cr)</span>
                <div class="mob-metric-val text-success mt-1" id="mobPillTotalCredit">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-balance-scale text-primary me-1"></i>Closing</span>
                <div class="mob-metric-val text-primary mt-1" id="mobPillClosingBalance">Rs 0.00</div>
            </div>
        </div>
    </div>

    {{-- Report Content Box --}}
    <div id="loader" style="display:none; text-align:center; padding: 20px;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="small text-muted mt-2">Generating Customer Ledger Report…</div>
    </div>

    <div id="ledgerBox" style="display:none;">
        
        {{-- PRINT ONLY HEADER --}}
        <div class="d-none d-print-block print-header-box mb-3" id="printHeaderBox">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                <div>
                    <h3 class="fw-bold text-dark mb-0" style="letter-spacing: -0.5px;">LOGICTECH</h3>
                    <div class="text-uppercase fw-bold text-secondary mb-1" id="printStatementTitle" style="font-size: 12px; letter-spacing: 0.8px;">Customer Ledger Statement</div>
                    <div class="small text-dark" style="font-size: 11px;">
                        <strong id="printPartyLabel">Customer:</strong> <span id="printCustomerName">-</span>
                        <span class="mx-2 text-muted">|</span>
                        <strong>Zone:</strong> <span id="printZoneName">All Zones</span>
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-dark fw-bold mb-1" id="printReportPeriod">Period: - to -</div>
                    <div class="small text-muted" style="font-size: 10px;">Printed: {{ date('d-M-Y h:i A') }}</div>
                </div>
            </div>
            <div class="row g-2 text-center p-2 rounded mb-2" style="background: #f8fafc; border: 1px solid #cbd5e1; font-size: 10.5px;">
                <div class="col-3 border-end">
                    <span class="text-muted d-block small" style="font-size: 9.5px;">OPENING BALANCE</span>
                    <strong class="text-dark" id="printOpeningBal">Rs 0.00</strong>
                </div>
                <div class="col-3 border-end">
                    <span class="text-muted d-block small" style="font-size: 9.5px;">TOTAL DEBIT (DR)</span>
                    <strong class="text-danger" id="printTotalDebit">Rs 0.00</strong>
                </div>
                <div class="col-3 border-end">
                    <span class="text-muted d-block small" style="font-size: 9.5px;">TOTAL CREDIT (CR)</span>
                    <strong class="text-success" id="printTotalCredit">Rs 0.00</strong>
                </div>
                <div class="col-3">
                    <span class="text-muted d-block small" style="font-size: 9.5px;">CLOSING BALANCE</span>
                    <strong class="text-primary" id="printClosingBal">Rs 0.00</strong>
                </div>
            </div>
        </div>

        {{-- Report Sub-Header --}}
        <div class="card border-0 shadow-sm mb-2 rounded-3 bg-white no-print">
            <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="ledgerHeader">
            </div>
        </div>

        {{-- DESKTOP TABLE VIEW (d-none d-md-block) --}}
        <div class="card border-0 shadow-sm mb-3 rounded-3 bg-white d-none d-md-block">
            <div class="card-body p-0">
                <div class="sale-table-wrap">
                    <table class="table table-bordered table-hover align-middle mb-0 report-table">
                        <thead>
                            <tr>
                                <th style="width: 10%;">Date</th>
                                <th style="width: 12%;">Ref / Invoice</th>
                                <th id="customerColHeader" style="width: 16%;">Customer</th>
                                <th>Products / Description</th>
                                <th style="width: 12%;">Debit (Dr)</th>
                                <th style="width: 12%;">Credit (Cr)</th>
                                <th style="width: 14%;">Balance</th>
                            </tr>
                        </thead>
                        <tbody id="ledgerBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- MOBILE CARDS CONTAINER (d-md-none) --}}
        <div class="d-md-none" id="ledgerMobileContainer">
        </div>

    </div>

</div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            if ($('.select2').length > 0) {
                $('.select2').select2({ width: '100%' });
            }

            let allCustomers = $('#customer_id_desk option').clone();
            let combineMode = false;

            function syncCombineButtonUI() {
                let $selOpt = $('#customer_id_desk').find('option:selected');
                let val = $('#customer_id_desk').val();
                let isBoth = val && val !== 'all' && $selOpt.attr('data-is-both') === '1';

                if (isBoth) {
                    $('.btnCombineTrigger').each(function () {
                        $(this).css('display', $(this).hasClass('flex-fill') ? 'block' : 'inline-flex');
                    });
                } else {
                    combineMode = false;
                    $('.btnCombineTrigger').hide();
                }

                if (combineMode) {
                    $('.btnCombineTrigger').removeClass('btn-outline-primary').addClass('btn-primary text-white');
                    $('.combine-btn-text').text('Combined ON');
                } else {
                    $('.btnCombineTrigger').removeClass('btn-primary text-white').addClass('btn-outline-primary');
                    $('.combine-btn-text').text('Combine');
                }
            }

            function getEntryTypeBadge(t) {
                let et = t.entry_type || '';
                if (!et) return '';
                let badgeCls = 'bg-secondary';
                if (et === 'Sale') badgeCls = 'bg-primary';
                else if (et === 'Purchase') badgeCls = 'bg-dark';
                else if (et === 'Receipt') badgeCls = 'bg-success';
                else if (et === 'Payment') badgeCls = 'bg-warning text-dark';
                else if (et.indexOf('Return') !== -1) badgeCls = 'bg-danger';
                else if (et === 'Opening') badgeCls = 'bg-info text-dark';
                return `<span class="badge ${badgeCls} me-1" style="font-size:0.65rem;">${et}</span>`;
            }

            // Sync Inputs between Desktop & Mobile
            $('.startDateInput').on('change', function() { $('.startDateInput').val($(this).val()); });
            $('.endDateInput').on('change', function() { $('.endDateInput').val($(this).val()); });
            $('.zoneSelect').on('change', function() {
                let selectedZone = $(this).val();
                $('.zoneSelect').not(this).val(selectedZone).trigger('change.select2');

                $('.customerSelect').empty();
                allCustomers.each(function() {
                    let optionZone = $(this).attr('data-zone');
                    if ($(this).val() === 'all' || selectedZone === "" || optionZone == selectedZone) {
                        $('.customerSelect').append($(this).clone());
                    }
                });
                $('.customerSelect').val('all').trigger('change.select2');
                combineMode = false;
                syncCombineButtonUI();
            });
            $('.customerSelect').on('change', function() {
                let v = $(this).val();
                $('.customerSelect').not(this).val(v).trigger('change.select2');
                combineMode = false;
                syncCombineButtonUI();
            });
            $('.quickFilterSelect').on('change', function() {
                let val = $(this).val();
                $('.quickFilterSelect').val(val);
                let today = new Date();
                let start = new Date();
                let end = new Date();

                if (val === 'daily') {
                } else if (val === 'weekly') {
                    let day = today.getDay();
                    let diff = today.getDate() - day + (day === 0 ? -6 : 1);
                    start.setDate(diff);
                } else if (val === 'monthly') {
                    start.setDate(1);
                } else if (val === 'yearly') {
                    start.setMonth(0, 1);
                } else if (val === 'custom') {
                    return;
                }

                let formatDate = (d) => {
                    let m = '' + (d.getMonth() + 1), day = '' + d.getDate(), y = d.getFullYear();
                    if (m.length < 2) m = '0' + m;
                    if (day.length < 2) day = '0' + day;
                    return [y, m, day].join('-');
                };

                $('.startDateInput').val(formatDate(start));
                $('.endDateInput').val(formatDate(end));
                loadLedger();
            });

            // Auto-load ledger on page load
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('customer_id')) {
                $('.customerSelect').val(urlParams.get('customer_id')).trigger('change.select2');
                if (urlParams.get('combine') === '1') {
                    combineMode = true;
                }
            }
            syncCombineButtonUI();
            loadLedger();

            $(document).on('click', '.btnSearchTrigger', function() {
                loadLedger();
            });

            $(document).on('click', '.btnCombineTrigger', function() {
                combineMode = !combineMode;
                syncCombineButtonUI();
                loadLedger();
            });

            $('.btnResetTrigger').on('click', function() {
                $('.startDateInput').val('2000-01-01');
                $('.endDateInput').val('{{ date("Y-m-d") }}');
                $('.zoneSelect').val('').trigger('change');
                $('.customerSelect').val('all').trigger('change.select2');
                $('.quickFilterSelect').val('custom');
                combineMode = false;
                syncCombineButtonUI();
                loadLedger();
            });

            $('.btnPrintReport').on('click', () => window.print());

            function loadLedger() {
                let zid = $(".zoneSelect").val();
                let cid = $("#customer_id_desk").val() || $(".customerSelect").val();
                let start = $(".startDateInput").val() || '2000-01-01';
                let end = $(".endDateInput").val() || '{{ date("Y-m-d") }}';

                $("#loader").show();
                $("#ledgerBox").hide();

                $.get("{{ route('report.customer.ledger.fetch') }}", {
                    zone_id: zid,
                    customer_id: cid || 'all',
                    start_date: start,
                    end_date: end,
                    combine: combineMode ? 1 : 0
                }, function(res) {
                    $("#loader").hide();
                    $("#ledgerBox").show();

                    const isCombined = !!res.is_combined;
                    let displayStart = formatDisplayDate(start);
                    let displayEnd = formatDisplayDate(end);

                    // Build Header
                    if (isCombined && res.linked_vendor) {
                        let custBal = parseFloat(res.customer_closing || 0);
                        let vendBal = parseFloat(res.vendor_closing || 0);
                        $("#ledgerHeader").html(`
                            <div>
                                <h6 class="fw-bold text-dark mb-0">
                                    ${res.customer.customer_name}
                                    <span class="badge bg-primary ms-2" style="font-size:0.70rem;">Combined: Customer + Vendor (${res.linked_vendor.name})</span>
                                </h6>
                                <small class="text-muted">
                                    Period: <strong>${displayStart}</strong> to <strong>${displayEnd}</strong>
                                    &nbsp;|&nbsp; Sales (Customer): <strong>Rs ${Math.abs(custBal).toLocaleString(undefined, {minimumFractionDigits: 2})} ${custBal >= 0 ? 'Dr' : 'Cr'}</strong>
                                    &nbsp;|&nbsp; Purchases (Vendor): <strong>Rs ${Math.abs(vendBal).toLocaleString(undefined, {minimumFractionDigits: 2})} ${vendBal >= 0 ? 'Cr' : 'Dr'}</strong>
                                </small>
                            </div>
                            <div>
                                <span class="badge text-white p-2 shadow-sm font-monospace" style="background:#4f46e5 !important;">Combined Statement (Sale + Purchase)</span>
                            </div>
                        `);
                    } else {
                        $("#ledgerHeader").html(`
                            <div>
                                <h6 class="fw-bold text-dark mb-0">${res.customer.customer_name}</h6>
                                <small class="text-muted">Period: <strong>${displayStart}</strong> to <strong>${displayEnd}</strong></small>
                            </div>
                            <div>
                                 <span class="badge bg-primary text-white p-2 shadow-sm font-monospace">Statement of Account</span>
                            </div>
                        `);
                    }

                    let totalDebit = 0;
                    let totalCredit = 0;
                    let lastBalance = parseFloat(res.opening_balance);
                    let openSign = lastBalance >= 0 ? 'Dr' : 'Cr';

                    // Update Top Metrics (Desktop & Mobile)
                    let formattedOpening = 'Rs ' + Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + (isCombined ? (' ' + openSign) : '');
                    $('#pillOpeningBalance, #mobPillOpeningBalance').text(formattedOpening);

                    let showCustomerCol = (!res.customer || !res.customer.id || res.customer.id === 'all');
                    $('#customerColHeader').toggle(showCustomerCol);

                    // Desktop Opening Row
                    let html = `
                        <tr class="bg-light fw-bold">
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            ${showCustomerCol ? '<td class="text-center">-</td>' : ''}
                            <td class="text-start">Opening Balance (B/F)</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end text-dark">
                                Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})} <small class="text-muted">${openSign}</small>
                            </td>
                        </tr>
                    `;

                    let mobHtml = `
                        <div class="mob-card p-2.5 p-2 mb-2 bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark" style="font-size: 12.5px;">Opening Balance (B/F)</strong>
                                <strong class="text-dark" style="font-size: 13px;">Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})} ${openSign}</strong>
                            </div>
                        </div>
                    `;

                    res.transactions.forEach((t, i) => {
                        let debit = t.debit && t.debit > 0 ? parseFloat(t.debit) : 0;
                        let credit = t.credit && t.credit > 0 ? parseFloat(t.credit) : 0;
                        totalDebit += debit;
                        totalCredit += credit;
                        lastBalance = parseFloat(t.balance);

                        let balLabel = lastBalance >= 0 ? 'Dr' : 'Cr';
                        let balClass = lastBalance >= 0 ? 'balance-positive' : 'balance-negative';
                        let custName = t.customer_name || t.party_name || res.customer.customer_name || '-';
                        let typeBadge = isCombined ? getEntryTypeBadge(t) : '';

                        let prodText = (t.products && t.products !== '-') ? t.products : '';
                        let subjText = (t.subject && String(t.subject).trim() !== '') ? String(t.subject).trim() : '';
                        let isSaleInvoiceRow = /^Sale Invoice #/i.test((t.description || '').trim());
                        let detailsHtml = '';

                        if (isSaleInvoiceRow && (prodText || subjText)) {
                            detailsHtml = `${typeBadge}`
                                + (prodText ? `<div class="fw-semibold text-dark" style="font-size: 0.78rem; line-height: 1.35;">${prodText}</div>` : '')
                                + (subjText ? `<div class="text-muted fst-italic" style="font-size: 0.72rem; line-height: 1.3;"><strong class="fst-normal text-secondary">Subj:</strong> ${subjText}</div>` : '');
                        } else {
                            detailsHtml = `${typeBadge}<div class="text-dark" style="font-size: 0.77rem;">${t.description || '-'}</div>`;
                            if (prodText) {
                                detailsHtml += `<div class="fw-semibold text-dark mt-0.5" style="font-size: 0.75rem;">${prodText}</div>`;
                            }
                            if (subjText) {
                                detailsHtml += `<div class="text-muted fst-italic" style="font-size: 0.71rem;"><strong class="fst-normal text-secondary">Subj:</strong> ${subjText}</div>`;
                            }
                        }

                        // Desktop Row
                        html += `
                            <tr>
                                <td class="text-center small text-nowrap">${t.date}</td>
                                <td class="text-center"><span class="badge bg-light text-primary border font-monospace">${t.invoice ?? '-'}</span></td>
                                ${showCustomerCol ? `<td class="fw-bold text-dark">${custName}</td>` : ''}
                                <td class="text-start">${detailsHtml}</td>
                                <td class="text-end text-danger fw-semibold">${debit > 0 ? 'Rs ' + debit.toLocaleString(undefined, {minimumFractionDigits: 2}) : '-'}</td>
                                <td class="text-end text-success fw-semibold">${credit > 0 ? 'Rs ' + credit.toLocaleString(undefined, {minimumFractionDigits: 2}) : '-'}</td>
                                <td class="text-end fw-bold ${balClass}">
                                    Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})} 
                                    <small class="text-muted" style="font-size:0.75em">${balLabel}</small>
                                </td>
                            </tr>
                        `;

                        // Mobile Card
                        mobHtml += `
                            <div class="mob-card p-2.5 p-2 mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <span class="badge bg-light text-primary border font-monospace">${t.invoice ?? 'REF'}</span>
                                        ${typeBadge}
                                    </div>
                                    <small class="text-muted" style="font-size: 10.5px;">${t.date}</small>
                                </div>
                                <div class="mb-1">
                                    <strong class="text-dark d-block" style="font-size: 12.5px;">${custName}</strong>
                                    ${t.products && t.products !== '-' ? `<span class="badge bg-light text-dark border d-inline-block mb-1" style="font-size: 11px; white-space: normal; text-align: left;"><i class="fas fa-box text-primary me-1"></i>${t.products}</span>` : ''}
                                    <small class="text-muted d-block" style="font-size: 11px;">${t.description}</small>
                                </div>
                                <div class="border-top pt-2 mt-1">
                                    <div class="row g-1 text-center" style="font-size: 11px;">
                                        <div class="col-4 border-end">
                                            <span class="text-muted d-block" style="font-size: 10px;">Debit (Dr)</span>
                                            <strong class="text-danger">${debit > 0 ? 'Rs ' + debit.toLocaleString(undefined, {minimumFractionDigits: 2}) : '-'}</strong>
                                        </div>
                                        <div class="col-4 border-end">
                                            <span class="text-muted d-block" style="font-size: 10px;">Credit (Cr)</span>
                                            <strong class="text-success">${credit > 0 ? 'Rs ' + credit.toLocaleString(undefined, {minimumFractionDigits: 2}) : '-'}</strong>
                                        </div>
                                        <div class="col-4">
                                            <span class="text-muted d-block" style="font-size: 10px;">Balance</span>
                                            <strong class="${balClass}">Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})} <small>${balLabel}</small></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    // Totals Color Strip Row (Decent Black & Gold Theme)
                    let balSign = lastBalance >= 0 ? 'Dr' : 'Cr';

                    html += `
                        <tr class="ledger-total-strip">
                            <td colspan="${showCustomerCol ? 4 : 3}" class="text-end align-middle">
                                <span class="fw-bold text-white text-uppercase" style="font-size: 0.82rem; letter-spacing: 0.8px;">
                                    TOTALS:
                                </span>
                            </td>
                            <td class="text-end align-middle">
                                <span class="fw-bold" style="color: #fca5a5; font-size: 0.90rem; white-space: nowrap;">
                                    Rs ${totalDebit.toLocaleString(undefined, {minimumFractionDigits: 2})}
                                </span>
                            </td>
                            <td class="text-end align-middle">
                                <span class="fw-bold" style="color: #86efac; font-size: 0.90rem; white-space: nowrap;">
                                    Rs ${totalCredit.toLocaleString(undefined, {minimumFractionDigits: 2})}
                                </span>
                            </td>
                            <td class="text-end align-middle">
                                <span class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded shadow-sm" style="background: #facc15; color: #000000; font-weight: 800; font-size: 0.88rem; white-space: nowrap;">
                                    <span>Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
                                    <span class="badge bg-black text-warning ms-1 px-1.5 py-0.5 fw-bold" style="font-size: 0.68rem; border-radius: 3px;">${balSign}</span>
                                </span>
                            </td>
                        </tr>
                    `;

                    // Mobile Totals Card (Decent Black & Gold Theme)
                    mobHtml += `
                        <div class="card border-0 shadow-sm mt-3 mb-2" style="border-radius: 10px; background: #0f172a; border: 1.5px solid #eab308 !important; color: #ffffff;">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-secondary">
                                    <span class="fw-bold text-white" style="font-size: 13px; letter-spacing: 0.5px;">TOTALS SUMMARY</span>
                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold">${balSign} (${lastBalance >= 0 ? 'Receivable' : 'Payable'})</span>
                                </div>
                                <div class="row g-1 text-center mb-2" style="font-size: 12px;">
                                    <div class="col-6 border-end border-secondary">
                                        <span class="text-secondary d-block" style="font-size: 10.5px;">Total Debit</span>
                                        <strong style="color: #fca5a5;">Rs ${totalDebit.toLocaleString(undefined, {minimumFractionDigits: 2})}</strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-secondary d-block" style="font-size: 10.5px;">Total Credit</span>
                                        <strong style="color: #86efac;">Rs ${totalCredit.toLocaleString(undefined, {minimumFractionDigits: 2})}</strong>
                                    </div>
                                </div>
                                <div class="p-2 rounded text-center" style="background: #facc15; color: #000000;">
                                    <span class="d-block" style="font-size: 10px; opacity: 0.85; text-transform: uppercase; font-weight: 700;">Net Remaining Balance</span>
                                    <strong style="font-size: 15px; font-weight: 800;">Rs ${Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2})} ${balSign}</strong>
                                </div>
                            </div>
                        </div>
                    `;

                    $("#ledgerBody").html(html);
                    $("#ledgerMobileContainer").html(mobHtml);

                    // Update Top Summary Pills (Desktop & Mobile & Print Header)
                    let formattedDebit   = 'Rs ' + totalDebit.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    let formattedCredit  = 'Rs ' + totalCredit.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    let formattedClosing = 'Rs ' + Math.abs(lastBalance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ' + (lastBalance >= 0 ? 'Dr' : 'Cr');

                    $('#pillTotalDebit, #mobPillTotalDebit').text(formattedDebit);
                    $('#pillTotalCredit, #mobPillTotalCredit').text(formattedCredit);
                    $('#pillClosingBalance, #mobPillClosingBalance').text(formattedClosing);

                    // Update Print Header
                    let selectedZoneText = $('.zoneSelect option:selected').text();
                    if (!selectedZoneText || selectedZoneText.trim() === '' || selectedZoneText.includes('--All')) {
                        selectedZoneText = 'All Zones';
                    }
                    $('#printZoneName').text(selectedZoneText);
                    if (isCombined && res.linked_vendor) {
                        $('#printStatementTitle').text('Combined Party Ledger Statement (Customer + Vendor)');
                        $('#printPartyLabel').text('Party:');
                        $('#printCustomerName').text(`${res.customer.customer_name} (Customer) + ${res.linked_vendor.name} (Vendor)`);
                    } else {
                        $('#printStatementTitle').text('Customer Ledger Statement');
                        $('#printPartyLabel').text('Customer:');
                        $('#printCustomerName').text(res.customer.customer_name);
                    }
                    $('#printReportPeriod').html(`Period: <strong>${displayStart}</strong> to <strong>${displayEnd}</strong>`);
                    $('#printOpeningBal').text(formattedOpening);
                    $('#printTotalDebit').text(formattedDebit);
                    $('#printTotalCredit').text(formattedCredit);
                    $('#printClosingBal').text(formattedClosing);
                }).fail(function() {
                    $("#loader").hide();
                    alert("Error loading report data.");
                });
            }

            function formatDisplayDate(dateStr) {
                if (!dateStr) return '-';
                let d = new Date(dateStr);
                let months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                return d.getDate().toString().padStart(2, '0') + '-' + months[d.getMonth()] + '-' + d.getFullYear();
            }
        });
    </script>
@endsection
