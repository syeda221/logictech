@extends('admin_panel.layout.app')
@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('assets/vendors/bootstrap-icons/css/bootstrap-icons.min.css') }}">

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container-fluid py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">Payment Vouchers</h4>
                        <p class="text-muted mb-0 small">View and manage all payment vouchers</p>
                    </div>
                    @can('payment.voucher.create')
                        <a class="btn btn-primary shadow-sm fw-bold d-inline-flex align-items-center" href="{{ route('Payment_vochers') }}" style="height: 38px; border-radius: 6px;">
                            <i class="fas fa-plus mr-1" style="margin-right: 5px;"></i> Add Payment Voucher
                        </a>
                    @endcan
                </div>
                <div class="card shadow border-0 rounded-4">
                    <div class="card-body">
                        @php
                            $uniqueParties = $receipts->pluck('party_name')
                                ->map(fn($v) => trim((string) $v))
                                ->filter(fn($v) => $v !== '' && $v !== '-')
                                ->unique()
                                ->sort()
                                ->values();
                        @endphp
                        <div class="p-3 mb-3 rounded-3 border bg-light">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label small fw-bold text-dark mb-1">Live Search</label>
                                    <input type="text" id="pvLiveSearch" class="form-control form-control-sm" placeholder="Search party, voucher, remarks, ref...">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label small fw-bold text-dark mb-1">Vendor / Party</label>
                                    <select id="pvVendorFilter" class="form-select form-select-sm">
                                        <option value="">All Vendors / Parties</option>
                                        @foreach ($uniqueParties as $partyOpt)
                                            <option value="{{ $partyOpt }}">{{ $partyOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-6">
                                    <label class="form-label small fw-bold text-dark mb-1">Voucher No</label>
                                    <input type="text" id="pvVoucherFilter" class="form-control form-control-sm" placeholder="e.g. PV-2026-0008">
                                </div>
                                <div class="col-md-1-5 col-sm-3" style="flex: 0 0 auto; width: 135px;">
                                    <label class="form-label small fw-bold text-dark mb-1">From Date</label>
                                    <input type="date" id="pvFromDate" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-1-5 col-sm-3" style="flex: 0 0 auto; width: 135px;">
                                    <label class="form-label small fw-bold text-dark mb-1">To Date</label>
                                    <input type="date" id="pvToDate" class="form-control form-control-sm">
                                </div>
                                <div class="col-auto d-flex align-items-end gap-2">
                                    <button type="button" id="pvResetFilters" class="btn btn-sm btn-outline-secondary fw-semibold">Reset</button>
                                    <span id="pvMatchBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-2" style="font-size: 0.78rem;">
                                        {{ $receipts->count() }} Vouchers
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive mt-2 mb-4">
                            <table id="example" class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Voucher No</th>
                                        <th>Receipt Date</th>
                                        <th>Entry Date</th>
                                        <th>Type</th>
                                        <th>Party</th>
                                        <th>Reference No</th>
                                        <th>Remarks</th>
                                        <th>Amount</th>
                                        <th>Total Amount</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($receipts as $item)
                                        @php
                                            // JSON decode for fields that are stored as arrays
                                            $amounts = json_decode($item->amount, true);
                                            $amount = is_array($amounts)
                                                ? (float) ($amounts[0] ?? 0)
                                                : (float) $item->amount;

                                            $refs = json_decode($item->reference_no, true);
                                            $reference = is_array($refs) ? implode(', ', $refs) : $item->reference_no;

                                            $narrations = json_decode($item->narration_id, true);
                                            $narration = is_array($narrations)
                                                ? implode(', ', $narrations)
                                                : $item->narration_id;
                                        @endphp
                                        <tr class="pv-row"
                                            data-voucher="{{ strtolower((string) $item->pvid) }}"
                                            data-date="{{ (string) $item->receipt_date }}"
                                            data-party="{{ strtolower((string) $item->party_name) }}"
                                            data-search="{{ strtolower(trim($item->id . ' ' . $item->pvid . ' ' . $item->receipt_date . ' ' . $item->entry_date . ' ' . $item->type_label . ' ' . $item->party_name . ' ' . $reference . ' ' . $item->remarks . ' ' . $item->total_amount)) }}">
                                            <td>{{ $item->id }}</td>
                                            <td>{{ $item->pvid }}</td>
                                            <td>{{ $item->receipt_date }}</td>
                                            <td>{{ $item->entry_date }}</td>
                                            <td>{{ $item->type_label }}</td>
                                            <td>{{ $item->party_name }}</td>

                                            <td>{{ $reference }}</td>
                                            <td>{{ $item->remarks }}</td>
                                            <td>{{ number_format($amount, 2) }}</td>
                                            <td>{{ number_format((float) $item->total_amount, 2) }}</td>
                                            <td>{{ $item->created_at }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <a href="{{ route('edit_Pay_vochers', $item->id) }}" class="btn btn-sm btn-primary shadow-sm" title="Edit Voucher">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="{{ route('Paymentprint', $item->id) }}" target="_blank" class="btn btn-sm btn-danger shadow-sm" title="Print Voucher">
                                                        <i class="bi bi-printer"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>

                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    var searchEl = document.getElementById('pvLiveSearch');
    var vendorEl = document.getElementById('pvVendorFilter');
    var voucherEl = document.getElementById('pvVoucherFilter');
    var fromEl = document.getElementById('pvFromDate');
    var toEl = document.getElementById('pvToDate');
    var resetEl = document.getElementById('pvResetFilters');
    var badgeEl = document.getElementById('pvMatchBadge');

    function applyPvFilters() {
        var q = (searchEl ? searchEl.value : '').trim().toLowerCase();
        var vendor = (vendorEl ? vendorEl.value : '').trim().toLowerCase();
        var voucher = (voucherEl ? voucherEl.value : '').trim().toLowerCase();
        var fromDate = fromEl ? fromEl.value : '';
        var toDate = toEl ? toEl.value : '';

        var rows = document.querySelectorAll('#example tbody tr.pv-row');
        var visible = 0;
        rows.forEach(function (row) {
            var rVoucher = row.getAttribute('data-voucher') || '';
            var rDate = row.getAttribute('data-date') || '';
            var rParty = row.getAttribute('data-party') || '';
            var rSearch = row.getAttribute('data-search') || '';

            var match = true;
            if (q && rSearch.indexOf(q) === -1) match = false;
            if (vendor && rParty !== vendor) match = false;
            if (voucher && rVoucher.indexOf(voucher) === -1) match = false;
            if (fromDate && rDate && rDate < fromDate) match = false;
            if (toDate && rDate && rDate > toDate) match = false;

            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (badgeEl) {
            badgeEl.textContent = visible + ' Voucher' + (visible === 1 ? '' : 's');
        }
    }

    [searchEl, voucherEl].forEach(function (el) {
        if (el) el.addEventListener('input', applyPvFilters);
    });
    [vendorEl, fromEl, toEl].forEach(function (el) {
        if (el) el.addEventListener('change', applyPvFilters);
    });
    if (resetEl) {
        resetEl.addEventListener('click', function () {
            if (searchEl) searchEl.value = '';
            if (vendorEl) {
                vendorEl.value = '';
                if (window.jQuery && jQuery(vendorEl).hasClass('select2-hidden-accessible')) {
                    jQuery(vendorEl).val('').trigger('change');
                }
            }
            if (voucherEl) voucherEl.value = '';
            if (fromEl) fromEl.value = '';
            if (toEl) toEl.value = '';
            applyPvFilters();
        });
    }

    if (window.jQuery && jQuery.fn && jQuery.fn.select2 && vendorEl) {
        jQuery(vendorEl).select2({ width: '100%', allowClear: true, placeholder: 'All Vendors / Parties' })
            .on('change', applyPvFilters);
    }
})();
</script>
@endsection
