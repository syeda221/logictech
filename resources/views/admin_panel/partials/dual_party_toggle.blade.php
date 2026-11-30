@php
    $mode = $mode ?? 'customer';
    $isChecked = (bool) ($isChecked ?? false);
    $compact = (bool) ($compact ?? false);
    $uid = $uid ?? ('dp_' . uniqid());
    $linkedId = $linkedId ?? null;
    $linkedName = $linkedName ?? null;
    $hasPartnerTransactions = (bool) ($hasPartnerTransactions ?? false);
    $partnerLabel = $mode === 'vendor' ? 'Customer' : 'Vendor';
    $linkFieldName = $mode === 'vendor' ? 'linked_customer_id' : 'linked_vendor_id';
    $titleText = $mode === 'vendor'
        ? 'As Both (Vendor & Customer)'
        : 'As Both (Customer & Vendor)';
    $helpText = $mode === 'vendor'
        ? 'Turn ON to also use this vendor as a customer in Sales, Quotations & Receipts.'
        : 'Turn ON to also use this customer as a vendor in Purchases & Payments.';
@endphp

@once
<style>
    .dp-toggle-card {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1.5px solid #bfdbfe;
        border-radius: 10px;
        padding: 10px 14px;
        transition: all 0.2s ease;
    }
    .dp-toggle-card.dp-active {
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-color: #4f46e5;
    }
    .dp-toggle-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        cursor: pointer;
        margin: 0;
    }
    .dp-switch-wrap {
        position: relative;
        display: inline-block;
        width: 46px;
        height: 24px;
        flex-shrink: 0;
    }
    .dp-switch-wrap input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .dp-slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: #cbd5e1;
        transition: .25s;
        border-radius: 24px;
    }
    .dp-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: #ffffff;
        transition: .25s;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .dp-switch-wrap input:checked + .dp-slider {
        background-color: #4f46e5;
    }
    .dp-switch-wrap input:checked + .dp-slider:before {
        transform: translateX(22px);
    }
    .dp-badge-both {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #4f46e5;
        color: #ffffff;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 50px;
    }
</style>
<script>
    if (!window.__dualPartyToggleInit) {
        window.__dualPartyToggleInit = true;
        document.addEventListener('change', function (e) {
            if (!e.target.classList.contains('dp-is-both-input')) return;
            var card = e.target.closest('.dp-toggle-card');
            if (!card) return;
            var checked = e.target.checked;
            card.classList.toggle('dp-active', checked);
            var linkBox = card.querySelector('.dp-link-box');
            if (linkBox) {
                linkBox.style.display = checked ? 'block' : 'none';
            }
            var warnBox = card.querySelector('.dp-unlink-warn');
            if (warnBox) {
                warnBox.style.display = (!checked && warnBox.dataset.hasTx === '1') ? 'block' : 'none';
            }
        });
        document.addEventListener('reset', function (e) {
            setTimeout(function () {
                e.target.querySelectorAll('.dp-is-both-input').forEach(function (cb) {
                    var card = cb.closest('.dp-toggle-card');
                    if (!card) return;
                    card.classList.toggle('dp-active', cb.checked);
                    var linkBox = card.querySelector('.dp-link-box');
                    if (linkBox) linkBox.style.display = cb.checked ? 'block' : 'none';
                });
            }, 0);
        });
    }
</script>
@endonce

<div class="dp-toggle-card {{ $isChecked ? 'dp-active' : '' }}" id="dp_card_{{ $uid }}">
    <label class="dp-toggle-row" for="dp_is_both_{{ $uid }}">
        <div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: {{ $compact ? '0.82rem' : '0.88rem' }};">
                <i class="fas fa-exchange-alt text-primary"></i>
                <span>{{ $titleText }}</span>
                @if($isChecked && $linkedName)
                    <span class="dp-badge-both">Linked: {{ $linkedName }}</span>
                @endif
            </div>
            <div class="text-muted" style="font-size: {{ $compact ? '0.72rem' : '0.76rem' }}; margin-top: 2px;">
                {{ $helpText }}
            </div>
        </div>
        <span class="dp-switch-wrap">
            <input type="checkbox"
                   class="dp-is-both-input"
                   id="dp_is_both_{{ $uid }}"
                   name="is_both"
                   value="1"
                   {{ $isChecked ? 'checked' : '' }}>
            <span class="dp-slider"></span>
        </span>
    </label>

    @if(!$compact && isset($availablePartners))
        <div class="dp-link-box mt-2 pt-2 border-top border-primary-subtle" style="display: {{ $isChecked ? 'block' : 'none' }};">
            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 0.72rem; text-transform: uppercase;">
                Link Existing {{ $partnerLabel }} (Optional — leave blank to auto-create)
            </label>
            <select name="{{ $linkFieldName }}" id="dp_link_select_{{ $uid }}" class="form-select form-select-sm dp-link-select">
                <option value="">-- Auto-Create New {{ $partnerLabel }} --</option>
                @foreach($availablePartners as $partner)
                    @php
                        $pName = $mode === 'vendor' ? ($partner->customer_name ?? '') : ($partner->name ?? '');
                        $pPhone = $mode === 'vendor' ? ($partner->mobile ?? '') : ($partner->phone ?? '');
                        $pCode = $mode === 'vendor' ? ($partner->customer_id ?? '') : ('VEND-' . str_pad($partner->id, 4, '0', STR_PAD_LEFT));
                    @endphp
                    <option value="{{ $partner->id }}" {{ (string)$linkedId === (string)$partner->id ? 'selected' : '' }}>
                        {{ $pName }} {{ $pCode ? "({$pCode})" : '' }} {{ $pPhone ? "- {$pPhone}" : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    @if($hasPartnerTransactions)
        <div class="dp-unlink-warn alert alert-warning py-1 px-2 mt-2 mb-0 small" data-has-tx="1" style="display: none; font-size: 0.74rem;">
            <i class="fas fa-exclamation-triangle me-1"></i>
            This linked {{ $partnerLabel }} already has transactions. Turning this OFF will unlink them safely without deleting ledger history.
        </div>
    @endif
</div>
