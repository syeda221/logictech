@extends('admin_panel.layout.app')

@section('content')
    <!-- Loader Overlay -->
    <div id="pageLoader"
        class="{{ isset($sale) ? '' : 'd-none' }} position-fixed top-0 start-0 w-100 h-100 d-flex flex-column gap-3 justify-content-center align-items-center"
        style="background: rgba(255,255,255,0.9); z-index: 1055;">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
        <div class="fw-bold text-primary fs-5">Loading Sale Data...</div>
    </div>
    <link href="{{ asset('assets/vendors/bootstrap5/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendors/select2/css/select2.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/flatpickr.min.css') }}" rel="stylesheet" />
    <style>
        /* Compact Flatpickr Calendar Styling */
        .flatpickr-calendar {
            width: 246px !important;
            font-size: 11px !important;
            border: 1.5px solid #bfdbfe !important;
            border-radius: 10px !important;
            box-shadow: 0 8px 24px -4px rgba(37, 99, 235, 0.18) !important;
            font-family: inherit !important;
            background: #ffffff !important;
            padding: 0 !important;
        }
        .flatpickr-calendar .flatpickr-months {
            height: 28px !important;
            background: #2563eb !important;
            border-radius: 8px 8px 0 0 !important;
            align-items: center !important;
        }
        .flatpickr-calendar .flatpickr-month {
            height: 28px !important;
            color: #ffffff !important;
            fill: #ffffff !important;
        }
        .flatpickr-current-month {
            font-size: 11px !important;
            padding: 2px 0 0 0 !important;
            height: 28px !important;
        }
        .flatpickr-current-month .numInputWrapper {
            width: 46px !important;
        }
        .flatpickr-current-month input.cur-year {
            font-size: 11px !important;
            font-weight: 700 !important;
            color: #ffffff !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            font-size: 11px !important;
            font-weight: 700 !important;
            color: #ffffff !important;
            padding: 0 2px !important;
            background: #2563eb !important;
        }
        .flatpickr-months .flatpickr-prev-month, 
        .flatpickr-months .flatpickr-next-month {
            height: 28px !important;
            padding: 4px 8px !important;
            color: #ffffff !important;
            fill: #ffffff !important;
        }
        .flatpickr-months .flatpickr-prev-month svg, 
        .flatpickr-months .flatpickr-next-month svg {
            width: 10px !important;
            height: 10px !important;
            fill: #ffffff !important;
        }
        .flatpickr-weekdays {
            height: 20px !important;
            background: #eff6ff !important;
            border-bottom: 1px solid #dbeafe !important;
        }
        span.flatpickr-weekday {
            font-size: 9.5px !important;
            font-weight: 700 !important;
            color: #1e40af !important;
            line-height: 20px !important;
        }
        .flatpickr-days {
            width: 240px !important;
            padding: 2px !important;
        }
        .dayContainer {
            width: 240px !important;
            min-width: 240px !important;
            max-width: 240px !important;
            padding: 1px !important;
        }
        .flatpickr-day {
            max-width: 31px !important;
            height: 26px !important;
            line-height: 26px !important;
            font-size: 10.5px !important;
            margin: 1px !important;
            border-radius: 5px !important;
            font-weight: 500 !important;
        }
        .flatpickr-day.selected, 
        .flatpickr-day.startRange, 
        .flatpickr-day.endRange {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
            font-weight: 700 !important;
        }
        .flatpickr-day:hover {
            background: #eff6ff !important;
            border-color: #bfdbfe !important;
            color: #1e40af !important;
        }
        .flatpickr-day.today {
            border-color: #2563eb !important;
            font-weight: 700 !important;
        }

        /* Pill Date Wrapper */
        .erp-pill-date-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .erp-pill-date-wrapper input {
            padding-right: 28px !important;
            cursor: pointer !important;
        }
        .erp-pill-date-wrapper .date-icon {
            position: absolute;
            right: 10px;
            pointer-events: none;
            font-size: 0.75rem;
            z-index: 5;
        }

        /* ================= ENTERPRISE ERP DESIGN SYSTEM ================= */
        :root {
            --erp-primary: #2563eb;
            --erp-primary-hover: #1d4ed8;
            --erp-primary-light: #eff6ff;
            --erp-border-blue: #bfdbfe;
            --erp-border-subtle: #dbeafe;
            --erp-text-dark: #0f172a;
            --erp-text-muted: #64748b;
            --erp-text-navy: #1e40af;
            --erp-card-bg: #ffffff;
            --erp-row-hover: #f0f7ff;
        }

        body {
            background-color: #f8fafc !important;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
            color: #1e293b !important;
        }

        .main-container {
            border: 1.5px solid #dbeafe !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 4px rgba(37, 99, 235, 0.04) !important;
            background-color: #ffffff !important;
            padding: 1rem !important;
            max-width: 100%;
        }

        .erp-page-header {
            margin-bottom: 0.85rem;
        }
        .erp-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #0f172a;
            letter-spacing: -0.01em;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .erp-subtitle {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 0;
            font-weight: 400;
        }

        /* Top Panel Card */
        .card-panel {
            background-color: #ffffff !important;
            border: 1.5px solid #dbeafe !important;
            border-radius: 10px !important;
            padding: 0.75rem 0.85rem !important;
            box-shadow: 0 1px 3px rgba(37, 99, 235, 0.03) !important;
        }

        .section-title {
            font-weight: 700 !important;
            text-transform: uppercase;
            font-size: 0.75rem !important;
            letter-spacing: 0.04em !important;
            color: #1e40af !important;
            margin-bottom: 0 !important;
            border-left: 3px solid #2563eb !important;
            padding-left: 8px !important;
            display: flex;
            align-items: center;
        }

        /* Form Labels & Controls */
        .form-label {
            font-size: 0.68rem !important;
            font-weight: 700 !important;
            color: #1e40af !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            margin-bottom: 0.25rem !important;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .form-control,
        .form-select {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 50px !important;
            padding: 0.25rem 0.75rem !important;
            font-weight: 500 !important;
            color: #0f172a !important;
            background-color: #ffffff !important;
            transition: all 0.15s ease-in-out !important;
            height: 34px !important;
            font-size: 0.78rem !important;
        }

        .form-control:hover,
        .form-select:hover {
            border-color: #60a5fa !important;
            background-color: #f8fbff !important;
        }

        .form-control:focus,
        .form-select:focus,
        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
            background-color: #ffffff !important;
            outline: none !important;
        }

        .input-readonly,
        input[readonly].input-readonly {
            background-color: #eff6ff !important;
            border-color: #bfdbfe !important;
            color: #1e40af !important;
            font-weight: 700 !important;
            cursor: not-allowed !important;
        }

        /* Pill Group for Invoice Prefix & Number */
        .erp-pill-group {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 50px !important;
            overflow: hidden !important;
            display: flex !important;
            align-items: center !important;
            background: #ffffff !important;
            height: 34px !important;
            transition: all 0.15s ease-in-out !important;
        }
        .erp-pill-group:hover {
            border-color: #60a5fa !important;
        }
        .erp-pill-group:focus-within {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
        }
        .erp-pill-group .btn-prefix {
            background-color: #2563eb !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 50px 0 0 50px !important;
            height: 100% !important;
            padding: 0 10px !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            display: flex !important;
            align-items: center !important;
            gap: 4px !important;
        }
        .erp-pill-group .btn-prefix:hover {
            background-color: #1d4ed8 !important;
        }
        .erp-pill-group .input-inv {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background-color: #eff6ff !important;
            font-family: monospace !important;
            font-weight: 700 !important;
            color: #1e40af !important;
            text-align: center !important;
            height: 100% !important;
            padding: 0 6px !important;
            font-size: 0.80rem !important;
            flex-grow: 1 !important;
            min-width: 65px !important;
            outline: none !important;
        }
        .erp-pill-group .btn-refresh {
            background-color: #eff6ff !important;
            color: #2563eb !important;
            border: none !important;
            border-left: 1px solid #bfdbfe !important;
            border-radius: 0 50px 50px 0 !important;
            height: 100% !important;
            padding: 0 10px !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .erp-pill-group .btn-refresh:hover {
            background-color: #dbeafe !important;
            color: #1d4ed8 !important;
        }

        /* Pill Style Action Buttons */
        .btn-erp-pill-primary {
            background-color: #2563eb !important;
            border: 1px solid #1d4ed8 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            font-size: 0.75rem !important;
            border-radius: 50px !important;
            height: 32px !important;
            padding: 0 14px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 5px !important;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25) !important;
            transition: all 0.15s ease !important;
            white-space: nowrap !important;
            cursor: pointer;
        }
        .btn-erp-pill-primary:hover {
            background-color: #1d4ed8 !important;
            transform: translateY(-1px);
            box-shadow: 0 3px 6px -1px rgba(37, 99, 235, 0.35) !important;
            color: #ffffff !important;
        }

        .btn-erp-pill-outline {
            background-color: #ffffff !important;
            border: 1.5px solid #bfdbfe !important;
            color: #1e40af !important;
            font-weight: 600 !important;
            font-size: 0.75rem !important;
            border-radius: 50px !important;
            height: 32px !important;
            padding: 0 12px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 5px !important;
            transition: all 0.15s ease !important;
            white-space: nowrap !important;
            cursor: pointer;
        }
        .btn-erp-pill-outline:hover {
            background-color: #eff6ff !important;
            border-color: #3b82f6 !important;
            color: #1d4ed8 !important;
        }

        /* Table & Grid System */
        .table-responsive {
            border: 1.5px solid #bfdbfe !important;
            border-radius: 8px !important;
            overflow-x: auto !important;
            overflow-y: visible !important;
            box-shadow: none !important;
            background-color: #ffffff;
        }

        .sales-table {
            border-collapse: collapse !important;
            margin-bottom: 0 !important;
            width: 100%;
        }

        .sales-table thead th {
            background-color: #eff6ff !important;
            color: #1e40af !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            font-size: 0.70rem !important;
            letter-spacing: 0.04em;
            padding: 0.45rem 0.35rem !important;
            border: 1px solid #bfdbfe !important;
            border-bottom: 2px solid #60a5fa !important;
            vertical-align: middle !important;
            text-align: center;
            white-space: nowrap;
        }

        .sales-table tbody td {
            border: 1px solid #dbeafe !important;
            padding: 0 !important;
            background-color: #ffffff;
            vertical-align: middle !important;
        }

        .sales-table tbody tr:hover td {
            background-color: #f0f7ff !important;
        }

        /* Table Grid Inputs */
        .sales-table tbody .form-control,
        .sales-table tbody .form-select {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            height: 28px !important;
            margin: 0 !important;
            padding: 1px 4px !important;
            width: 100% !important;
            background-color: transparent !important;
            text-align: center;
            color: #1e293b !important;
            font-weight: 500 !important;
            font-size: 0.76rem !important;
        }

        .sales-table tbody .form-control:focus,
        .sales-table tbody .form-select:focus {
            outline: none !important;
            background-color: #eff6ff !important;
            box-shadow: inset 0 0 0 1.5px #2563eb !important;
        }

        /* Specifications Sub-row Inputs (Clear Crisp Borders & Clean UI) */
        .sales-table tbody .specs-subrow input.form-control,
        .sales-table tbody .specs-subrow select.form-control {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 6px !important;
            background-color: #ffffff !important;
            text-align: left !important;
            padding: 4px 10px !important;
            height: 32px !important;
            font-size: 0.78rem !important;
            color: #1e293b !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transition: all 0.2s ease !important;
        }

        .sales-table tbody .specs-subrow textarea.form-control,
        .sales-table tbody .specs-subrow textarea {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 6px !important;
            background-color: #ffffff !important;
            text-align: left !important;
            padding: 8px 12px !important;
            font-size: 0.80rem !important;
            color: #1e293b !important;
            line-height: 1.5 !important;
            min-height: 85px !important;
            height: 95px;
            resize: vertical !important;
            overflow-y: auto !important;
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .sales-table tbody .specs-subrow .form-control:hover {
            border-color: #94a3b8 !important;
        }

        .sales-table tbody .specs-subrow .form-control:focus {
            border-color: #2563eb !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
            outline: none !important;
        }

        .sales-table tbody .specs-subrow .form-control::placeholder {
            color: #94a3b8 !important;
            font-size: 0.75rem !important;
            font-style: italic;
        }

        .sales-table tbody .input-readonly,
        .sales-table tbody input[readonly],
        .sales-table tbody select[disabled] {
            background-color: #f8fafc !important;
            cursor: not-allowed !important;
            color: #475569 !important;
            font-weight: 600 !important;
        }

        /* Select2 Specific flat borderless styling */
        .sales-table tbody .select2-container--default .select2-selection--single {
            height: 28px !important;
            padding: 0 !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background-color: transparent !important;
            display: flex;
            align-items: center;
        }

        .sales-table tbody .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
            padding-left: 6px !important;
            padding-right: 16px !important;
            font-size: 0.76rem !important;
            color: #1e293b !important;
            font-weight: 500 !important;
            text-align: left !important;
        }

        .sales-table tbody .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 28px !important;
            right: 4px !important;
        }

        .sales-table tbody .select2-container--default.select2-container--focus .select2-selection--single {
            background-color: #eff6ff !important;
            box-shadow: inset 0 0 0 1.5px #2563eb !important;
        }

        /* Discount Input Wrapper */
        .sales-table tbody .discount-wrapper {
            display: flex !important;
            align-items: stretch !important;
            width: 100% !important;
            height: 28px !important;
            gap: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .sales-table tbody .discount-wrapper .discount-value {
            flex-grow: 1 !important;
            border: none !important;
            border-radius: 0 !important;
            height: 100% !important;
            text-align: center;
            background-color: transparent !important;
            padding: 1px 3px !important;
        }
        .sales-table tbody .discount-wrapper .discount-toggle {
            border: none !important;
            border-radius: 0 !important;
            background-color: #eff6ff !important;
            color: #1e40af !important;
            font-weight: 700 !important;
            font-size: 0.70rem !important;
            width: 24px !important;
            min-width: 24px !important;
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 !important;
            cursor: pointer !important;
            border-left: 1px solid #bfdbfe !important;
        }
        .sales-table tbody .discount-wrapper .discount-toggle:hover {
            background-color: #dbeafe !important;
            color: #1d4ed8 !important;
        }

        .sales-table tfoot td {
            background-color: #eff6ff !important;
            border: 1px solid #bfdbfe !important;
            border-top: 2px solid #60a5fa !important;
            padding: 4px 8px !important;
            font-weight: 700 !important;
            color: #1e40af !important;
            font-size: 0.80rem !important;
        }

        /* Summary & Side Panels */
        .erp-icon-badge {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1rem;
            box-shadow: 0 3px 8px rgba(37, 99, 235, 0.28);
            flex-shrink: 0;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.9; }
            50% { transform: scale(1.3); opacity: 0.4; }
            100% { transform: scale(0.95); opacity: 0.9; }
        }
        .pulse-dot {
            width: 7px;
            height: 7px;
            background-color: #2563eb;
            border-radius: 50%;
            display: inline-block;
            animation: pulse-ring 2s infinite ease-in-out;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            border-bottom: 1px dashed #dbeafe;
            font-size: 0.80rem;
        }
        .summary-row:last-child {
            border-bottom: none;
        }
        .summary-val-net {
            font-weight: 800;
            color: #2563eb;
            font-size: 1.15rem;
            font-family: monospace;
        }
        .summary-val-change {
            background: #fef2f2;
            color: #dc2626;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid #fecaca;
            font-size: 0.95rem;
            font-family: monospace;
        }

        .bottom-summary-strip {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important;
            border: 1px solid #334155 !important;
            border-radius: 12px !important;
            padding: 10px 18px !important;
            margin-top: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            flex-wrap: wrap !important;
            gap: 12px !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25) !important;
            color: #f8fafc !important;
        }

        .summary-strip-label {
            font-size: 0.74rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            color: #94a3b8 !important;
        }

        .text-emerald {
            color: #34d399 !important;
        }
        .text-coral {
            color: #f87171 !important;
        }

        .btn-save-complete {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            border-radius: 8px !important;
            padding: 8px 20px !important;
            font-size: 0.88rem !important;
            border: none !important;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.3) !important;
            transition: all 0.2s ease !important;
            cursor: pointer;
        }
        .btn-save-complete:hover {
            background: linear-gradient(135deg, #047857 0%, #059669 100%) !important;
            transform: translateY(-1px);
            box-shadow: 0 5px 14px rgba(16, 185, 129, 0.45) !important;
            color: #ffffff !important;
        }

        .pos-product-card {
            background: #ffffff;
            border: 1.5px solid #dbeafe;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.15s ease;
        }
        .pos-product-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.1);
            background-color: #f8fbff;
        }
        .pos-product-img {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #bfdbfe;
        }
        .pos-product-info {
            flex: 1;
            margin-left: 8px;
            margin-right: 8px;
            overflow: hidden;
        }
        .pos-product-name {
            font-size: 0.78rem;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pos-product-sub {
            font-size: 0.68rem;
            color: #64748b;
        }
        .pos-product-price {
            font-size: 0.78rem;
            font-weight: 700;
            color: #0f172a;
            text-align: right;
            font-family: monospace;
        }
        .pos-product-add-btn {
            width: 26px;
            height: 26px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            background: #2563eb;
            color: #fff;
            border: none;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.15s;
        }
        .pos-product-add-btn:hover {
            background: #1d4ed8;
            color: #fff;
        }

        .badge-stock-green {
            background-color: #ecfdf5 !important;
            color: #047857 !important;
            font-weight: 700 !important;
            border: 1px solid #a7f3d0 !important;
            padding: 2px 6px !important;
            border-radius: 4px !important;
            font-size: 0.7rem !important;
        }

        /* Customer input select2 alignment - Pill Style */
        #customerInputWrapper {
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
            width: 100% !important;
        }
        #customerInputWrapper .select2-container {
            width: 100% !important;
            flex-grow: 1 !important;
        }
        #customerInputWrapper .select2-container--default .select2-selection--single {
            height: 34px !important;
            min-height: 34px !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            border: 1.5px solid #bfdbfe !important;
            border-radius: 50px !important;
            background-color: #ffffff !important;
            transition: all 0.15s ease-in-out !important;
        }
        #customerInputWrapper .select2-container--default .select2-selection--single:hover {
            border-color: #60a5fa !important;
            background-color: #f8fbff !important;
        }
        #customerInputWrapper .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
            background-color: #ffffff !important;
        }
        #customerInputWrapper .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 32px !important;
            padding-left: 14px !important;
            padding-right: 24px !important;
            font-size: 0.78rem !important;
            color: #1e293b !important;
            font-weight: 500 !important;
        }
        #customerInputWrapper .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 32px !important;
            top: 0 !important;
            right: 8px !important;
        }
        #btnHeaderAddCustomer {
            height: 34px !important;
            border-radius: 50px !important;
            padding: 0 14px !important;
            font-size: 0.76rem !important;
            font-weight: 600 !important;
            white-space: nowrap !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
        }
        .btn-walkin-toggle {
            background-color: #fef3c7 !important;
            border: 1.5px solid #f59e0b !important;
            color: #92400e !important;
            font-weight: 700 !important;
            font-size: 0.75rem !important;
            border-radius: 50px !important;
            height: 34px !important;
            padding: 0 14px !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-walkin-toggle:hover, .btn-walkin-toggle.active {
            background-color: #fde68a !important;
            color: #78350f !important;
            border-color: #d97706 !important;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25) !important;
        }
    </style>

    <div class="container-fluid py-2 px-2">
        <div class="main-container bg-white mx-auto">

            <div id="alertBox" class="alert d-none mb-2" role="alert" style="padding:6px 12px; font-size:0.78rem;"></div>

            <form id="saleForm" autocomplete="off">
                @csrf
                <input type="hidden" id="booking_id" name="booking_id" value="">
                <input type="hidden" id="action" name="action" value="sale">

                @if(isset($fromQuotation) && $fromQuotation)
                    <input type="hidden" name="from_quotation_id" value="{{ $fromQuotation->id }}">
                    <div class="alert alert-info py-2 px-3 mb-2 d-flex align-items-center justify-content-between rounded-3" style="font-size: 0.82rem;">
                        <div>
                            <i class="fas fa-info-circle me-1"></i> Pre-loaded from <strong>Quotation #{{ $fromQuotation->quote_no }}</strong>. Saving will book this order and mark the quotation as converted.
                        </div>
                        <a href="{{ route('quotations.show', $fromQuotation->id) }}" target="_blank" class="text-decoration-none fw-bold">View Quote</a>
                    </div>
                @endif

                {{-- TOP HEADER BAR --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 erp-page-header">
                    <div class="d-flex align-items-center gap-2.5">
                        <a href="{{ route('sale.index') }}" class="btn btn-erp-pill-outline" title="Back to Sales">
                            <i class="fas fa-arrow-left"></i> <span>Back</span>
                        </a>
                        <div class="d-flex align-items-center gap-2">
                            <div class="erp-icon-badge">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div>
                                <h4 class="erp-title mb-0">
                                    <span id="pageMainHeading">New Sale / Booking</span>
                                </h4>
                                <p class="erp-subtitle">Executive order generation, instant booking ledger, and multi-format dispatch invoicing</p>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Invoice Title Field -->
                        <div class="d-flex align-items-center gap-1">
                            <span class="text-muted fw-bold text-uppercase" style="font-size:0.72rem; letter-spacing:0.03em; white-space:nowrap;">Inv Title:</span>
                            <input type="text" 
                                   name="invoice_title" 
                                   id="inputInvoiceTitle" 
                                   list="invoiceTitleSuggestions" 
                                   class="form-control form-control-sm fw-bold" 
                                   value="{{ old('invoice_title', 'Invoice') }}" 
                                   placeholder="Invoice" 
                                   style="height: 32px; font-size: 0.80rem; width: 145px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #1e3a8a;">
                            <datalist id="invoiceTitleSuggestions">
                                <option value="Invoice">
                                <option value="Quotation">
                                <option value="Sales Tax Invoice">
                                <option value="Proforma Invoice">
                                <option value="Commercial Invoice">
                                <option value="Delivery Challan">
                            </datalist>
                        </div>

                        <!-- Invoice / Order No Pill Widget in Header -->
                        <div class="d-flex align-items-center gap-1">
                            <span class="text-muted fw-bold text-uppercase" style="font-size:0.72rem; letter-spacing:0.03em;">Invoice:</span>
                            <div class="erp-pill-group" style="height: 32px; box-shadow: 0 1px 3px rgba(37, 99, 235, 0.08);">
                                <button class="btn dropdown-toggle btn-prefix py-0 px-2 fw-bold" 
                                        type="button" 
                                        id="btnInvoicePrefix" 
                                        data-bs-toggle="dropdown" 
                                        aria-expanded="false"
                                        style="font-size:0.75rem; height:100%;">
                                    <span id="activePrefixLabel">{{ $activePrefix ?? 'INV' }}</span>
                                </button>
                                <ul class="dropdown-menu shadow-lg p-1 border-0" id="dropdownInvoiceSeriesList" aria-labelledby="btnInvoicePrefix" style="min-width: 155px; font-size: 0.78rem; z-index: 1050;">
                                    @if(isset($allSeries) && count($allSeries) > 0)
                                        @foreach($allSeries as $s)
                                            <li>
                                                <a class="dropdown-item fw-bold {{ ($activePrefix ?? 'INV') == $s->prefix ? 'text-primary active bg-light' : '' }}" 
                                                   href="#" 
                                                   data-prefix="{{ $s->prefix }}" 
                                                   data-next="{{ $s->next_number }}" 
                                                   data-padding="{{ $s->padding }}">
                                                    @if(($activePrefix ?? 'INV') == $s->prefix) <i class="fas fa-check text-primary me-1"></i> @endif 
                                                    {{ $s->prefix }} <span class="text-muted small font-monospace">({{ $s->padding }}d)</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    @else
                                        <li><a class="dropdown-item fw-bold text-primary active bg-light" href="#" data-prefix="INV"><i class="fas fa-check text-primary me-1"></i> INV (4d)</a></li>
                                    @endif
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <a class="dropdown-item fw-bold text-primary d-flex align-items-center gap-1" href="#" id="btnOpenAddSeriesModal">
                                             <i class="fas fa-plus-circle me-1"></i> Add Series
                                        </a>
                                    </li>
                                </ul>

                                <input type="text" class="input-inv fw-bold font-monospace" name="Invoice_no" id="inputInvoiceNo" value="{{ $nextInvoiceNumber }}" readonly style="font-size:0.80rem; width: 95px; text-align:center;">

                                <button class="btn-refresh py-0 px-2" 
                                        type="button" 
                                        id="btnRefreshInvoiceNo" 
                                        title="Regenerate Invoice Number"
                                        style="font-size:0.75rem;">
                                    <i class="fas fa-sync-alt" id="iconRefreshInvoice"></i>
                                </button>
                            </div>
                        </div>

                        <button type="button" class="btn btn-erp-pill-outline" title="Fullscreen" onclick="document.documentElement.requestFullscreen()"><i class="fas fa-expand"></i></button>
                    </div>
                </div>

                <!-- TOP INFORMATION PANEL (PILL TOOLBAR LAYOUT) -->
                <div class="card-panel mb-2">
                    <div class="d-flex flex-wrap align-items-end gap-3 w-100">
                        <!-- Customer & Add Customer Button (WIDE & PROMINENT) -->
                        <div style="flex: 2.5 1 320px; min-width: 260px;">
                            <label class="form-label mb-1"><i class="fas fa-user text-primary me-1"></i>Customer</label>
                            <div id="customerInputWrapper">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <input type="text" class="form-control fw-bold d-none" name="walkin_name" id="walkinNameInput" placeholder="Enter Customer Name...">
                                    <select class="form-select" id="customerSelect" name="customer" style="width:100%">
                                        <option value=""></option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-walkin-toggle flex-shrink-0" id="btnToggleWalkin" title="Toggle Walk In Customer">
                                    <i class="fas fa-walking"></i> <span>walk in customer</span>
                                </button>
                                <button type="button" class="btn btn-erp-pill-primary flex-shrink-0" id="btnHeaderAddCustomer" data-bs-toggle="modal" data-bs-target="#addCustomerModal" data-toggle="modal" data-target="#addCustomerModal" title="Add New Customer">
                                    <i class="fas fa-plus-circle"></i> <span>Add Customer</span>
                                </button>
                                <input type="hidden" id="walkinToggle" name="is_walkin" value="0">
                            </div>
                        </div>

                        <!-- Order Date (Auto-Fetched: Compact with Calendar Icon) -->
                        <div style="width: 145px; min-width: 140px; flex-shrink: 0;">
                            <label class="form-label"><i class="fas fa-calendar-alt text-primary me-1"></i>Order Date</label>
                            <div class="erp-pill-date-wrapper">
                                <input type="text" name="sale_date" class="form-control datepicker-custom text-center fw-bold bg-white" id="displayDateInput" value="{{ isset($fromQuotation) && $fromQuotation->quotation_date ? \Carbon\Carbon::parse($fromQuotation->quotation_date)->format('Y-m-d') : date('Y-m-d') }}">
                                <i class="fas fa-calendar-alt text-primary date-icon"></i>
                            </div>
                        </div>

                        <!-- Estimated Delivery Date (Auto-Fetched: Compact with Calendar Icon) -->
                        <div style="width: 145px; min-width: 140px; flex-shrink: 0;">
                            <label class="form-label"><i class="fas fa-clock text-warning me-1"></i>Est. Deliv</label>
                            <div class="erp-pill-date-wrapper">
                                <input type="text" name="estimated_delivery_date" class="form-control datepicker-custom text-center fw-bold bg-white" id="estDeliveryDateInput" value="{{ isset($fromQuotation) && $fromQuotation->estimated_delivery_date ? \Carbon\Carbon::parse($fromQuotation->estimated_delivery_date)->format('Y-m-d') : date('Y-m-d', strtotime('+15 days')) }}" placeholder="YYYY-MM-DD">
                                <i class="fas fa-calendar-day text-warning date-icon"></i>
                            </div>
                        </div>

                        <!-- Hidden fields for status & delivery date -->
                        <input type="hidden" name="order_status" id="orderStatusSelect" value="pending">
                        <input type="hidden" name="delivery_date" id="actualDeliveryDateInput" value="">

                        <!-- Subject (Formerly Remarks) -->
                        <div style="flex: 1.5 1 180px; min-width: 150px;">
                            <label class="form-label"><i class="fas fa-file-alt text-primary me-1"></i>Subject</label>
                            <input type="text" class="form-control" name="reference" id="remarks" value="{{ isset($fromQuotation) && !empty($fromQuotation->reference) ? $fromQuotation->reference : '' }}" placeholder="e.g. Induction Heater Order / Subject">
                        </div>

                        <!-- Quick Save / Book Order Button (Hidden) -->
                        <div class="d-none">
                            <button type="button" class="btn btn-erp-pill-primary fw-bold" id="btnHeaderSaveSale" style="height: 34px; padding: 0 16px;">
                                <i class="fas fa-bookmark me-1"></i>Book Order
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Hidden fields for backend --}}
                <input type="hidden" id="address" name="address">
                <input type="hidden" id="tel" name="tel">
                <input type="hidden" id="previousBalance" value="0">
                <input type="hidden" id="rangeBalance" value="0">

                <!-- 2-COLUMN RESPONSIVE POS LAYOUT -->
                <div class="row g-2 align-items-stretch">
                    <!-- LEFT MAIN AREA: Items Grid Table (col-lg-8 col-xl-9) -->
                    <div class="col-lg-8 col-xl-9">
                        <div class="card-panel d-flex flex-column h-100 p-2 bg-white" style="border-radius:10px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="section-title mb-0" style="font-size:0.78rem;">Order Items (<span id="itemsRowCount">0</span>)</div>
                                    <button type="button" class="btn btn-erp-pill-outline py-0 px-2 fw-bold" id="btnOpenQuickProducts" data-bs-toggle="offcanvas" data-bs-target="#quickProductsOffcanvas" data-toggle="offcanvas" data-target="#quickProductsOffcanvas" style="height: 28px; font-size:0.72rem;">
                                        <i class="fas fa-th me-1"></i>Quick Products Panel
                                    </button>
                                </div>
                                <div class="d-flex gap-1 align-items-center">
                                    <button type="button" class="btn btn-erp-pill-outline py-1 px-3 fw-bold" id="btnOpenCreateProduct" data-bs-toggle="modal" data-bs-target="#quickAddProductModal" data-toggle="modal" data-target="#quickAddProductModal" style="height: 30px; font-size:0.75rem;">
                                        <i class="fas fa-bolt text-warning me-1"></i>Create Product
                                    </button>
                                    <button type="button" class="btn btn-erp-pill-primary py-1 px-3 fw-bold" id="btnAdd" style="height: 30px; font-size:0.75rem;">
                                        <i class="fas fa-plus me-1"></i>Add Row
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive flex-grow-1" style="overflow-x: auto; overflow-y: visible;">
                                <table class="table table-bordered sales-table mb-0" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th style="width:25px;" class="text-center">#</th>
                                            <th class="col-product" style="min-width: 140px; width: 220px;">PRODUCT / SPECIFICATIONS</th>
                                            <th class="col-model" style="width: 85px;">MODEL</th>
                                            <th class="col-stock d-none" style="width: 55px;">STOCK</th>
                                            <th class="col-qty" style="width: 55px;">QTY</th>
                                            <th class="col-pieces" style="width: 45px;">UNIT</th>
                                            <th class="col-price-p" style="width: 85px;">PRICE</th>
                                            <th class="col-disc" style="width: 75px;">DISCOUNT</th>
                                            <th class="col-tax" style="width: 110px;">GST %</th>
                                            <th class="col-amount" style="width: 90px;">AMOUNT</th>
                                            <th class="col-action" style="width: 30px;">×</th>
                                        </tr>
                                    </thead>
                                    <tbody id="salesTableBody">
                                        @if(isset($fromQuotation) && $fromQuotation && $fromQuotation->items && count($fromQuotation->items) > 0)
                                            @foreach($fromQuotation->items as $idx => $qItem)
                                                @php
                                                    $prod = $qItem->product ?: \App\Models\Product::where('item_name', $qItem->product_name)->first();
                                                    $prodId = $qItem->product_id ?: optional($prod)->id;
                                                    $hasSpecs = !empty($qItem->technical_name) || !empty($qItem->technical_specs) || !empty($qItem->technical_remarks) || !empty($qItem->model) || !empty($qItem->brand_name);
                                                    $unitName = !empty($qItem->unit_name) ? $qItem->unit_name : (optional($qItem->unit)->name ?? (optional($prod)->unit->name ?? 'Pcs'));
                                                    $priceVal = (float)$qItem->price;
                                                    $qtyVal = (float)($qItem->qty > 0 ? $qItem->qty : ($qItem->total_pieces ?? 1));
                                                    $discPct = (float)$qItem->discount_percent;
                                                    $discAmt = (float)$qItem->discount_amount;
                                                    $taxPct = (float)$qItem->tax_percent;
                                                    $taxAmt = (float)$qItem->tax_amount;
                                                    $rowTotal = (float)$qItem->total;
                                                    $grossVal = $qtyVal * $priceVal;
                                                    $modelVal = $qItem->model ?? (optional($prod)->model ?? '');
                                                @endphp
                                                <tr data-size_mode="by_pieces" data-pieces_per_box="1">
                                                    <!-- # ROW INDEX -->
                                                    <td class="text-center fw-bold text-muted row-index" style="vertical-align:middle; font-size:0.75rem;">{{ $loop->iteration }}</td>

                                                    <!-- PRODUCT / SPECIFICATIONS -->
                                                    <td class="col-product">
                                                        <select class="form-select product" style="width:100%">
                                                            <option value="{{ $prodId ?: $qItem->product_name }}" selected>
                                                                {{ $qItem->product_name }}
                                                            </option>
                                                        </select>
                                                        <input type="hidden" class="product-id-hidden" name="product_id[]" value="{{ $prodId }}">
                                                        <input type="hidden" class="variant-data-hidden" name="color[]" value="{{ $qItem->color ?? '' }}">
                                                        <input type="hidden" class="item-code-display" value="{{ optional($prod)->item_code ?? '' }}">
                                                        <input type="hidden" class="size-h" value="{{ optional($prod)->height ?? '-' }}">
                                                        <input type="hidden" class="size-w" value="{{ optional($prod)->width ?? '-' }}">
                                                        <input type="hidden" class="size-mode-text" value="by_pieces">
                                                        <input type="hidden" class="serial-no-input" name="serial_no[]" value="{{ $qItem->serial_no ?? '' }}">
                                                        <div class="mt-1 d-flex align-items-center gap-1">
                                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1.5 btn-toggle-specs" style="font-size: 0.68rem; height: 20px; border-radius: 4px;" title="Enter Specifications & Details Manually">
                                                                <i class="fas fa-sliders-h me-1"></i>+ Specs / Details <i class="fas fa-chevron-down ms-0.5 arrow-icon"></i>
                                                            </button>
                                                            <span class="badge bg-light text-primary border specs-filled-badge {{ $hasSpecs ? '' : 'd-none' }}" style="font-size: 0.65rem;">Specs Added</span>
                                                        </div>
                                                    </td>

                                                    <!-- MODEL -->
                                                    <td class="col-model">
                                                        <input type="text" class="form-control model-input text-center fw-semibold" name="model[]" value="{{ $modelVal }}" placeholder="e.g. LTZ-35KW">
                                                    </td>

                                                    <!-- STOCK (HIDDEN) -->
                                                    <td class="col-stock d-none">
                                                        <input type="text" class="form-control stock text-center input-readonly" readonly tabindex="-1" value="0">
                                                        <input type="hidden" class="warehouse" name="warehouse_id[]" value="{{ auth()->user()->warehouse_id ?? 1 }}">
                                                        <input type="hidden" class="variant-stock-value">
                                                    </td>

                                                    <!-- QTY -->
                                                    <td style="width:55px;min-width:55px;" class="col-qty-wrapper">
                                                        <div class="d-flex align-items-center gap-1">
                                                            <input type="number" step="any" class="form-control carton-qty text-center fw-bold" name="carton_qty[]" value="{{ $qtyVal }}" min="0" style="flex: 1; min-width: 0; height: 26px; font-size: 0.85rem; padding: 1px 4px;">
                                                            <button type="button" class="btn btn-sm btn-outline-primary qty-unit-toggle px-1 py-0 d-none" 
                                                                    data-unit-mode="main" title="Toggle Unit" style="font-size: 0.65rem; height: 26px; min-width: 28px; font-weight: 700; border-radius: 4px; flex-shrink: 0;">
                                                                Kg
                                                            </button>
                                                        </div>
                                                        <input type="hidden" class="hidden-sub-unit-mode" name="sub_unit_mode[]" value="main">
                                                    </td>

                                                    <!-- Loose Pieces (hidden) -->
                                                    <td style="width:70px;min-width:70px;" class="d-none">
                                                        <input type="number" class="form-control loose-pcs-input text-end" name="loose_qty[]" value="0" min="0">
                                                    </td>

                                                    <!-- UNIT (Display - readonly) -->
                                                    <td class="col-pieces">
                                                        <input type="text" class="form-control unit-display text-center input-readonly" readonly tabindex="-1" placeholder="Pcs" value="{{ $unitName }}">
                                                        <input type="hidden" class="total-pieces" name="total_pieces[]" value="{{ $qtyVal }}">
                                                        <input type="hidden" class="sales-qty" name="qty[]" value="{{ $qtyVal }}">
                                                        <input type="hidden" class="pack-qty" name="pack_qty[]" value="1">
                                                    </td>
                                                 
                                                    <!-- PRICE (EDITABLE) -->
                                                    <td class="col-price-p">
                                                        <div class="d-flex align-items-center gap-1">
                                                            <input type="text" class="form-control visible-price text-end fw-bold" name="visible_price[]" value="{{ number_format($priceVal, 2, '.', '') }}" placeholder="0" style="flex: 1; min-width: 0;">
                                                            <button type="button" class="btn btn-sm btn-outline-primary price-mode-row-toggle px-1 py-0" 
                                                                    data-mode="retail" title="Retail Mode" style="font-size: 0.65rem; height: 24px; min-width: 20px; font-weight: bold;">
                                                                R
                                                            </button>
                                                        </div>
                                                        <input type="hidden" class="price-per-piece" name="price_per_piece[]" value="{{ number_format($priceVal, 2, '.', '') }}">
                                                        <input type="hidden" class="retail-price" value="{{ number_format($priceVal, 2, '.', '') }}">
                                                        <input type="hidden" class="wholesale-price" value="{{ number_format($priceVal, 2, '.', '') }}">
                                                        <input type="hidden" class="weight-per-piece" value="0">
                                                    </td>

                                                    <!-- DISCOUNT -->
                                                    <td class="col-disc">
                                                        @php
                                                            $isDiscPct = ($discPct > 0 && ($discAmt <= 0 || round(($grossVal * $discPct) / 100, 2) == round($discAmt, 2)));
                                                            $discountMode = $isDiscPct ? 'percent' : ($discAmt > 0 ? 'pkr' : 'percent');
                                                            $discountDisplayVal = $isDiscPct ? $discPct : ($discAmt > 0 ? $discAmt : ($discPct > 0 ? $discPct : ''));
                                                        @endphp
                                                        <div class="discount-wrapper">
                                                            <input type="number"
                                                                   step="any"
                                                                   class="form-control discount-value text-end"
                                                                   name="item_disc[]"
                                                                   value="{{ $discountDisplayVal }}"
                                                                   placeholder="0"
                                                                   min="0"
                                                                   title="Max 100% in % mode, or Total Amount in PKR mode">
                                                            <input type="hidden" class="discount-type-hidden" name="discount_type[]" value="{{ $discountMode }}">
                                                            <button type="button"
                                                                   class="btn discount-toggle"
                                                                   data-type="{{ $discountMode }}" tabindex="-1" title="Toggle % / PKR">{{ $discountMode === 'pkr' ? 'Rs' : '%' }}</button>
                                                        </div>
                                                        <input type="hidden" class="discount-amount" value="{{ number_format($discAmt, 2, '.', '') }}">
                                                    </td>

                                                    <!-- GST % -->
                                                    <td class="col-tax" style="width: 110px; min-width: 110px;">
                                                        <div class="d-flex align-items-center gap-1 px-1">
                                                            <input type="number"
                                                                   step="any"
                                                                   min="0"
                                                                   max="100"
                                                                   class="form-control item-tax-percent text-end font-monospace fw-bold"
                                                                   name="item_tax_percent[]"
                                                                   placeholder="0"
                                                                   value="{{ $taxPct > 0 ? $taxPct : '' }}"
                                                                   style="flex: 1; min-width: 45px; height: 26px; font-size: 0.85rem; padding: 1px 4px;">
                                                            <button type="button"
                                                                   class="btn btn-sm {{ $taxPct > 0 ? 'btn-success text-white' : 'btn-outline-success' }} btn-row-gst px-1 py-0 fw-bold"
                                                                   title="Toggle 18% GST on this item"
                                                                   style="font-size: 0.68rem; height: 26px; min-width: 26px; border-radius: 4px; flex-shrink: 0;">%</button>
                                                        </div>
                                                        <input type="hidden" class="item-tax-amount" name="item_tax_amount[]" value="{{ number_format($taxAmt, 2, '.', '') }}">
                                                    </td>

                                                    <!-- AMOUNT -->
                                                    <td class="col-amount">
                                                        <input type="text" class="form-control sales-amount text-end input-readonly fw-bold text-dark font-monospace" name="total[]" value="{{ number_format($rowTotal, 2, '.', '') }}" readonly tabindex="-1">
                                                        <input type="hidden" class="gross-amount" value="{{ number_format($grossVal, 2, '.', '') }}">
                                                    </td>

                                                    <!-- ACTION -->
                                                    <td class="col-action text-center">
                                                        <button type="button" class="btn btn-sm btn-outline-danger del-row" tabindex="-1">&times;</button>
                                                    </td>
                                                </tr>
                                                <!-- EXPANDABLE SPECIFICATIONS SUB-ROW -->
                                                <tr class="specs-subrow bg-light {{ $hasSpecs ? '' : 'd-none' }}" style="border-top: 1px dashed #cbd5e1;">
                                                    <td colspan="10" class="p-2 bg-light">
                                                        <div class="p-2.5 bg-white rounded-3 border shadow-sm" style="border-color: #cbd5e1 !important; border-left: 3px solid #2563eb !important;">
                                                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom" style="border-color: #f1f5f9 !important;">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded" style="font-size: 0.7rem; font-weight: 700;">
                                                                        <i class="fas fa-sliders-h me-1"></i>SPECIFICATIONS (Item #<span class="specs-row-num">{{ $loop->iteration }}</span>)
                                                                    </span>
                                                                    <span class="text-secondary fw-semibold" style="font-size: 0.72rem;">Manual Specifications &amp; Technical Details</span>
                                                                </div>
                                                                <span class="text-muted" style="font-size: 0.68rem;"><i class="fas fa-file-contract me-1 text-primary"></i>Will appear in Technical Document &amp; Specifications</span>
                                                            </div>
                                                            <div class="row g-2">
                                                                <div class="col-md-5">
                                                                    <label class="form-label mb-1 fw-bold text-dark text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.02em;">
                                                                        <i class="fas fa-tag me-1 text-primary"></i>Equipment / Technical Title
                                                                    </label>
                                                                    <textarea class="form-control form-control-sm item-tech-name" name="technical_name[]" rows="2" placeholder="e.g. Induction Heater 60 KW Forging Machine" style="border: 1px solid #cbd5e1 !important; border-radius: 5px !important; background-color: #ffffff !important; font-size: 0.76rem !important; line-height: 1.4 !important; text-align: left !important; padding: 4px 8px !important; resize: vertical; min-height: 38px;">{{ $qItem->technical_name ?? '' }}</textarea>
                                                                </div>
                                                                <div class="col-md-7">
                                                                    <label class="form-label mb-1 fw-bold text-dark text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.02em;">
                                                                        <i class="fas fa-list-check me-1 text-primary"></i>Technical Specifications &amp; Parameters
                                                                    </label>
                                                                    <textarea class="form-control form-control-sm item-tech-specs" name="technical_specs[]" rows="2" placeholder="e.g. ID 40MM AND ID 50MM&#10;Power: 60KW, Frequency: 10-30kHz..." style="border: 1px solid #cbd5e1 !important; border-radius: 5px !important; background-color: #ffffff !important; font-size: 0.76rem !important; line-height: 1.4 !important; text-align: left !important; padding: 4px 8px !important; resize: vertical; min-height: 38px;">{{ $qItem->technical_specs ?? '' }}</textarea>
                                                                    <input type="hidden" class="item-tech-remarks" name="technical_remarks[]" value="{{ $qItem->technical_remarks ?? '' }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <!-- # ROW INDEX -->
                                                <td class="text-center fw-bold text-muted row-index" style="vertical-align:middle; font-size:0.75rem;">1</td>

                                                <!-- PRODUCT / SPECIFICATIONS -->
                                                <td class="col-product">
                                                    <select class="form-select product" style="width:100%">
                                                        <option value=""></option>
                                                    </select>
                                                    <input type="hidden" class="product-id-hidden" name="product_id[]">
                                                    <input type="hidden" class="variant-data-hidden" name="color[]">
                                                    <input type="hidden" class="item-code-display">
                                                    <input type="hidden" class="size-h">
                                                    <input type="hidden" class="size-w">
                                                    <input type="hidden" class="size-mode-text">
                                                    <input type="hidden" class="serial-no-input" name="serial_no[]" value="">
                                                    <div class="mt-1 d-flex align-items-center gap-1">
                                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1.5 btn-toggle-specs" style="font-size: 0.68rem; height: 20px; border-radius: 4px;" title="Enter Specifications & Details Manually">
                                                            <i class="fas fa-sliders-h me-1"></i>+ Specs / Details <i class="fas fa-chevron-down ms-0.5 arrow-icon"></i>
                                                        </button>
                                                        <span class="badge bg-light text-muted border specs-filled-badge d-none" style="font-size: 0.65rem;">Specs Added</span>
                                                    </div>
                                                </td>

                                                <!-- MODEL -->
                                                <td class="col-model">
                                                    <input type="text" class="form-control model-input text-center fw-semibold" name="model[]" placeholder="e.g. LTZ-35KW">
                                                </td>

                                                <!-- STOCK (HIDDEN) -->
                                                <td class="col-stock d-none">
                                                    <input type="text" class="form-control stock text-center input-readonly" readonly tabindex="-1">
                                                    <input type="hidden" class="warehouse" name="warehouse_id[]" value="{{ auth()->user()->warehouse_id ?? 1 }}">
                                                    <input type="hidden" class="variant-stock-value">
                                                </td>

                                                <!-- QTY -->
                                                <td style="width:55px;min-width:55px;" class="col-qty-wrapper">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <input type="number" step="any" class="form-control carton-qty text-center fw-bold" name="carton_qty[]" placeholder="1" min="0" value="1" style="flex: 1; min-width: 0; height: 26px; font-size: 0.85rem; padding: 1px 4px;">
                                                        <button type="button" class="btn btn-sm btn-outline-primary qty-unit-toggle px-1 py-0 d-none" 
                                                                data-unit-mode="main" title="Toggle Unit (Ctn ↔ Pcs / Kg ↔ Gm / Ft ↔ In)" style="font-size: 0.65rem; height: 26px; min-width: 28px; font-weight: 700; border-radius: 4px; flex-shrink: 0;">
                                                            Kg
                                                        </button>
                                                    </div>
                                                    <input type="hidden" class="hidden-sub-unit-mode" name="sub_unit_mode[]" value="main">
                                                </td>

                                                <!-- Loose Pieces (hidden) -->
                                                <td style="width:70px;min-width:70px;" class="d-none">
                                                    <input type="number" class="form-control loose-pcs-input text-end" name="loose_qty[]" placeholder="" min="0" value="">
                                                </td>

                                                <!-- UNIT (Display - readonly) -->
                                                <td class="col-pieces">
                                                    <input type="text" class="form-control unit-display text-center input-readonly" readonly tabindex="-1" placeholder="Pcs" value="Pcs">
                                                    <input type="hidden" class="total-pieces" name="total_pieces[]" value="1">
                                                    <input type="hidden" class="sales-qty" name="qty[]" value="1">
                                                    <input type="hidden" class="pack-qty" name="pack_qty[]" value="1">
                                                </td>
                                             
                                                <!-- PRICE (EDITABLE) -->
                                                <td class="col-price-p">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <input type="text" class="form-control visible-price text-end fw-bold" name="visible_price[]" placeholder="0" style="flex: 1; min-width: 0;">
                                                        <button type="button" class="btn btn-sm btn-outline-primary price-mode-row-toggle px-1 py-0" 
                                                                data-mode="retail" title="Retail Mode" style="font-size: 0.65rem; height: 24px; min-width: 20px; font-weight: bold;">
                                                            R
                                                        </button>
                                                    </div>
                                                    <input type="hidden" class="price-per-piece" name="price_per_piece[]">
                                                    <input type="hidden" class="retail-price">
                                                    <input type="hidden" class="wholesale-price">
                                                    <input type="hidden" class="weight-per-piece">
                                                </td>

                                                <!-- DISCOUNT -->
                                                <td class="col-disc">
                                                    <div class="discount-wrapper">
                                                        <input type="number"
                                                               class="form-control discount-value text-end"
                                                               name="item_disc[]"
                                                               placeholder="0"
                                                               min="0"
                                                               max="100"
                                                               title="Max 100% in % mode, or Total Amount in PKR mode">
                                                        <input type="hidden" class="discount-type-hidden" name="discount_type[]" value="percent">
                                                        <button type="button"
                                                               class="btn discount-toggle"
                                                               data-type="percent" tabindex="-1" title="Toggle % / PKR">%</button>
                                                    </div>
                                                    <input type="hidden" class="discount-amount" value="0">
                                                </td>

                                                <!-- GST % -->
                                                <td class="col-tax" style="width: 110px; min-width: 110px;">
                                                    <div class="d-flex align-items-center gap-1 px-1">
                                                        <input type="number"
                                                               step="any"
                                                               min="0"
                                                               max="100"
                                                               class="form-control item-tax-percent text-end font-monospace fw-bold"
                                                               name="item_tax_percent[]"
                                                               placeholder="0"
                                                               value="0"
                                                               style="flex: 1; min-width: 45px; height: 26px; font-size: 0.85rem; padding: 1px 4px;">
                                                        <button type="button"
                                                               class="btn btn-sm btn-outline-success btn-row-gst px-1 py-0 fw-bold"
                                                               title="Toggle 18% GST on this item"
                                                               style="font-size: 0.68rem; height: 26px; min-width: 26px; border-radius: 4px; flex-shrink: 0;">%</button>
                                                    </div>
                                                    <input type="hidden" class="item-tax-amount" name="item_tax_amount[]" value="0">
                                                </td>

                                                <!-- AMOUNT -->
                                                <td class="col-amount">
                                                    <input type="text" class="form-control sales-amount text-end input-readonly fw-bold text-dark" name="total[]" value="0" readonly tabindex="-1">
                                                    <input type="hidden" class="gross-amount">
                                                </td>

                                                <!-- ACTION -->
                                                <td class="col-action text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-danger del-row" tabindex="-1">&times;</button>
                                                </td>
                                            </tr>
                                            <!-- EXPANDABLE SPECIFICATIONS SUB-ROW -->
                                            <tr class="specs-subrow bg-light d-none" style="border-top: 1px dashed #cbd5e1;">
                                                <td colspan="10" class="p-2 bg-light">
                                                    <div class="p-2.5 bg-white rounded-3 border shadow-sm" style="border-color: #cbd5e1 !important; border-left: 3px solid #2563eb !important;">
                                                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom" style="border-color: #f1f5f9 !important;">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded" style="font-size: 0.7rem; font-weight: 700;">
                                                                    <i class="fas fa-sliders-h me-1"></i>SPECIFICATIONS (Item #<span class="specs-row-num">1</span>)
                                                                </span>
                                                                <span class="text-secondary fw-semibold" style="font-size: 0.72rem;">Manual Specifications &amp; Technical Details</span>
                                                            </div>
                                                            <span class="text-muted" style="font-size: 0.68rem;"><i class="fas fa-file-contract me-1 text-primary"></i>Will appear in Technical Document &amp; Specifications</span>
                                                        </div>
                                                        <div class="row g-2">
                                                            <div class="col-md-5">
                                                                <label class="form-label mb-1 fw-bold text-dark text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.02em;">
                                                                    <i class="fas fa-tag me-1 text-primary"></i>Equipment / Technical Title
                                                                </label>
                                                                <textarea class="form-control form-control-sm item-tech-name" name="technical_name[]" rows="2" placeholder="e.g. Induction Heater 60 KW Forging Machine" style="border: 1px solid #cbd5e1 !important; border-radius: 5px !important; background-color: #ffffff !important; font-size: 0.76rem !important; line-height: 1.4 !important; text-align: left !important; padding: 4px 8px !important; resize: vertical; min-height: 38px;"></textarea>
                                                            </div>
                                                            <div class="col-md-7">
                                                                <label class="form-label mb-1 fw-bold text-dark text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.02em;">
                                                                    <i class="fas fa-list-check me-1 text-primary"></i>Technical Specifications &amp; Parameters
                                                                </label>
                                                                <textarea class="form-control form-control-sm item-tech-specs" name="technical_specs[]" rows="2" placeholder="e.g. ID 40MM AND ID 50MM&#10;Power: 60KW, Frequency: 10-30kHz..." style="border: 1px solid #cbd5e1 !important; border-radius: 5px !important; background-color: #ffffff !important; font-size: 0.76rem !important; line-height: 1.4 !important; text-align: left !important; padding: 4px 8px !important; resize: vertical; min-height: 38px;"></textarea>
                                                                <input type="hidden" class="item-tech-remarks" name="technical_remarks[]" value="">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                    </tbody>
                                    <tfoot>
                                        <tr id="gridAlertRow" class="d-none">
                                            <td colspan="10" class="p-1 border-0" style="background-color: transparent !important;">
                                                <div id="gridAlertBox" class="alert alert-warning d-flex align-items-center justify-content-between px-2 py-1 mb-0 rounded border border-warning shadow-sm" style="font-size: 0.78rem; font-weight: 600; color: #856404; background-color: #fff3cd;">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1 alert-icon" style="font-size: 0.85rem;"></i>
                                                        <span id="gridAlertText">Discount cannot exceed 100%!</span>
                                                    </div>
                                                    <button type="button" class="btn-close py-0" style="font-size: 0.65rem;" onclick="$('#gridAlertRow').addClass('d-none');" aria-label="Close"></button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="8" class="text-end fw-bold text-uppercase" style="font-size:0.78rem; color: #1e40af;">Invoice Total:</td>
                                            <td class="text-end fw-bold fs-6" style="color: #059669;"><span id="totalAmount">0.00</span></td>
                                            <td></td>
                                        </tr>
                                        <!-- GST / Sales Tax Row (Toggleable) -->
                                        <tr id="gstFooterRow" class="d-none" style="background-color: #f0fdf4;">
                                            <td colspan="8" class="text-end fw-bold" style="font-size:0.78rem; color: #047857;">
                                                <span class="d-inline-flex align-items-center gap-1 justify-content-end">
                                                    <i class="fas fa-receipt me-1"></i> Sales Tax / GST Rate:
                                                    <div class="input-group input-group-sm" style="width: 100px;">
                                                        <input type="number" step="0.5" min="0" max="100" class="form-control form-control-sm text-end fw-bold font-monospace" id="gstPercentInput" name="tax_percent" value="0" placeholder="0" disabled>
                                                        <span class="input-group-text bg-white fw-bold px-1 text-success">%</span>
                                                    </div>
                                                </span>
                                            </td>
                                            <td class="text-end fw-bold font-monospace" style="font-size:0.78rem; color: #047857;">
                                                GST Amount:
                                            </td>
                                            <td class="text-end fw-bold font-monospace fs-6" style="color: #047857;">
                                                <span id="gstAmountDisplay">0.00</span>
                                                <input type="hidden" id="taxAmountInput" name="tax_amount" value="0" disabled>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm text-danger p-0" id="btnRemoveGst" title="Remove GST" style="font-size: 1.1rem; line-height: 1;">&times;</button>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Terms & Conditions Card (Manual / Client Order) -->
                            @php
                                $defaultInvoiceTerms = "• Order Confirmation: An order is confirmed only after the 50% advance payment is received.\n• Payment Terms: 50% advance upon ordering, and the remaining 50% must be paid before product dispatch/delivery.\n• Delivery Timeline: Delivery takes 20 to 25 working days from the date of order confirmation (receipt of the 50% advance).\n• Dispatch & Risk: Goods will be dispatched only after clearing the remaining 50% balance. Risk transfers to the buyer upon delivery.\n• Taxes & Shipping: All prices are exclusive of applicable taxes (such as GST/sales tax) and delivery charges, which will be billed separately if applicable.";
                                $resolvedInvoiceTerms = \App\Models\Setting::get('invoice_terms', $defaultInvoiceTerms);
                            @endphp
                            <div class="card-panel p-2.5 bg-white mt-2 mb-3" style="border-radius:10px; overflow: visible;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label mb-0 fw-bold text-dark" style="font-size: 0.78rem;">
                                        <i class="fas fa-file-contract text-primary me-1"></i>Terms &amp; Conditions (Manual as per Client Order / Payments)
                                    </label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" id="btnResetTerms" style="font-size: 0.68rem;" title="Reset to default terms">
                                        <i class="fas fa-undo me-1"></i>Default
                                    </button>
                                </div>
                                <textarea class="form-control" name="terms_and_conditions" id="termsAndConditions" rows="6" style="font-size: 0.78rem; min-height: 125px; max-height: 500px; border-radius: 8px 8px 0 0 !important; padding: 8px 12px !important; resize: vertical; overflow: auto;" placeholder="Enter Terms & Conditions manually as per client order, payment terms, warranty, etc.">{{ $resolvedInvoiceTerms }}</textarea>
                                <div id="termsResizeHandle" title="Drag up/down to resize" style="height: 10px; background: #f1f5f9; border: 1px solid #ced4da; border-top: none; border-radius: 0 0 8px 8px; cursor: ns-resize; display: flex; align-items: center; justify-content: center; user-select: none;">
                                    <span style="width: 32px; height: 3px; border-radius: 2px; background: #94a3b8; display: block;"></span>
                                </div>
                                <script>
                                (function () {
                                    var ta = document.getElementById('termsAndConditions');
                                    var handle = document.getElementById('termsResizeHandle');
                                    if (!ta || !handle) return;
                                    var dragging = false, startY = 0, startH = 0;
                                    handle.addEventListener('mousedown', function (e) {
                                        e.preventDefault();
                                        dragging = true;
                                        startY = e.clientY;
                                        startH = ta.getBoundingClientRect().height;
                                        document.body.style.cursor = 'ns-resize';
                                    });
                                    document.addEventListener('mousemove', function (e) {
                                        if (!dragging) return;
                                        var nextH = Math.max(75, Math.min(500, startH + (e.clientY - startY)));
                                        ta.style.setProperty('height', nextH + 'px', 'important');
                                    });
                                    document.addEventListener('mouseup', function () {
                                        if (!dragging) return;
                                        dragging = false;
                                        document.body.style.cursor = '';
                                    });
                                })();
                                </script>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT PANEL: Summary & Payment Methods (col-lg-4 col-xl-3) -->
                    <div class="col-lg-4 col-xl-3">
                        <div class="d-flex flex-column h-100 gap-2">
                            <!-- Executive Summary Card (Excel Orders Sheet Flow) -->
                            <div class="card-panel p-3 bg-white" style="border-radius:10px;">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom" style="border-color: #dbeafe !important;">
                                    <span class="fw-bold text-dark" style="font-size:0.85rem;"><i class="fas fa-calculator text-primary me-1"></i>Order Summary</span>
                                    <span class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1" style="background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size:0.7rem;">
                                        <span class="pulse-dot"></span> Live
                                    </span>
                                </div>
                                
                                <div class="summary-row">
                                    <span class="text-muted fw-semibold">Invoice Total</span>
                                    <span class="fw-bold text-dark font-monospace" id="tGross">0.00</span>
                                </div>
                                <div class="summary-row">
                                    <span class="text-muted fw-semibold">Discount</span>
                                    <span class="fw-bold text-danger font-monospace" id="tLineDisc">0.00</span>
                                </div>
                                <div class="summary-row" id="summaryGstRow">
                                    <span class="text-muted fw-semibold">GST / Tax (<span id="summaryGstRate">0</span>%)</span>
                                    <span class="fw-bold font-monospace text-success" id="summaryGstAmount">0.00</span>
                                </div>

                                <div class="summary-row my-1 p-2 rounded" style="background-color: #eff6ff; border: 1px solid #bfdbfe;">
                                    <span class="fw-bold text-dark" style="font-size: 0.82rem;">Net Total</span>
                                    <span class="summary-val-net font-monospace text-primary" id="tSub">0.00</span>
                                </div>

                                <div class="summary-row">
                                    <span class="text-muted fw-semibold">Advance Payment</span>
                                    <span class="fw-bold font-monospace" style="color: #059669;" id="receiptsTotalBadge">0.00</span>
                                </div>
                                <div class="summary-row pt-1">
                                    <span class="fw-bold text-dark">Balance Amount</span>
                                    <span class="summary-val-change font-monospace" id="walkinChange">0.00</span>
                                </div>
                            </div>

                            <!-- Payment Methods Card -->
                            <div class="card-panel p-3 bg-white flex-grow-1 d-flex flex-column" style="border-radius:10px;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom" style="border-color: #dbeafe !important;">
                                    <span class="fw-bold text-dark" style="font-size:0.82rem;"><i class="fas fa-wallet text-success me-1"></i>Advance / Payment</span>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-erp-pill-outline py-0 px-2 fw-bold" id="btnOpenAddAccountModal" data-bs-toggle="modal" data-bs-target="#quickAddAccountModal" data-toggle="modal" data-target="#quickAddAccountModal" style="height: 26px; font-size:0.7rem;" title="Create new account in Chart of Accounts">
                                            <i class="fas fa-plus text-success me-1"></i>Add Account
                                        </button>
                                        <button type="button" class="btn btn-erp-pill-outline py-0 px-1.5 fw-bold" id="btnAddRV" style="height: 26px; font-size:0.7rem;" title="Add payment row for split payment">
                                            <i class="fas fa-layer-group me-0.5"></i>Split
                                        </button>
                                    </div>
                                </div>

                                <div id="rvWrapper" class="mb-2">
                                    <div class="d-flex gap-1 align-items-start mb-2 rv-row">
                                        <div class="flex-grow-1">
                                            <select class="form-select form-select-sm rv-account fw-bold" name="receipt_account_id[]" style="font-size:0.75rem;">
                                                <option value="" selected disabled>Select Account</option>
                                                @foreach ($accounts as $acc)
                                                    <option value="{{ $acc->id }}" data-balance="{{ $acc->current_balance ?? 0 }}">{{ $acc->title }}</option>
                                                @endforeach
                                            </select>
                                            <div class="account-balance-badge-wrap mt-0.5" style="display: none;">
                                                <span class="badge bg-light text-secondary border px-1.5 py-0.5 font-monospace fw-bold account-balance-badge" style="font-size: 0.65rem;">
                                                    Bal: <span class="bal-val">0.00</span>
                                                </span>
                                            </div>
                                        </div>
                                        <input type="number" step="0.01" class="form-control form-control-sm text-end rv-amount fw-bold" name="receipt_amount[]" placeholder="0.00" style="width: 110px; font-size:0.75rem;">
                                    </div>
                                </div>

                                <button type="button" class="btn btn-save-complete w-100 mt-auto py-2" id="btnSaveAndComplete">
                                    <i class="fas fa-bookmark me-2"></i>Book Order (F9)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM SUMMARY STRIP -->
                <div class="bottom-summary-strip">
                    <div class="d-flex align-items-center gap-2">
                        <span class="summary-strip-label">Invoice Total:</span>
                        <span class="fs-6 fw-bold text-white font-monospace" id="bottomInvoiceTotal">0.00</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="summary-strip-label">Discount:</span>
                        <span class="fs-6 fw-bold font-monospace text-warning" id="bottomTotalDiscount">0.00</span>
                    </div>

                    <!-- Hidden Extra Disc input to keep calculations safe without UI clutter -->
                    <input type="hidden" id="walkinDiscountRs" name="total_extra_cost" value="0">

                    <!-- GST Strip -->
                    <div class="d-flex align-items-center gap-2 d-none" id="bottomGstStrip">
                        <span class="summary-strip-label">GST:</span>
                        <span class="fs-6 fw-bold text-info font-monospace" id="bottomGstVal">0.00</span>
                    </div>

                    <div class="d-flex align-items-center gap-2 px-2.5 py-1 rounded-3" style="background: rgba(59, 130, 246, 0.18); border: 1px solid rgba(59, 130, 246, 0.35);">
                        <span class="summary-strip-label" style="color: #93c5fd !important;">Net Total:</span>
                        <span class="fs-5 fw-bold text-info font-monospace" id="walkinNetTotal">0.00</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="summary-strip-label">Advance Paid:</span>
                        <span class="fs-6 fw-bold font-monospace text-emerald" id="bottomPaymentsTotal">0.00</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="summary-strip-label">Balance:</span>
                        <span class="fs-6 fw-bold text-coral font-monospace" id="bottomChangeVal">0.00</span>
                    </div>

                    <button type="button" class="btn btn-save-complete px-4 py-2" id="btnSaveAndComplete2">
                        <i class="fas fa-bookmark me-1.5"></i>Book Order (F9)
                    </button>
                </div>

                {{-- ACTION BUTTONS ROW (HIDDEN) --}}
                <div class="d-none">
                    <button type="button" class="btn btn-erp-pill-outline" id="btnSave"><i class="fas fa-bookmark me-1"></i>Booking</button>
                    <button type="button" class="btn btn-erp-pill-primary" id="btnPosted" disabled><i class="fas fa-shopping-cart me-1"></i>Sale</button>
                    <button type="button" class="btn btn-erp-pill-outline" id="btnPrint"><i class="fas fa-print me-1"></i>A4 Print</button>
                    <button type="button" class="btn btn-erp-pill-outline" id="btnEstimate"><i class="fas fa-file-invoice me-1"></i>Estimate</button>
                    <button type="button" class="btn btn-erp-pill-outline" id="btnPrint2"><i class="fas fa-receipt me-1"></i>Thermal Print</button>
                    <button type="button" class="btn btn-erp-pill-outline" id="btnDcThermal"><i class="fas fa-truck me-1"></i>DC</button>
                </div>

                {{-- Hidden elements required for calculations and controllers --}}
                <div class="d-none">
                    <span id="tQty">0</span>
                    <input type="number" name="discountPercent" id="discountPercent" value="0">
                    <span id="tOrderDisc">0.00</span>
                    <span id="tCurrentBill">0.00</span>
                    <span id="tPrev">0.00</span>
                    <span id="tPayable">0.00</span>
                    <div id="receiptsTotal">0.00</div>
                    <div id="walkinReceiptsContainer"></div>
                    <input type="hidden" name="subTotal1" id="subTotal1" value="0">
                    <input type="hidden" name="total_subtotal" id="subTotal2" value="0">
                    <input type="hidden" name="total_extra_cost" id="discountAmount" value="0">
                    <input type="hidden" name="total_net" id="totalBalance" value="0">
                    <input type="hidden" name="cash" value="0">
                    <input type="hidden" name="card" value="0">
                    <input type="hidden" name="change" id="backendChange" value="0">
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Products Offcanvas Drawer -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="quickProductsOffcanvas" style="width: 360px;">
        <div class="offcanvas-header bg-light py-2 border-bottom">
            <h6 class="offcanvas-title fw-bold text-dark mb-0"><i class="fas fa-th text-primary me-2"></i>Quick Products Panel</h6>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-2">
            <div class="input-group input-group-sm mb-2">
                <input type="text" class="form-control" id="sidebarProductSearch" placeholder="Search product by name, barcode or SKU...">
                <button class="btn btn-primary px-2" type="button"><i class="fas fa-search"></i></button>
            </div>
            <div class="overflow-auto pe-1" id="sidebarProductContainer" style="max-height: calc(100vh - 120px);">
                @if(isset($recentProducts) && count($recentProducts) > 0)
                    @foreach($recentProducts as $prod)
                        <div class="pos-product-card">
                            <div class="pos-product-img">
                                <i class="fas fa-box text-secondary fs-5"></i>
                            </div>
                            <div class="pos-product-info">
                                <div class="pos-product-name" title="{{ $prod->item_name }}">{{ $prod->item_name }}</div>
                                <div class="pos-product-sub">
                                    <span class="badge-stock-green">{{ $prod->total_pieces ?? 0 }} Pcs</span> Stock
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="pos-product-price">{{ number_format($prod->retail_price ?? 0, 2) }}</div>
                                <button type="button" class="pos-product-add-btn add-product-direct-btn" data-id="{{ $prod->id }}" title="Add to Grid"><i class="fas fa-plus"></i></button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCustomerModalLabel">
                        <i class="fas fa-user-plus text-primary me-2"></i>New Customer
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="ajaxAddCustomerForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Customer Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="customer_type" required>
                                    <option value="Main Customer">Main Customer</option>
                                    <option value="Walking Customer">Walking Customer</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="customer_name" required placeholder="Customer Name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">NTN</label>
                                <input type="text" class="form-control" name="ntn" placeholder="NTN Number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">STRN</label>
                                <input type="text" class="form-control" name="strn" placeholder="STRN Number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Mobile</label>
                                <input type="text" class="form-control" name="mobile" placeholder="0300-1234567">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Opening Balance</label>
                                <input type="number" step="0.01" class="form-control" name="opening_balance" value="0">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Address</label>
                                <input type="text" class="form-control" name="address" placeholder="Address">
                            </div>
                            <div class="col-12">
                                @include('admin_panel.partials.dual_party_toggle', [
                                    'mode' => 'customer',
                                    'compact' => true,
                                    'uid' => 'saleAddCust',
                                ])
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="btnSaveAjaxCustomer">Save Customer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Add Account (Chart of Accounts) Modal -->
    <div class="modal fade" id="quickAddAccountModal" tabindex="-1" aria-labelledby="quickAddAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="quickAddAccountModalLabel">
                        <i class="fas fa-university text-success me-2"></i>New Account (Chart of Accounts)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="ajaxAddAccountForm">
                        @csrf
                        <input type="hidden" name="_ajax" value="1">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Account Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" id="quickAccountTitle" required placeholder="e.g. Meezan Bank, Cash Counter 2, HBL">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Category / Head <span class="text-danger">*</span></label>
                            <select class="form-select" name="head_id" id="quickAccountHeadId" required>
                                @if(isset($accountHeads) && count($accountHeads) > 0)
                                    @foreach($accountHeads as $head)
                                        <option value="{{ $head->id }}">{{ $head->name }} ({{ $head->type ?? 'Asset' }})</option>
                                    @endforeach
                                @else
                                    <option value="1">Cash (Asset)</option>
                                    <option value="2">Bank (Asset)</option>
                                @endif
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Account Type</label>
                                <select class="form-select" name="type" id="quickAccountType">
                                    <option value="Debit" selected>Debit (Cash / Bank Asset)</option>
                                    <option value="Credit">Credit</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Opening Balance</label>
                                <input type="number" step="0.01" class="form-control text-end font-monospace" name="opening_balance" id="quickAccountBalance" value="0.00">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" id="btnSaveQuickAccount">
                        <i class="fas fa-check me-1"></i>Create &amp; Select Account
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Add Product Modal --}}
    @include('admin_panel.partials.quick_add_product_modal')
@endsection

@section('js')
    <script src="{{ asset('assets/vendors/bootstrap5/js/bootstrap.bundle.min.js') }}"></script>
    @include('admin_panel.sale.scripts.shared_logic')

    <script>
        $(document).ready(function() {
            // --- Initial Setup ---
            $('#salesTableBody tr:not(.specs-subrow)').each(function() {
                initProductSelect2($(this).find('.product'));
            });
            if ($('#salesTableBody tr').length === 0) {
                addNewRow();
            }
            updateGrandTotals();
            refreshPostedState();

            // --- Check if URL is for Booking Flow ---
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('type') === 'booking' || urlParams.get('from_quotation') || '{{ isset($fromQuotation) && $fromQuotation ? "1" : "0" }}' === '1') {
                $('#pageMainHeading').text('New Booking / Order');
                $('#action').val('booking');
                $('#btnPosted').addClass('d-none');
                $('#btnHeaderPosted').addClass('d-none');
            }

            // Datepicker Initialization with visual calendar popup
            if (typeof flatpickr !== 'undefined') {
                const defaultSaleDate = "{{ isset($fromQuotation) && $fromQuotation->quotation_date ? \Carbon\Carbon::parse($fromQuotation->quotation_date)->format('Y-m-d') : date('Y-m-d') }}";
                const defaultEstDate = "{{ isset($fromQuotation) && $fromQuotation->estimated_delivery_date ? \Carbon\Carbon::parse($fromQuotation->estimated_delivery_date)->format('Y-m-d') : date('Y-m-d', strtotime('+15 days')) }}";

                flatpickr('#displayDateInput', {
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "Y-m-d",
                    allowInput: true,
                    altInputClass: "form-control erp-pill-input text-center fw-bold bg-white cursor-pointer",
                    defaultDate: defaultSaleDate
                });
                flatpickr('#estDeliveryDateInput', {
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "Y-m-d",
                    allowInput: true,
                    altInputClass: "form-control erp-pill-input text-center fw-bold bg-white cursor-pointer",
                    defaultDate: defaultEstDate
                });
            }

            // ============================================================
            // CUSTOMER SELECT2 AJAX SEARCH (Name or Code)
            // ============================================================
            function getPartyType() {
                return $('input[name="partyType"]:checked').val() || 'Main Customer';
            }

            $('#customerSelect').select2({
                placeholder: 'Search by Name or Code...',
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                ajax: {
                    url: '{{ route('salecustomers.index') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            type: getPartyType(),
                            search: params.term || ''
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data.map(function(c) {
                                return {
                                    id: c.id,
                                    text: (c.customer_id || '') + ' — ' + c.customer_name,
                                    customer: c
                                };
                            })
                        };
                    },
                    cache: false
                },
                templateResult: function(item) {
                    if (item.loading) return item.text;
                    if (!item.customer) return item.text;
                    const c = item.customer;
                    return $(`<div>
                        <strong>${c.customer_name}</strong>
                        <small class="text-muted ms-2">${c.customer_id || ''}</small>
                        ${c.mobile ? '<br><small class="text-muted">' + c.mobile + '</small>' : ''}
                    </div>`);
                },
                templateSelection: function(item) {
                    if (!item.customer) return item.text;
                    return item.customer.customer_id + ' — ' + item.customer.customer_name;
                }
            });

            // Set initial visibility state of Customer Select / Walk-in input
            $('#walkinToggle').trigger('change');

            // Walk-in Customer Button Toggle
            $('#btnToggleWalkin').on('click', function(e) {
                e.preventDefault();
                var currentWalkin = $('#walkinToggle').val() === '1';
                if (!currentWalkin) {
                    $('#walkinToggle').val('1').trigger('change');
                    $(this).addClass('active').html('<i class="fas fa-check"></i> <span>Walk-in Active</span>');
                    $('#customerSelect').next('.select2-container').addClass('d-none');
                    $('#walkinNameInput').removeClass('d-none').focus();
                } else {
                    $('#walkinToggle').val('0').trigger('change');
                    $(this).removeClass('active').html('<i class="fas fa-walking"></i> <span>walk in customer</span>');
                    $('#walkinNameInput').addClass('d-none').val('');
                    $('#customerSelect').next('.select2-container').removeClass('d-none');
                }
            });

            function selectAndLoadCustomer(id, text) {
                if (!id) return;
                var qCustOpt = new Option(text, id, true, true);
                $('#customerSelect').append(qCustOpt).trigger('change');

                $.get("{{ url('sale/customers') }}/" + id + "?t=" + new Date().getTime(), function(d) {
                    // Fill hidden fields
                    $('#address').val(d.address || '');
                    $('#tel').val(d.mobile || '');
                    const prev = parseFloat(d.previous_balance || 0);
                    const range = parseFloat(d.balance_range || 0);
                    $('#previousBalance').val(prev.toFixed(2));
                    $('#rangeBalance').val(range.toFixed(2));

                    // Fill info card
                    $('#ci_code').text(d.customer_id || '—');
                    $('#ci_name').text(d.customer_name || '—');
                    $('#ci_mobile').text(d.mobile || '—');
                    $('#ci_address').text(d.address || '—');
                    $('#ci_prev_bal').text(prev.toFixed(2));
                    $('#ci_range_bal').text(range.toFixed(2));
                    $('#customerInfoCard').removeClass('d-none');

                    // Auto-fill Sales Officer if customer has one
                    if (d.sales_officer_id) {
                        $('#salesOfficerSelect').val(d.sales_officer_id);
                    }

                    if (typeof updateGrandTotals === 'function') updateGrandTotals();
                }).fail(function() {
                    console.warn('Could not load extra customer details via AJAX');
                });
            }

            @if(isset($fromQuotation) && $fromQuotation)
                @if(!empty($fromQuotation->walkin_name))
                    $('#walkinToggle').val('1').trigger('change');
                    $('#btnToggleWalkin').addClass('active').html('<i class="fas fa-check"></i> <span>Walk-in Active</span>');
                    $('#customerSelect').next('.select2-container').addClass('d-none');
                    $('#walkinNameInput').removeClass('d-none').val('{!! addslashes($fromQuotation->walkin_name) !!}');
                @elseif($fromQuotation->customer_id)
                    $('#walkinToggle').val('0').trigger('change');
                    $('#btnToggleWalkin').removeClass('active').html('<i class="fas fa-walking"></i> <span>walk in customer</span>');
                    $('#walkinNameInput').addClass('d-none').val('');
                    $('#customerSelect').next('.select2-container').removeClass('d-none');
                    selectAndLoadCustomer('{{ $fromQuotation->customer_id }}', '{!! addslashes(($fromQuotation->customer->customer_id ?? "") . " — " . ($fromQuotation->customer->customer_name ?? "")) !!}');
                @endif

                @if(!empty($fromQuotation->reference))
                    $('input[name="reference"]').val('{!! addslashes($fromQuotation->reference) !!}');
                    $('#remarks').val('{!! addslashes($fromQuotation->reference) !!}');
                @endif

                // Compute every pre-loaded row and update grand totals
                $('#salesTableBody tr:not(.specs-subrow)').each(function() {
                    if (typeof computeRow === 'function') {
                        computeRow($(this));
                    }
                });
                if (typeof updateGrandTotals === 'function') {
                    updateGrandTotals();
                }
            @endif

            // Party type change → reset customer
            $(document).on('change', 'input[name="partyType"]', function() {
                $('#customerSelect').val(null).trigger('change');
                clearCustomerInfo();
            });

            // Customer selected → load details
            $('#customerSelect').on('select2:select', function(e) {
                const id = e.params.data.id;
                if (!id) return;

                $.get("{{ url('sale/customers') }}/" + id + "?t=" + new Date().getTime(), function(d) {
                    // Fill hidden fields
                    $('#address').val(d.address || '');
                    $('#tel').val(d.mobile || '');
                    const prev = parseFloat(d.previous_balance || 0);
                    const range = parseFloat(d.balance_range || 0);
                    $('#previousBalance').val(prev.toFixed(2));
                    $('#rangeBalance').val(range.toFixed(2));

                    // Fill info card
                    $('#ci_code').text(d.customer_id || '—');
                    $('#ci_name').text(d.customer_name || '—');
                    $('#ci_mobile').text(d.mobile || '—');
                    $('#ci_address').text(d.address || '—');
                    $('#ci_prev_bal').text(prev.toFixed(2));
                    $('#ci_range_bal').text(range.toFixed(2));
                    $('#customerInfoCard').removeClass('d-none');

                    // Auto-fill Sales Officer if customer has one
                    if (d.sales_officer_id) {
                        $('#salesOfficerSelect').val(d.sales_officer_id);
                    }

                    if (typeof updateGrandTotals === 'function') updateGrandTotals();
                }).fail(function() {
                    showAlert('error', 'Failed to load customer details');
                });
            });

            // Customer cleared
            $('#customerSelect').on('select2:clear', function() {
                clearCustomerInfo();
                if (typeof updateGrandTotals === 'function') updateGrandTotals();
            });

            function clearCustomerInfo() {
                $('#address, #tel').val('');
                $('#previousBalance, #rangeBalance').val('0');
                $('#ci_code, #ci_name, #ci_mobile, #ci_address').text('—');
                $('#ci_prev_bal, #ci_range_bal').text('0.00');
                $('#customerInfoCard').addClass('d-none');
                $('#salesOfficerSelect').val('');
            }

            $('#clearCustomerData').on('click', function() {
                $('#customerSelect').val(null).trigger('change');
                clearCustomerInfo();
                if (typeof updateGrandTotals === 'function') updateGrandTotals();
            });

            $('#btnPrint').on('click', function() {
                ensureSaved().then(id => window.open('{{ url('sales') }}/' + id + '/invoice', '_blank'));
            });
            $('#btnEstimate').on('click', function() {
                ensureSaved().then(id => window.open('{{ url('sales') }}/' + id + '/invoice?type=estimate', '_blank'));
            });
            $('#btnPrint2').on('click', function() {
                ensureSaved().then(id => window.open('{{ url('sales') }}/' + id + '/recepit', '_blank'));
            });
            $('#btnDcThermal').on('click', function() {
                ensureSaved().then(id => window.open('{{ url('sales') }}/' + id + '/dc-thermal', '_blank'));
            });

            // AJAX Customer Submit
            $('#btnSaveAjaxCustomer').on('click', function() {
                let form = $('#ajaxAddCustomerForm');
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }
                
                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
                
                $.ajax({
                    url: '{{ route('customers.store') }}',
                    type: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        btn.prop('disabled', false).text('Save Customer');
                        if (res.success) {
                            $('#addCustomerModal').modal('hide');
                            form[0].reset();
                            
                            // Make sure UI toggles map to the new customer's type
                            if (res.customer.customer_type === 'Walking Customer') {
                                $('#typeWalkin').prop('checked', true).trigger('change');
                            } else {
                                $('#typeCustomers').prop('checked', true).trigger('change');
                            }
                            
                            // Auto select new customer
                            let newOption = new Option(res.customer.customer_id + ' — ' + res.customer.customer_name, res.customer.id, true, true);
                            $('#customerSelect').append(newOption).trigger('change');
                            
                            // trigger select2 API selection to load customer details like Prev Bal
                            $('#customerSelect').trigger({
                                type: 'select2:select',
                                params: {
                                    data: {
                                        id: res.customer.id,
                                        text: res.customer.customer_id + ' — ' + res.customer.customer_name
                                    }
                                }
                            });
                            
                            showAlert('success', 'Customer added successfully!');
                        }
                    },
                    error: function(err) {
                        btn.prop('disabled', false).text('Save Customer');
                        showAlert('error', 'Error adding customer. Check inputs.');
                    }
                });
            });

            // ══════════════════════════════════════════════════════════════
            // DYNAMIC INVOICE SERIES & PREFIX GENERATOR LOGIC (INSTANT 0ms)
            // ══════════════════════════════════════════════════════════════
            let currentInvoicePrefix = "{{ $activePrefix ?? 'INV' }}";

            function fetchNextInvoiceNo(prefix) {
                $('#iconRefreshInvoice').addClass('fa-spin');
                $.ajax({
                    url: "{{ route('invoice_series.generate_no') }}",
                    type: "GET",
                    data: { prefix: prefix },
                    success: function(res) {
                        $('#iconRefreshInvoice').removeClass('fa-spin');
                        if (res.invoice_no) {
                            $('#inputInvoiceNo').val(res.invoice_no);
                        }
                    },
                    error: function() {
                        $('#iconRefreshInvoice').removeClass('fa-spin');
                    }
                });
            }

            // Prefix Selection Handler
            $(document).on('click', '#dropdownInvoiceSeriesList a[data-prefix]', function(e) {
                e.preventDefault();
                let prefix = $(this).data('prefix');
                if (!prefix) return;

                currentInvoicePrefix = prefix;
                $('#activePrefixLabel').text(prefix);

                // Update active highlight in dropdown instantly
                $('#dropdownInvoiceSeriesList a[data-prefix]').removeClass('text-success active bg-light').find('i.fa-check').remove();
                $(this).addClass('text-success active bg-light').prepend('<i class="fas fa-check text-success me-1"></i>');

                fetchNextInvoiceNo(prefix);
            });

            // Refresh Invoice No Handler
            $(document).on('click', '#btnRefreshInvoiceNo', function() {
                fetchNextInvoiceNo(currentInvoicePrefix);
            });

            // Open Add Series Modal
            $(document).on('click', '#btnOpenAddSeriesModal', function(e) {
                e.preventDefault();
                $('#modalAddInvoiceSeries').modal('show');
            });

            // Submit Add Series Form via AJAX
            $('#formAddInvoiceSeries').on('submit', function(e) {
                e.preventDefault();
                let formData = $(this).serialize();
                let btn = $('#btnSaveSeries');

                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving…');

                $.ajax({
                    url: "{{ route('invoice_series.store') }}",
                    type: "POST",
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save &amp; Select');
                        
                        if (res.success) {
                            $('#modalAddInvoiceSeries').modal('hide');
                            $('#formAddInvoiceSeries')[0].reset();

                            currentInvoicePrefix = res.prefix;
                            $('#activePrefixLabel').text(res.prefix);
                            $('#inputInvoiceNo').val(res.invoice_no);

                            // Update or insert item in dropdown list instantly
                            let existingItem = $(`#dropdownInvoiceSeriesList a[data-prefix="${res.prefix}"]`);
                            if (existingItem.length > 0) {
                                existingItem.data('next', res.series.next_number).data('padding', res.series.padding);
                            } else {
                                let newItemHtml = `<li>
                                    <a class="dropdown-item fw-bold text-success active bg-light" href="#" data-prefix="${res.prefix}" data-next="${res.series.next_number}" data-padding="${res.series.padding}">
                                        <i class="fas fa-check text-success me-1"></i> ${res.prefix} <span class="text-muted small font-monospace">(${res.series.padding}d)</span>
                                    </a>
                                </li>`;
                                $('#dropdownInvoiceSeriesList li:has(hr)').before(newItemHtml);
                            }

                            // Update active highlight state
                            $('#dropdownInvoiceSeriesList a[data-prefix]').removeClass('text-success active bg-light').find('i.fa-check').remove();
                            $(`#dropdownInvoiceSeriesList a[data-prefix="${res.prefix}"]`).addClass('text-success active bg-light').prepend('<i class="fas fa-check text-success me-1"></i>');

                            if (typeof showAlert === 'function') {
                                showAlert('success', res.message);
                            } else if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'success', title: 'Saved!', text: res.message, timer: 1500, showConfirmButton: false });
                            } else {
                                alert(res.message);
                            }
                        }
                    },
                    error: function(err) {
                        btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save &amp; Select');
                        let msg = 'Error saving series. Please check form inputs.';
                        if (err.responseJSON && err.responseJSON.errors) {
                            msg = Object.values(err.responseJSON.errors).flat().join('\n');
                        } else if (err.responseJSON && err.responseJSON.message) {
                            msg = err.responseJSON.message;
                        }
                        
                        if (typeof showAlert === 'function') {
                            showAlert('error', msg);
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                });
            });

            // Reset Terms & Conditions to Default Order Terms
            $('#btnResetTerms').on('click', function(e) {
                e.preventDefault();
                $('#termsAndConditions').val(@json($resolvedInvoiceTerms));
            });

            // Quick Add Account (Chart of Accounts) AJAX Submit
            $('#btnSaveQuickAccount').on('click', function(e) {
                e.preventDefault();
                let form = $('#ajaxAddAccountForm');
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: "{{ route('accounts.store') }}",
                    type: "POST",
                    data: form.serialize(),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Create &amp; Select Account');
                        if (res.success && res.account) {
                            $('#quickAddAccountModal').modal('hide');
                            form[0].reset();
                            // Ensure window.accountData is initialized & updated
                            if (!window.accountData) {
                                window.accountData = [];
                            }
                            if (!window.accountData.some(a => a.id == res.account.id)) {
                                window.accountData.push(res.account);
                            }

                            const bal = parseFloat(res.account.current_balance) || 0;

                            // Append option to all existing .rv-account dropdowns
                            $('.rv-account').each(function() {
                                const $sel = $(this);
                                if ($sel.find(`option[value="${res.account.id}"]`).length === 0) {
                                    $sel.append(`<option value="${res.account.id}" data-balance="${bal}">${res.account.title}</option>`);
                                }
                            });

                            // Select in the latest / active row and update balance badge
                            $('.rv-account').last().val(res.account.id).trigger('change');

                            if (typeof showAlert === 'function') {
                                showAlert('success', 'Account "' + res.account.title + '" created & selected!');
                            } else if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'success', title: 'Created!', text: 'Account created & selected!', timer: 1500, showConfirmButton: false });
                            }
                        } else {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Create &amp; Select Account');
                        let msg = 'Failed to create account. Please check inputs.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        if (typeof showAlert === 'function') {
                            showAlert('error', msg);
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                });
            });

            // Ensure backdrop is properly removed and screen does not stay dim when modals close
            $(document).on('hidden.bs.modal', '.modal', function () {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open').css({'overflow': '', 'padding-right': ''});
            });

            // Universal modal close handler for both Bootstrap 4 and Bootstrap 5
            $(document).on('click', '[data-bs-dismiss="modal"], [data-dismiss="modal"]', function(e) {
                const $modal = $(this).closest('.modal');
                if ($modal.length) {
                    $modal.modal('hide');
                    setTimeout(function() {
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open').css({'overflow': '', 'padding-right': ''});
                    }, 250);
                }
            });
        });
    </script>

    <!-- Modal: Add / Manage Invoice Series -->
    <div class="modal fade" id="modalAddInvoiceSeries" tabindex="-1" aria-labelledby="modalAddInvoiceSeriesLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom bg-light px-3 py-2">
                    <h6 class="modal-title fw-bold text-dark mb-0" id="modalAddInvoiceSeriesLabel">
                        <i class="fas fa-barcode text-success me-1"></i> Add Invoice Series
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAddInvoiceSeries">
                    @csrf
                    <div class="modal-body p-3">
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-secondary mb-1">Prefix (e.g., SQ, POS, INV)</label>
                            <input type="text" name="prefix" id="seriesPrefixInput" class="form-control form-control-sm text-uppercase fw-bold" placeholder="e.g. SQ" required style="letter-spacing: 1px;">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-secondary mb-1">Starting Number (Counter)</label>
                            <input type="number" name="next_number" id="seriesNextNumInput" class="form-control form-control-sm fw-bold text-primary" placeholder="e.g. 50" min="1" value="50" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-secondary mb-1">Padding Length (Zero Digits)</label>
                            <select name="padding" id="seriesPaddingSelect" class="form-select form-select-sm fw-bold">
                                <option value="4">4 Digits (e.g., 0050)</option>
                                <option value="6" selected>6 Digits (e.g., 000050)</option>
                                <option value="8">8 Digits (e.g., 00000050)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top p-2 px-3">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm fw-bold px-3" id="btnSaveSeries">
                            <i class="fas fa-save me-1"></i> Save &amp; Select
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
