

<script>
    let lastSelectedPriceMode = 'retail';
    /* =========================================
       SHARED SALES LOGIC (Add/Edit)
       ========================================= */

    // --- Helpers ---
    function pad(n) {
        return n < 10 ? '0' + n : n
    }

    function setNowStamp() {
        if ($('#entryDateTime').length) {
            const d = new Date();
            const dt =
                `${pad(d.getDate())}-${pad(d.getMonth()+1)}-${String(d.getFullYear()).slice(-2)} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            const dOnly = `${pad(d.getDate())}-${pad(d.getMonth()+1)}-${String(d.getFullYear()).slice(-2)}`;
            $('#entryDateTime').text('Entry Date_Time: ' + dt);
            $('#entryDate').text('Date: ' + dOnly);
        }
    }

    setNowStamp();
    setInterval(setNowStamp, 60 * 1000);

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('input[name="_token"]').val()
        }
    });

    function showGridAlert(msg, type = 'warning') {
        const $row = $('#gridAlertRow');
        const $text = $('#gridAlertText');
        const $box = $('#gridAlertBox');
        if ($row.length && $text.length) {
            $text.text(msg);
            if ($box.length) {
                $box.removeClass('alert-warning alert-danger alert-info text-dark text-danger text-warning border-warning border-danger');
                if (type === 'danger' || type === 'error') {
                    $box.addClass('alert-danger text-danger border border-danger').css({
                        'background-color': '#fee2e2',
                        'color': '#991b1b',
                        'border-color': '#f87171'
                    });
                    $box.find('.alert-icon').removeClass('fa-info-circle').addClass('fa-exclamation-triangle text-danger');
                } else {
                    $box.addClass('alert-warning border border-warning').css({
                        'background-color': '#fff3cd',
                        'color': '#856404',
                        'border-color': '#ffeeba'
                    });
                    $box.find('.alert-icon').removeClass('text-danger fa-info-circle').addClass('fa-exclamation-triangle text-warning');
                }
            }
            $row.removeClass('d-none');
            clearTimeout(window.gridAlertTimer);
            window.gridAlertTimer = setTimeout(() => {
                $row.addClass('d-none');
            }, 6000);
        }
    }

    function isWalkinActive() {
        const $toggle = $('#walkinToggle');
        if ($toggle.length) {
            if ($toggle.is(':checkbox')) {
                return $toggle.is(':checked');
            }
            return $toggle.val() === '1';
        }
        return $('#walkinNameInput').is(':visible');
    }

    function showAlert(type, msg) {
        const el = $('#alertBox');
        if (el.length) {
            el.removeClass('d-none alert-success alert-danger alert-warning').addClass('alert-' + type).text(msg)
                .show();
            setTimeout(() => el.addClass('d-none'), 5000);
        }
        if (typeof Swal !== 'undefined' && (type === 'error' || type === 'warning')) {
            Swal.fire({
                icon: type,
                title: type === 'warning' ? 'Attention' : 'Error',
                text: msg,
                confirmButtonColor: '#2563eb'
            });
        }
    }

    function toNum(v) {
        if (typeof v === 'number') return v;
        if (!v) return 0;
        // Handle thousands separator (comma)
        const str = v.toString().replace(/,/g, '');
        return parseFloat(str) || 0;
    }

    /* =========================================
       PRODUCT SELECT2
       ========================================= */
    function initProductSelect2($el) {
        $el.select2({
            placeholder: 'Search Product (Name / SKU / Barcode)',
            allowClear: true,
            width: '100%',
            ajax: {
                url: '{{ route('products.ajax.search') }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        term: params.term,
                        page: params.page || 1,
                        item_type: 'finish_goods'
                    };
                },
                processResults: function(data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.results,
                        pagination: {
                            more: data.pagination.more
                        }
                    };
                },
                cache: true
            },
            minimumInputLength: 0,
            templateResult: formatProduct,
            templateSelection: formatSelection
        });
    }

    function formatProduct(repo) {
        if (repo.loading) return repo.text;
        let sku = repo.sku || 'N/A';

        return $(`
        <div>
            <div class="fw-bold">${repo.name || repo.text}</div>
            <small class="text-muted">SKU: ${sku}</small>
        </div>
    `);
    }

    function formatSelection(repo) {
        return repo.name || repo.text;
    }


    /* =========================================
       CORE LOGIC
       ========================================= */

    function updateRowIndexes() {
        $('#salesTableBody tr:not(.specs-subrow)').each(function(index) {
            $(this).find('.row-index').text(index + 1);
            $(this).next('.specs-subrow').find('.specs-row-num').text(index + 1);
        });
    }

    function addNewRow() {
        const isWholesale = lastSelectedPriceMode === 'wholesale';
        const btnText = isWholesale ? 'W' : 'R';
        const btnClass = isWholesale ? 'btn-outline-info' : 'btn-outline-success';
        const btnTitle = isWholesale ? 'Wholesale Mode' : 'Retail Mode';

        const rowHtml = `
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
        <button type="button" class="btn btn-sm ${btnClass} price-mode-row-toggle px-1 py-0" 
                data-mode="${lastSelectedPriceMode}" title="${btnTitle}" style="font-size: 0.65rem; height: 24px; min-width: 20px; font-weight: bold;">
          ${btnText}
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
               class="btn btn-outline-secondary discount-toggle"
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
  </tr>`;

        const $row = $(rowHtml);
        $('#salesTableBody').append($row);
        initProductSelect2($row.first().find('.product'));
        updateRowIndexes();
    }

    // --- Loading Data for Rows ---

    function fetchProductPrice($row, productId) {
        console.log('Fetching price for product:', productId);
        $.get('{{ route('get-price') }}', {
            product_id: productId
        }).done(function(pRes) {
            // Fill Item Code
            $row.find('.item-code-display').val(pRes.item_code || '');

            // Auto-fill Model / Specs
            if (pRes.model || pRes.brand) {
                $row.find('.model-input').val(pRes.model || pRes.brand);
            }

            if (pRes.unit_name) {
                $row.find('.unit-display').val(pRes.unit_name);
            } else if (pRes.size_mode === 'by_kg') {
                $row.find('.unit-display').val('Kg');
            } else if (pRes.size_mode === 'by_meter') {
                $row.find('.unit-display').val('Mtr');
            } else {
                $row.find('.unit-display').val('Pcs');
            }

            // Populate Fields
            $row.find('.retail-price').val(pRes.retail_price || 0);
            $row.find('.wholesale-price').val(pRes.wholesale_price || 0);
            $row.find('.weight-per-piece').val(pRes.weight_per_piece || 0);
             
            let rowMode = $row.find('.price-mode-row-toggle').attr('data-mode') || 'retail';
            let wsPrice = parseFloat(pRes.wholesale_price) || 0;
            let rate = (rowMode === 'wholesale' && wsPrice > 0) ? wsPrice : (pRes.retail_price || 0);

            // Visible price logic: usually per piece, but ensure consistent display
            if (pRes.size_mode == "by_cartons") {
                $row.find('.visible-price').val(pRes.sale_price_per_piece || rate || 0);
            } else if (pRes.size_mode == "by_pieces" || pRes.size_mode == "by_kg" || pRes.size_mode == "by_gm" || pRes.size_mode == "by_meter") {
                $row.find('.visible-price').val(pRes.sale_price_per_piece || rate || 0);
            } else {
                $row.find('.visible-price').val(pRes.price_per_m2 || rate || 0);
            }

            $row.find('.pack-qty').val(pRes.pieces_per_box || 1);
            $row.find('.price-per-piece').val($row.find('.visible-price').val() || 0);

            $row.find('.size-h').val(pRes.height || '-');
            $row.find('.size-w').val(pRes.width || '-');
            $row.find('.size-mode-text').val(pRes.size_mode || '-');

            // Set default discount
            $row.find('.discount-value').val(pRes.sale_discount_percent || 0);

            $row.data('size_mode', pRes.size_mode);
            $row.data('pieces_per_box', pRes.pieces_per_box || 1);
            $row.data('price_per_m2', pRes.price_per_m2 || 0);

            setupRowQtyToggle($row, pRes.size_mode);

            computeRow($row);
        }).fail(function(err) {
            console.error('Price fetch failed', err);
        });
    }

    function loadWarehousesForProduct($row, productId, preSelectId = null) {
        var $whInput = $row.find('.warehouse');
        if (!$whInput.val()) {
            $whInput.val("{{ auth()->user()->warehouse_id ?? 1 }}");
        }

        const variantStockVal = $row.find('.variant-stock-value').val();
        if (variantStockVal !== '' && variantStockVal !== undefined) {
            $row.find('.stock').val(variantStockVal);
            return;
        }

        $.get('{{ route('warehouses.get') }}', {
                product_id: productId
            })
            .done(function(warehouses) {
                var targetWhId = preSelectId || $whInput.val() || "{{ auth()->user()->warehouse_id ?? 1 }}";
                var validWarehouses = Array.isArray(warehouses) ? warehouses : [];
                var matched = validWarehouses.find(function(w) { return w.warehouse_id == targetWhId; });
                if (!matched && validWarehouses.length > 0) {
                    matched = validWarehouses[0];
                }

                if (matched) {
                    $whInput.val(matched.warehouse_id);
                    let disp;
                    const ppb = parseFloat(matched.ppb) || 1;

                    if ((matched.size_mode === 'by_cartons' || matched.size_mode === 'by_size') && ppb > 1) {
                        const boxes = Math.floor(matched.boxes || 0);
                        const loose = matched.stock % ppb;
                        disp = loose > 0 ? `${boxes}.${loose}` : boxes;
                    } else if (matched.size_mode === 'by_kg') {
                        const s = parseFloat(matched.stock) || 0;
                        if (s > 0 && s < 1) {
                            const gm = (s * 1000).toFixed(1);
                            disp = `${s.toFixed(2)} Kg (${gm} Gm)`;
                        } else {
                            disp = `${s.toFixed(2)} Kg`;
                        }
                    } else {
                        disp = matched.stock;
                    }
                    if (!$row.find('.stock').val()) {
                        $row.find('.stock').val(disp);
                    }
                }
            })
            .fail(function(xhr) {
                console.error('Warehouse fetch error:', xhr);
            });
    }


    // --- Calculation ---

    function computeRow($row, isManual = false) {
        const rp = toNum($row.find('.retail-price').val()); // Box Price
        const visiblePrice = toNum($row.find('.visible-price').val());
        const weightPerPiece = parseFloat($row.find('.weight-per-piece').val()) || 0;

        const m2_per_piece = parseFloat($row.find('.size-h').val() * $row.find('.size-w').val() / 10000);

        const sizeMode = $row.data('size_mode') || $row.find('.size-mode-text').val();
        const packQty = parseFloat($row.find('.pack-qty').val()) || 1;

        const rawQtyStr = ($row.find('.carton-qty').val() || '').toString().trim();
        const rawQty = parseFloat(rawQtyStr) || 0;
        const loosePcs = parseFloat($row.find('.loose-pcs-input').val()) || 0;
        const unitMode = $row.find('.qty-unit-toggle').attr('data-unit-mode') || 'main';

        // Unit Price from visible-price
        let unitPrice = toNum($row.find('.visible-price').val());

        let baseQty = rawQty;
        let pcsDisplay = rawQty;
        let gross = 0;

        if (sizeMode === 'by_cartons') {
            if (unitMode === 'pcs') {
                // Selling in Pieces: unitPrice is price per piece
                pcsDisplay = rawQty;
                baseQty = packQty > 0 ? (rawQty / packQty) : rawQty;
                gross = rawQty * unitPrice;
            } else {
                // Selling in Cartons: unitPrice is price per carton
                if (rawQtyStr.includes('.')) {
                    const parts = rawQtyStr.split('.');
                    const boxes = parseInt(parts[0]) || 0;
                    const loose = parseInt(parts[1]) || 0;
                    pcsDisplay = (boxes * packQty) + loose + loosePcs;
                    baseQty = packQty > 0 ? (pcsDisplay / packQty) : rawQty;
                    const piecePrice = packQty > 0 ? (unitPrice / packQty) : unitPrice;
                    gross = (boxes * unitPrice) + (loose * piecePrice) + (loosePcs * piecePrice);
                } else {
                    pcsDisplay = (rawQty * packQty) + loosePcs;
                    baseQty = rawQty;
                    const piecePrice = packQty > 0 ? (unitPrice / packQty) : unitPrice;
                    gross = (rawQty * unitPrice) + (loosePcs * piecePrice);
                }
            }
        } else if (sizeMode === 'by_kg' || sizeMode === 'by_gm') {
            if (unitMode === 'gm') {
                baseQty = rawQty / 1000;
                pcsDisplay = baseQty;
                gross = rawQty * unitPrice; // unitPrice is per Gm
            } else {
                baseQty = rawQty;
                pcsDisplay = rawQty;
                gross = rawQty * unitPrice; // unitPrice is per Kg
            }
        } else if (sizeMode === 'by_feet' || sizeMode === 'by_meter') {
            if (unitMode === 'in') {
                baseQty = rawQty / 12;
            } else {
                baseQty = rawQty;
            }
            pcsDisplay = baseQty.toFixed(3);
            gross = rawQty * unitPrice;
        } else if (sizeMode === 'by_size') {
            gross = m2_per_piece * baseQty * unitPrice;
            if (!m2_per_piece) gross = 0;
        } else {
            gross = baseQty * unitPrice;
        }

        // Sync hidden qty and total-pieces field for backend
        $row.find('.sales-qty').val(baseQty);
        $row.find('.total-pieces').val(pcsDisplay);
        $row.find('.price-per-piece').val(unitPrice);

        let discValue = toNum($row.find('.discount-value').val());
        const discType = $row.find('.discount-toggle').data('type') || $row.find('.discount-type-hidden').val() || 'percent';
        let dam = 0;

        // Restriction Check & Clamping:
        if (discValue < 0) {
            discValue = 0;
            $row.find('.discount-value').val(0);
        }

        if (discType === 'percent') {
            if (discValue > 100) {
                discValue = 100;
                $row.find('.discount-value').val(100);
                showGridAlert('Discount cannot exceed 100%!', 'warning');
            }
            dam = discValue > 0 ? (gross * discValue) / 100 : 0;
        } else {
            // PKR mode: cannot exceed line gross amount
            if (gross > 0 && discValue > gross) {
                discValue = gross;
                $row.find('.discount-value').val(gross.toFixed(2));
                showGridAlert('Discount cannot exceed the total amount (Rs. ' + gross.toFixed(2) + ')!', 'warning');
            }
            dam = discValue > 0 ? discValue : 0;
        }

        dam = Math.min(gross, Math.max(0, dam));
        $row.find('.discount-amount').val(dam.toFixed(2));

        const netRow = Math.max(0, gross - dam);
        $row.find('.gross-amount').val(gross.toFixed(2));

        // Line Tax / GST Calculation
        const itemTaxPct = Math.max(0, toNum($row.find('.item-tax-percent').val()));
        let itemTaxAmt = 0;
        if (itemTaxPct > 0) {
            itemTaxAmt = Math.round(((netRow * itemTaxPct) / 100) * 100) / 100;
        }
        $row.find('.item-tax-amount').val(itemTaxAmt.toFixed(2));

        // Update row GST toggle buttons if present
        const $rowGstBtn = $row.find('.btn-toggle-row-gst');
        const $cellGstBtn = $row.find('.btn-row-gst');
        if (itemTaxPct > 0) {
            if ($rowGstBtn.length) {
                $rowGstBtn.addClass('btn-success text-white').removeClass('btn-outline-success');
                $rowGstBtn.find('.row-gst-btn-text').text('GST ' + itemTaxPct + '%');
            }
            if ($cellGstBtn.length) {
                $cellGstBtn.addClass('btn-success text-white').removeClass('btn-outline-success');
            }
        } else {
            if ($rowGstBtn.length) {
                $rowGstBtn.removeClass('btn-success text-white').addClass('btn-outline-success');
                $rowGstBtn.find('.row-gst-btn-text').text('+ GST %');
            }
            if ($cellGstBtn.length) {
                $cellGstBtn.removeClass('btn-success text-white').addClass('btn-outline-success');
            }
        }

        const lineTotalWithTax = netRow + itemTaxAmt;
        $row.find('.sales-amount').val(lineTotalWithTax.toFixed(2));

        if (typeof updateGrandTotals === 'function') {
            updateGrandTotals();
        }
    }

    function calculateLine($row) {
        computeRow($row);
    }

    function updateGrandTotals() {
        let tQty = 0;
        let tGross = 0;
        let tLineDisc = 0;
        let tLineTax = 0;
        let tNet = 0;

        $('#salesTableBody tr:not(.specs-subrow)').each(function() {
            const $r = $(this);
            let gross = toNum($r.find('.gross-amount').val());
            const dam = toNum($r.find('.discount-amount').val());
            const taxAmt = toNum($r.find('.item-tax-amount').val());
            const net = Math.max(0, gross - dam);
            
            if (gross <= 0 && net > 0) gross = net + dam;

            // Piece calc: use total-pieces field (already computed)
            const pieces = parseInt($r.find('.total-pieces').val()) || 0;

            tQty += pieces;
            tGross += gross;
            tLineDisc += dam;
            tLineTax += taxAmt;
            tNet += net;
        });

        const isWalkin = isWalkinActive();
        
        let orderDisc = 0;
        if (isWalkin) {
            orderDisc = toNum($('#walkinDiscountRs').val());
            $('#discountPercent').val(0); // clear percent
        } else {
            const orderPct = toNum($('#discountPercent').val());
            orderDisc = (tNet * orderPct) / 100;
        }

        const totalDiscount = tLineDisc + orderDisc;
        const currentInvoiceSubtotal = Math.max(0, tGross - totalDiscount);

        // GST / Sales Tax Calculation
        const isGstActive = $('#gstFooterRow').length > 0 && !$('#gstFooterRow').hasClass('d-none');
        let gstPercent = isGstActive ? toNum($('#gstPercentInput').val()) : 0;
        let gstAmount = tLineTax;

        // If line items have no tax, but footer row is active with percent, calculate from subtotal
        if (gstAmount <= 0 && isGstActive && gstPercent > 0) {
            gstAmount = Math.round(((currentInvoiceSubtotal * gstPercent) / 100) * 100) / 100;
        }

        // Find maximum/active row tax percent if any row has tax entered
        let maxRowTaxPercent = 0;
        $('#salesTableBody tr:not(.specs-subrow)').each(function() {
            const rTax = toNum($(this).find('.item-tax-percent').val());
            if (rTax > 0) maxRowTaxPercent = rTax;
        });

        let displayRate = 0;
        if (currentInvoiceSubtotal > 0 && gstAmount > 0) {
            displayRate = Math.round((gstAmount / currentInvoiceSubtotal) * 100 * 10) / 10;
        } else if (maxRowTaxPercent > 0) {
            displayRate = maxRowTaxPercent;
        } else if (isGstActive && gstPercent > 0) {
            displayRate = gstPercent;
        }

        $('#gstAmountDisplay').text(gstAmount.toFixed(2));
        $('#taxAmountInput').val(gstAmount.toFixed(2));
        $('#summaryGstRate').text(displayRate);
        $('#summaryGstAmount').text(gstAmount.toFixed(2));
        $('#summaryGstRow').removeClass('d-none');

        if (!isGstActive && gstAmount <= 0 && maxRowTaxPercent <= 0) {
            $('#gstPercentInput').prop('disabled', true).val(0);
            $('#taxAmountInput').prop('disabled', true).val('0.00');
        } else {
            $('#gstPercentInput').prop('disabled', false);
            $('#taxAmountInput').prop('disabled', false);
        }

        if (gstAmount > 0 || displayRate > 0) {
            $('#bottomGstVal').text(gstAmount.toFixed(2));
            $('#bottomGstStrip').removeClass('d-none');
            $('#btnToggleGst').addClass('btn-success text-white').removeClass('btn-erp-pill-outline');
            $('#gstBtnLabel').text('GST (' + displayRate + '%)');
        } else {
            $('#bottomGstStrip').addClass('d-none');
            $('#btnToggleGst').removeClass('btn-success text-white').addClass('btn-erp-pill-outline');
            $('#gstBtnLabel').text('+ GST %');
        }

        const currentInvoiceTotal = currentInvoiceSubtotal + gstAmount;
        const prev = toNum($('#previousBalance').val());
        
        let receipts = 0;
        $('.rv-amount').each(function() {
            receipts += toNum($(this).val());
        });

        const payable = Math.max(0, currentInvoiceTotal + prev - receipts);

        $('#tQty').text(tQty.toFixed(0));
        $('#tGross').text(tGross.toFixed(2));
        $('#bottomInvoiceTotal').text(tGross.toFixed(2));
        $('#tLineDisc').text(totalDiscount.toFixed(2));
        $('#bottomTotalDiscount').text(totalDiscount.toFixed(2));
        $('#tSub').text(currentInvoiceTotal.toFixed(2));
        $('#tOrderDisc').text(orderDisc.toFixed(2));
        $('#tPrev').text(prev.toFixed(2));
        $('#tPayable').text(payable.toFixed(2));
        $('#totalAmount').text(currentInvoiceTotal.toFixed(2));
        $('#walkinNetTotal').text(currentInvoiceTotal.toFixed(2));
        $('#bottomPaymentsTotal').text(receipts.toFixed(2));
        $('#receiptsTotalBadge').text(receipts.toFixed(2));
        $('#receiptsTotal').text(receipts.toFixed(2));
        $('#itemsRowCount').text($('#salesTableBody tr:not(.specs-subrow)').length);

        // Display current bill total after all discounts
        $('#tCurrentBill').text(currentInvoiceTotal.toFixed(2));

        // Balance Amount Calculation (Excel Orders Sheet Flow: Invoice Total - Discount - Advance Payment)
        const balanceAmount = currentInvoiceTotal - receipts;
        let balanceDisplay = '';
        if (balanceAmount > 0) {
            balanceDisplay = balanceAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            $('#walkinChange, #bottomChangeVal')
                .removeClass('text-success text-warning bg-success text-white')
                .addClass('text-danger')
                .text(balanceDisplay);
        } else if (balanceAmount === 0) {
            balanceDisplay = '0.00';
            $('#walkinChange, #bottomChangeVal')
                .removeClass('text-danger text-warning')
                .addClass('text-success')
                .text(balanceDisplay);
        } else {
            const change = Math.abs(balanceAmount);
            balanceDisplay = '-' + change.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            $('#walkinChange, #bottomChangeVal')
                .removeClass('text-danger text-warning')
                .addClass('text-success')
                .text(balanceDisplay);
        }

        $('#backendChange').val(balanceAmount <= 0 ? Math.abs(balanceAmount).toFixed(2) : 0);
        $('#subTotal1').val(tGross.toFixed(2));
        $('#subTotal2').val(currentInvoiceTotal.toFixed(2));
        $('#discountAmount').val(orderDisc.toFixed(2));
        $('#totalBalance').val(currentInvoiceTotal.toFixed(2));
        $('input[name="cash"]').val(receipts.toFixed(2));

        // Update Premium Horizontal Card Values
        // 1. Customer Name
        let customerName = "Select Customer";
        const customerVal = $('#customerSelect').val();
        if (customerVal) {
            const customerData = $('#customerSelect').select2 ? $('#customerSelect').select2('data') : null;
            if (customerData && customerData.length > 0 && customerData[0].customer) {
                customerName = customerData[0].customer.customer_name;
            } else {
                const text = $('#customerSelect').find(':selected').text() || '';
                const parts = text.split(' — ');
                customerName = parts.length > 1 ? parts[1] : (text || "Select Customer");
            }
        }
        $('#cc_customer_name').text(customerName);

        // 2. Previous Balance
        const prevAbs = Math.abs(prev);
        const prevSuffix = prev >= 0 ? 'Dr' : 'Cr';
        $('#cc_prev_bal_val').text('Rs ' + prevAbs.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 2}));
        $('#cc_prev_bal_suffix').text(prevSuffix);
        if (prev >= 0) {
            $('#cc_prev_bal_val, #cc_prev_bal_suffix').removeClass('text-success').addClass('text-danger');
        } else {
            $('#cc_prev_bal_val, #cc_prev_bal_suffix').removeClass('text-danger').addClass('text-success');
        }

        // 3. Current Bill
        $('#cc_current_bill').text('Rs ' + currentInvoiceTotal.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 2}));

        // 4. Paid Now
        $('#cc_paid_now').text('Rs ' + receipts.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 2}));

        // 5. Closing Balance
        const actualClosingBal = currentInvoiceTotal + prev - receipts;
        const closingAbs = Math.abs(actualClosingBal);
        const closingSuffix = actualClosingBal >= 0 ? 'Dr' : 'Cr';
        $('#cc_closing_bal_val').text('Rs ' + closingAbs.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 2}));
        $('#cc_closing_bal_suffix').text(closingSuffix);
        if (actualClosingBal >= 0) {
            $('#cc_closing_bal_val, #cc_closing_bal_suffix').removeClass('text-success').addClass('text-danger');
        } else {
            $('#cc_closing_bal_val, #cc_closing_bal_suffix').removeClass('text-danger').addClass('text-success');
        }
    }


    /* =========================================
       VALIDATION & SAVE
       ========================================= */

    function serializeForm() {
        return $('#saleForm').serialize();
    }

    function canPost() {
        let ok = false;
        $('#salesTableBody tr:not(.specs-subrow)').each(function() {
            const pid = $(this).find('.product-id-hidden').val();
            const cartons = parseInt($(this).find('.carton-qty').val()) || 0;
            const loose   = parseInt($(this).find('.loose-pcs-input').val()) || 0;
            if (pid && (cartons > 0 || loose > 0)) {
                ok = true;
                return false;
            }
        });
        return ok;
    }

    function refreshPostedState() {
        const state = canPost();
        $('#btnPosted, #btnHeaderPosted').prop('disabled', !state);
    }

    function ensureSaved(redirectAfter = false) {
        return new Promise(function(resolve, reject) {
            const existing = $('#booking_id').val();
            let url = '{{ route('sales.store') }}';
            let method = 'POST';
            if (existing) {
                url = '{{ route('sales.update', ':id') }}'.replace(':id', existing);
                method = 'PUT';
            }

            $('#btnSave, #btnHeaderPosted, #btnPosted, #btnSaveAndComplete, #btnSaveAndComplete2, #btnHeaderSaveSale').prop('disabled', true);

            $.ajax({
                url: url,
                type: method,
                data: serializeForm(),
                success: function(res) {
                    $('#btnSave, #btnHeaderPosted, #btnPosted, #btnSaveAndComplete, #btnSaveAndComplete2, #btnHeaderSaveSale').prop('disabled', false);
                    if (res?.ok) {
                        const bid = res.booking_id || existing;
                        $('#booking_id').val(bid);
                        const docUrl = res.technical_doc_url || ('{{ url("sales") }}/' + bid + '/technical-doc');
                        const invoiceUrl = res.invoice_url || res.receipt_url || ('{{ url("sales") }}/' + bid + '/receipt?from=pos');
                        const actionButtonsHtml = `
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <a href="${invoiceUrl}" target="_blank" class="btn btn-success btn-sm px-3 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5" style="border-radius: 6px;">
                                    <i class="fas fa-print"></i> View / Print Invoice
                                </a>
                                <a href="${docUrl}" target="_blank" class="btn btn-primary btn-sm px-3 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5" style="border-radius: 6px;">
                                    <i class="fas fa-file-contract"></i> View / Print Technical Sheet
                                </a>
                            </div>`;
                        if (redirectAfter) {
                            Swal.fire({
                                title: 'Order Saved Successfully!',
                                html: `<p class="mb-3 text-muted" style="font-size: 0.95rem;">Sale booking saved successfully. Print the Technical Sheet now to record specs and serial numbers manually during assembly.</p>${actionButtonsHtml}`,
                                icon: 'success',
                                showConfirmButton: true,
                                confirmButtonColor: '#2563eb',
                                confirmButtonText: 'Go to Orders'
                            }).then(() => {
                                window.location.href = "{{ route('sale.index') }}";
                            });
                        } else {
                            Swal.fire({
                                title: 'Saved',
                                html: `<p class="mb-3 text-muted" style="font-size: 0.95rem;">Sale saved successfully.</p>${actionButtonsHtml}`,
                                icon: 'success',
                                confirmButtonColor: '#2563eb'
                            });
                        }
                        resolve(bid);
                    } else {
                        Swal.fire('Error', res.msg || 'Save failed', 'error');
                        reject(res);
                    }
                },
                error: function(xhr) {
                    $('#btnSave, #btnHeaderPosted, #btnPosted, #btnSaveAndComplete, #btnSaveAndComplete2, #btnHeaderSaveSale').prop('disabled', false);
                    let errMsg = 'Save error';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            let resp = JSON.parse(xhr.responseText);
                            if (resp.message) errMsg = resp.message;
                        } catch(e) {}
                    }
                    Swal.fire('Error', errMsg, 'error');
                    reject(xhr);
                }
            });
        });
    }

    function postNow() {
        let formData = $('#saleForm').serializeArray();
        formData = formData.filter(item => item.name !== '_method');

        $.post('{{ route('sales.post_final') }}', $.param(formData))
            .done(function(res) {
                if (res?.ok) {
                    window.open(res.invoice_url, '_blank');
                    Swal.fire({
                        title: 'Success!',
                        text: 'Posted & invoice opened',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    setTimeout(() => window.location.href = "{{ route('sale.index') }}", 2000);
                } else {
                    Swal.fire('Post Failed', res.msg || 'Post failed', 'error');
                }
            })
            .fail(function(xhr) {
                let errMsg = 'Post error';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errMsg = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    try {
                        let resp = JSON.parse(xhr.responseText);
                        if (resp.message) errMsg = resp.message;
                    } catch(e) {}
                }
                Swal.fire('Error', errMsg, 'error');
            });
    }

    // Validation Utils
    function markInvalid($el) {
        $el.addClass('invalid-input invalid-select');
        $el.closest('td').addClass('invalid-cell');
    }

    function clearInvalid($el) {
        $el.removeClass('invalid-input invalid-select');
        $el.closest('td').removeClass('invalid-cell');
    }

    function clearAllInvalids() {
        $('.invalid-input, .invalid-select').removeClass('invalid-input invalid-select');
        $('.invalid-cell').removeClass('invalid-cell');
    }

    function cleanupEmptyRows() {
        $('#salesTableBody tr:not(.specs-subrow)').each(function() {
            const $r = $(this);
            const prod = $r.find('.product-id-hidden').val();
            const wh = $r.find('.warehouse').val();
            const cartons = parseInt($r.find('.carton-qty').val()) || 0;
            const loose   = parseInt($r.find('.loose-pcs-input').val()) || 0;
            const qty = cartons + loose;
            if ((qty <= 0) || ((!prod || prod === '') && (!wh || wh === ''))) {
                if ($('#salesTableBody tr:not(.specs-subrow)').length > 1) {
                    $r.next('.specs-subrow').remove();
                    $r.remove();
                } else {
                    // clear last row if needed
                    $r.find('select').val('');
                    $r.find('input').val('');
                    $r.find('.carton-qty').val(0);
                    $r.find('.loose-pcs-input').val(0);
                    $r.find('.stock').val('');
                    $r.find('.sales-amount').val('0');
                    $r.next('.specs-subrow').find('input').val('');
                }
            }
        });
        if ($('#salesTableBody tr:not(.specs-subrow)').length === 0) addNewRow();
    }

    function validateHeader() {
        let ok = true;
        let firstMessage = null;
        let firstEl = null;

        const isWalkin = isWalkinActive();

        if (isWalkin) {
            const walkinName = $('#walkinNameInput').val().trim();
            if (!walkinName) {
                ok = false;
                firstMessage = 'Please enter a Walk-in Customer Name';
                firstEl = $('#walkinNameInput');
                markInvalid($('#walkinNameInput'));
            } else {
                $('#walkinNameInput').removeClass('is-invalid border-danger');
            }
        } else {
            const cust = $('#customerSelect').val();
            if (!cust) {
                ok = false;
                if (!firstMessage) {
                    firstMessage = 'Please select a Customer';
                    firstEl = $('#customerSelect');
                }
                markInvalid($('#customerSelect'));
            }
        }

        return {
            ok,
            firstMessage,
            firstEl
        };
    }

    function validateRows() {
        let ok = true;
        let firstMessage = null;
        let firstEl = null;

        $('#salesTableBody tr:not(.specs-subrow)').each(function(rowIndex) {
            const $row = $(this);
            const $wh = $row.find('.warehouse');
            const $prod = $row.find('.product');
            const $cartonQtyInput = $row.find('.carton-qty');
            const $loosePcsInput = $row.find('.loose-pcs-input');
            const hiddenPid = $row.find('.product-id-hidden').val();
            const prodVal = $prod.val();

            if (!$wh.val()) {
                $wh.val("{{ auth()->user()->warehouse_id ?? 1 }}");
            }

            // If this row has no product selected:
            if (!prodVal && !hiddenPid) {
                // If there are other items in the table, remove this unselected row automatically
                if ($('#salesTableBody tr:not(.specs-subrow)').length > 1) {
                    $row.next('.specs-subrow').remove();
                    $row.remove();
                    return;
                }
                ok = false;
                if (!firstMessage) {
                    firstMessage = 'Bara-e-karam sale mein item select karein (Row ' + (rowIndex + 1) + ')';
                    firstEl = $prod;
                }
                markInvalid($prod);
                return;
            }

            const qtyVal = (parseFloat($cartonQtyInput.val()) || 0) + (parseFloat($loosePcsInput.val()) || 0);
            if (qtyVal <= 0) {
                ok = false;
                if (!firstMessage) {
                    firstMessage = 'Qty daalen row ' + (rowIndex + 1) + ' mein';
                    firstEl = $cartonQtyInput;
                }
                markInvalid($cartonQtyInput);
            }
        });

        return {
            ok,
            firstMessage,
            firstEl
        };
    }

    function validateReceipts() {
        let ok = true;
        let firstMessage = null;
        let firstEl = null;

        $('#rvWrapper .rv-row').each(function(i) {
            const $row = $(this);
            const $acc = $row.find('.rv-account');
            const $amt = $row.find('.rv-amount');
            const amtVal = parseFloat($amt.val() || '0') || 0;

            if (amtVal > 0 && (!$acc.val() || $acc.val() === "")) {
                ok = false;
                if (!firstMessage) {
                    firstMessage = 'Please select Account for receipt row ' + (i + 1);
                    firstEl = $acc;
                }
                markInvalid($acc);
            }
        });

        return {
            ok,
            firstMessage,
            firstEl
        };
    }

    function validateFormAll() {
        clearAllInvalids();

        const h = validateHeader();
        if (!h.ok) return {
            ok: false,
            message: h.firstMessage,
            el: h.firstEl
        };

        const r = validateRows();
        if (!r.ok) return {
            ok: false,
            message: r.firstMessage,
            el: r.firstEl
        };

        const rec = validateReceipts();
        if (!rec.ok) return {
            ok: false,
            message: rec.firstMessage,
            el: rec.firstEl
        };

        return {
            ok: true
        };
    }


    /* =========================================
       EVENT BINDINGS
    ========================================= */

    // Walk-in Toggle Logic
    $('#walkinToggle').on('change', function() {
        const isWalkin = isWalkinActive();
        if (isWalkin) {
            $('#customerSelect').addClass('d-none').next('.select2-container').addClass('d-none');
            $('#walkinNameInput').removeClass('d-none');

            // Auto-fill advance with full net total for walk-in ONLY if empty
            const netVal = toNum($('#totalBalance').val());
            if (netVal > 0 && $('.rv-row').length === 1 && !toNum($('.rv-amount').first().val())) {
                $('.rv-amount').first().val(netVal.toFixed(2));
            }
        } else {
            $('#walkinNameInput').addClass('d-none');
            $('#customerSelect').removeClass('d-none').next('.select2-container').removeClass('d-none');
        }
        if (typeof updateGrandTotals === 'function') updateGrandTotals();
    });


    $(document).ready(function() {

        // Walk-in UI Event Bindings
        $(document).on('input', '#walkinDiscountRs', function() {
            updateGrandTotals();
        });

        // Remove invalid classes on input
        $(document).on('input change', 'select, input, textarea', function() {
            clearInvalid($(this));
        });

        // Product change
        $('#salesTableBody').on('select2:select', '.product', function(e) {
            console.log("product change in shared logic");
            if (window.isEditModeLoading) return; // Block during edit load
            
            const data = e.params.data;
            if (!data.id) return;
            
            const $row = $(this).closest('tr');
            
            let pid = data.id.toString().split('|')[0];
            $row.find('.product-id-hidden').val(pid);
            $row.find('.variant-data-hidden').val(data.variant_data || '');
            
            // Parse variant data for size/color display
            let variantSize = '-';
            let variantColor = '-';
            let variantStock = null;
            if (data.variant_data) {
                try {
                    const vd = JSON.parse(atob(data.variant_data));
                    variantSize = (vd.size && vd.size !== '-') ? vd.size : '-';
                    variantColor = (vd.color && vd.color !== '-') ? vd.color : '-';
                    // Prefer vd.current_stock from parsed variant_data (highly reliable), fallback to data.stock or vd.stock
                    variantStock = vd.current_stock !== undefined ? vd.current_stock : (data.stock !== undefined ? data.stock : (vd.stock !== undefined ? vd.stock : null));
                } catch(ex) {}
            }
            
            // Set size and color display
            $row.find('.size-display').val(variantSize);
            $row.find('.color-display').val(variantColor);
            
            // Store variant stock for later use (after warehouse loads)
            if (variantStock !== null) {
                $row.find('.variant-stock-value').val(variantStock);
                $row.find('.stock').val(variantStock);
            } else {
                $row.find('.variant-stock-value').val('');
            }
            
            loadWarehousesForProduct($row, pid);
            
            // Set properties directly
            $row.find('.item-code-display').val(data.sku || '');
            if (data.model || data.brand) {
                $row.find('.model-input').val(data.model || data.brand);
            }

            if (data.unit_name) {
                $row.find('.unit-display').val(data.unit_name);
            } else if (data.size_mode === 'by_kg') {
                $row.find('.unit-display').val('Kg');
            } else if (data.size_mode === 'by_meter') {
                $row.find('.unit-display').val('Mtr');
            } else {
                $row.find('.unit-display').val('Pcs');
            }

            $row.find('.retail-price').val(data.retail_price || data.trade_price || 0);
            $row.find('.wholesale-price').val(data.wholesale_price || 0);
            $row.find('.weight-per-piece').val(data.weight_per_piece || 0);
            
            let rowMode = $row.find('.price-mode-row-toggle').attr('data-mode') || 'retail';
            let wsPrice = parseFloat(data.wholesale_price) || 0;
            let rate = (rowMode === 'wholesale' && wsPrice > 0) ? wsPrice : (data.retail_price || data.trade_price || 0);

            $row.find('.visible-price').val(rate);
            $row.find('.pack-qty').val(data.pieces_per_box || 1);
            $row.find('.price-per-piece').val(rate);
            
            $row.find('.size-h').val(data.height || '-');
            $row.find('.size-w').val(data.width || '-');
            $row.find('.size-mode-text').val(data.size_mode || '-');
            
            $row.find('.discount-value').val(data.sale_discount_percent || 0);
            
            $row.data('size_mode', data.size_mode);
            $row.data('pieces_per_box', data.pieces_per_box || 1);
            
            setupRowQtyToggle($row, data.size_mode);

            computeRow($row);
        });

    function setupRowQtyToggle($row, sizeMode) {
        const $toggleBtn = $row.find('.qty-unit-toggle');
        if (sizeMode === 'by_cartons') {
            $toggleBtn.removeClass('d-none')
                      .attr('data-unit-mode', 'ctn')
                      .text('Ctn')
                      .removeClass('btn-outline-primary btn-outline-info btn-outline-warning')
                      .addClass('btn-outline-success');
            $row.find('.hidden-sub-unit-mode').val('ctn');
            $row.find('.carton-qty').attr('placeholder', '0');
        } else if (sizeMode === 'by_kg') {
            $toggleBtn.removeClass('d-none')
                      .attr('data-unit-mode', 'kg')
                      .text('Kg')
                      .removeClass('btn-outline-info btn-outline-warning btn-outline-success')
                      .addClass('btn-outline-primary');
            $row.find('.hidden-sub-unit-mode').val('kg');
            $row.find('.carton-qty').attr('placeholder', '0');
        } else if (sizeMode === 'by_gm') {
            $toggleBtn.removeClass('d-none')
                      .attr('data-unit-mode', 'gm')
                      .text('Gm')
                      .removeClass('btn-outline-primary btn-outline-warning btn-outline-success')
                      .addClass('btn-outline-info');
            $row.find('.hidden-sub-unit-mode').val('gm');
            $row.find('.carton-qty').attr('placeholder', '0');
        } else if (sizeMode === 'by_feet') {
            $toggleBtn.removeClass('d-none')
                      .attr('data-unit-mode', 'ft')
                      .text('Ft')
                      .removeClass('btn-outline-info btn-outline-warning btn-outline-success')
                      .addClass('btn-outline-primary');
            $row.find('.hidden-sub-unit-mode').val('ft');
            $row.find('.carton-qty').attr('placeholder', '0');
        } else if (sizeMode === 'by_meter') {
            $toggleBtn.removeClass('d-none')
                      .attr('data-unit-mode', 'm')
                      .text('Mtr')
                      .removeClass('btn-outline-info btn-outline-warning btn-outline-success')
                      .addClass('btn-outline-primary');
            $row.find('.hidden-sub-unit-mode').val('m');
            $row.find('.carton-qty').attr('placeholder', '0');
        } else {
            $toggleBtn.addClass('d-none').attr('data-unit-mode', 'main');
            $row.find('.hidden-sub-unit-mode').val('main');
            $row.find('.carton-qty').attr('placeholder', '0');
        }
    }

    // Toggle Qty Sub-Unit (Ctn ↔ Pcs / Kg ↔ Gm / Ft ↔ In)
    $(document).on('click', '.qty-unit-toggle', function () {
        const $btn = $(this);
        const $row = $btn.closest('tr');
        const sizeMode = $row.data('size_mode') || $row.find('.size-mode-text').val();
        let currentMode = $btn.attr('data-unit-mode');

        if (sizeMode === 'by_cartons') {
            const packQty = parseFloat($row.find('.pack-qty').val()) || 1;
            const $priceInp = $row.find('.visible-price');
            let curPrice = parseFloat($priceInp.val()) || 0;

            if (currentMode === 'ctn') {
                currentMode = 'pcs';
                $btn.text('Pcs').removeClass('btn-outline-success').addClass('btn-outline-info');
                $row.find('.carton-qty').attr('placeholder', '0');
                if (packQty > 1 && curPrice > 0) {
                    let piecePrice = curPrice / packQty;
                    $priceInp.val(piecePrice % 1 === 0 ? piecePrice : piecePrice.toFixed(2));
                    $row.find('.price-per-piece').val($priceInp.val());
                }
            } else {
                currentMode = 'ctn';
                $btn.text('Ctn').removeClass('btn-outline-info').addClass('btn-outline-success');
                $row.find('.carton-qty').attr('placeholder', '0');
                if (packQty > 1 && curPrice > 0) {
                    let cartonPrice = curPrice * packQty;
                    $priceInp.val(cartonPrice % 1 === 0 ? cartonPrice : cartonPrice.toFixed(2));
                    $row.find('.price-per-piece').val($priceInp.val());
                }
            }
        } else if (sizeMode === 'by_kg' || sizeMode === 'by_gm') {
            const $priceInp = $row.find('.visible-price');
            let curPrice = parseFloat($priceInp.val()) || 0;

            if (currentMode === 'kg') {
                currentMode = 'gm';
                $btn.text('Gm').removeClass('btn-outline-primary').addClass('btn-outline-info');
                $row.find('.carton-qty').attr('placeholder', 'Gm');
                if (curPrice > 0) {
                    let gmPrice = curPrice / 1000;
                    $priceInp.val(gmPrice.toFixed(4).replace(/\.?0+$/, ''));
                    $row.find('.price-per-piece').val($priceInp.val());
                }
            } else {
                currentMode = 'kg';
                $btn.text('Kg').removeClass('btn-outline-info').addClass('btn-outline-primary');
                $row.find('.carton-qty').attr('placeholder', 'Kg');
                if (curPrice > 0) {
                    let kgPrice = curPrice * 1000;
                    $priceInp.val(kgPrice % 1 === 0 ? kgPrice : kgPrice.toFixed(2));
                    $row.find('.price-per-piece').val($priceInp.val());
                }
            }
        } else if (sizeMode === 'by_feet' || sizeMode === 'by_meter') {
            if (currentMode === 'ft' || currentMode === 'm') {
                currentMode = 'in';
                $btn.text('In').removeClass('btn-outline-primary').addClass('btn-outline-warning');
                $row.find('.carton-qty').attr('placeholder', 'In');
            } else {
                currentMode = (sizeMode === 'by_feet') ? 'ft' : 'm';
                $btn.text(sizeMode === 'by_feet' ? 'Ft' : 'Mtr').removeClass('btn-outline-warning').addClass('btn-outline-primary');
                $row.find('.carton-qty').attr('placeholder', sizeMode === 'by_feet' ? 'Ft' : 'Mtr');
            }
        }

        $btn.attr('data-unit-mode', currentMode);
        $row.find('.hidden-sub-unit-mode').val(currentMode);
        computeRow($row);
        if (typeof updateGrandTotals === 'function') updateGrandTotals();
        if (typeof refreshPostedState === 'function') refreshPostedState();
    });

        // Warehouse change -> stock (respect variant stock)
        $('#salesTableBody').on('change', '.warehouse', function() {
            const $row = $(this).closest('tr');
            const variantStockVal = $row.find('.variant-stock-value').val();
            
            // If variant stock exists, use that instead of warehouse total
            if (variantStockVal !== '' && variantStockVal !== undefined) {
                $row.find('.stock').val(variantStockVal);
            } else {
                const stockPieces = $(this).find(':selected').data('ppb') || 0;
                $row.find('.stock').val(stockPieces);
            }
        });

        // Inputs -> Calc
        // --- Helper for Box Conversion ---
        window.normalizeQtyInput = function($input, $row) {
            const val = $input.val();
            const sizeMode = $row.data('size_mode');
            const ppb = parseFloat($row.find('.pack-qty').val()) || 1;

            if ((sizeMode === 'by_cartons' || sizeMode === 'by_size') && ppb > 1 && val.includes('.')) {
                const parts = val.split('.');
                const boxes = parseInt(parts[0]) || 0;
                const looseStr = parts[1];

                if (looseStr && looseStr !== '') {
                    const loose = parseInt(looseStr);
                    if (loose >= ppb) {
                        const extraBoxes = Math.floor(loose / ppb);
                        const newLoose = loose % ppb;
                        const newBoxes = boxes + extraBoxes;

                        let newVal = newBoxes.toString();
                        if (newLoose > 0) {
                            newVal += '.' + newLoose;
                        } // re-run
                        $input.val(newVal);
                    }
                }
            }
        };

        // $(document).ready(function() {

        // ... existing bindings ...

        // Inputs -> Calc
        $(document).on('input change', '.carton-qty, .loose-pcs-input, .pack-qty, .visible-price', function() {
            if ($(this).hasClass('visible-price')) {
                const $row = $(this).closest('tr');
                const newPrice = toNum($(this).val());
                $row.find('.price-per-piece').val(newPrice);
                $row.find('.retail-price').val(newPrice);
            }

            computeRow($(this).closest('tr'));
            updateGrandTotals();
            refreshPostedState();
        });

        // Discount Input live validation & clamping
        $(document).on('input change', '.discount-value', function() {
            const $row = $(this).closest('tr');
            const discType = $row.find('.discount-toggle').data('type') || $row.find('.discount-type-hidden').val() || 'percent';
            let val = parseFloat($(this).val()) || 0;
            const gross = toNum($row.find('.gross-amount').val());

            if (val < 0) {
                $(this).val(0);
                val = 0;
            }

            if (discType === 'percent') {
                if (val > 100) {
                    $(this).val(100);
                    showGridAlert('Discount cannot exceed 100%!', 'warning');
                }
            } else {
                if (gross > 0 && val > gross) {
                    $(this).val(gross.toFixed(2));
                    showGridAlert('Discount cannot exceed the total amount (Rs. ' + gross.toFixed(2) + ')!', 'warning');
                }
            }

            computeRow($row);
            updateGrandTotals();
            refreshPostedState();
        });

        $(document).on('input', '.discount-amount', function() {
            computeRow($(this).closest('tr'), true);
            updateGrandTotals();
            refreshPostedState();
        });

        // Order Level Discount Restrictions
        $(document).on('input change', '#walkinDiscountRs', function() {
            let val = toNum($(this).val());
            let tGross = toNum($('#bottomInvoiceTotal').text()) || toNum($('#tGross').text()) || 0;
            
            // Calculate total net before order discount
            let totalLineNet = 0;
            $('#salesTableBody tr').each(function() {
                totalLineNet += toNum($(this).find('.sales-amount').val()) || 0;
            });
            const maxAllowed = totalLineNet > 0 ? totalLineNet : tGross;

            if (val < 0) {
                $(this).val(0);
            } else if (maxAllowed > 0 && val > maxAllowed) {
                $(this).val(maxAllowed.toFixed(2));
                showGridAlert('Discount cannot exceed total bill amount (Rs. ' + maxAllowed.toFixed(2) + ')!', 'warning');
            }
            updateGrandTotals();
        });

        $(document).on('input change', '#discountPercent', function() {
            let val = toNum($(this).val());
            if (val < 0) {
                $(this).val(0);
            } else if (val > 100) {
                $(this).val(100);
                showGridAlert('Additional discount cannot exceed 100%!', 'warning');
            }
            updateGrandTotals();
        });

        // Delete Row
        $(document).on('click', '.del-row', function() {
            if ($('#salesTableBody tr:not(.specs-subrow)').length > 1) {
                const $tr = $(this).closest('tr');
                $tr.next('.specs-subrow').remove();
                $tr.remove();
                updateRowIndexes();
                updateGrandTotals();
                refreshPostedState();
            }
        });

        // Specs & Technical Details Sub-Row Toggle
        $(document).on('click', '.btn-toggle-specs', function(e) {
            e.preventDefault();
            const $tr = $(this).closest('tr');
            const $subrow = $tr.next('.specs-subrow');
            $subrow.toggleClass('d-none');
            const isOpen = !$subrow.hasClass('d-none');
            $(this).find('.arrow-icon').toggleClass('fa-chevron-down', !isOpen).toggleClass('fa-chevron-up', isOpen);
            if (isOpen) {
                $subrow.find('input, textarea').first().focus();
            }
        });

        // Toggle badge when specs fields have content
        // Allow natural newline in specs textareas without triggering add-row or submit
        $(document).on('keydown', '.item-tech-name, .item-tech-specs', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.stopPropagation();
            }
        });

        $(document).on('input', '.item-tech-name, .item-tech-specs, .item-tech-remarks', function() {
            const $subrow = $(this).closest('.specs-subrow');
            const $tr = $subrow.prev('tr');
            const hasVal = ($subrow.find('.item-tech-name').val() || '').trim() !== '' ||
                           ($subrow.find('.item-tech-specs').val() || '').trim() !== '' ||
                           ($subrow.find('.item-tech-remarks').val() || '').trim() !== '';
            $tr.find('.specs-filled-badge').toggleClass('d-none', !hasVal);
        });

        // Per-item GST % Input & Button Handlers
        $(document).on('input change', '.item-tax-percent', function() {
            let val = toNum($(this).val());
            if (val < 0) { $(this).val(0); }
            else if (val > 100) { $(this).val(100); }
            calculateLine($(this).closest('tr'));
        });

        $(document).on('focus', '.item-tax-percent', function() {
            $(this).select();
        });

        // Toggle 18% GST button inside col-tax cell
        $(document).on('click', '.btn-row-gst', function(e) {
            e.preventDefault();
            const $row = $(this).closest('tr');
            const $input = $row.find('.item-tax-percent');
            const cur = toNum($input.val());
            $input.val(cur > 0 ? 0 : 18);
            calculateLine($row);
        });

        // Toggle 18% GST button inside col-product cell (+ GST %)
        $(document).on('click', '.btn-toggle-row-gst', function(e) {
            e.preventDefault();
            const $row = $(this).closest('tr');
            const $input = $row.find('.item-tax-percent');
            const cur = toNum($input.val());
            $input.val(cur > 0 ? 0 : 18);
            calculateLine($row);
            if (cur === 0) {
                $input.focus().select();
            }
        });

        // Header / Toolbar GST button: Toggles 18% GST across ALL rows or footer
        $(document).on('click', '#btnToggleGst', function(e) {
            e.preventDefault();
            const $rows = $('#salesTableBody tr:not(.specs-subrow)');
            let anyZero = false;
            $rows.each(function() {
                if (toNum($(this).find('.item-tax-percent').val()) <= 0) {
                    anyZero = true;
                    return false;
                }
            });

            const newRate = anyZero ? 18 : 0;
            $rows.each(function() {
                $(this).find('.item-tax-percent').val(newRate);
                calculateLine($(this));
            });

            // Also sync footer row if shown
            const $gstRow = $('#gstFooterRow');
            if (newRate > 0) {
                $gstRow.removeClass('d-none');
                $('#gstPercentInput').prop('disabled', false).val(newRate);
                $('#taxAmountInput').prop('disabled', false);
            } else {
                $gstRow.addClass('d-none');
                $('#gstPercentInput').prop('disabled', true).val(0);
                $('#taxAmountInput').prop('disabled', true).val('0.00');
            }
            updateGrandTotals();
        });

        $(document).on('input change', '#gstPercentInput', function() {
            updateGrandTotals();
        });

        $(document).on('click', '#btnRemoveGst', function(e) {
            e.preventDefault();
            $('#salesTableBody tr:not(.specs-subrow)').each(function() {
                $(this).find('.item-tax-percent').val(0);
                calculateLine($(this));
            });
            $('#gstFooterRow').addClass('d-none');
            $('#gstPercentInput').prop('disabled', true).val(0);
            $('#taxAmountInput').prop('disabled', true).val('0.00');
            updateGrandTotals();
        });

        // Add Row Button
        $('#btnAdd').click(addNewRow);

        // Row Pricing Mode Toggle Handler
        $(document).on('click', '.price-mode-row-toggle', function() {
            const $btn = $(this);
            const $row = $btn.closest('tr');
            const currentMode = $btn.attr('data-mode') || 'retail';
            const newMode = currentMode === 'retail' ? 'wholesale' : 'retail';
            
            $btn.attr('data-mode', newMode);
            if (newMode === 'wholesale') {
                $btn.removeClass('btn-outline-success').addClass('btn-outline-info').text('W').attr('title', 'Wholesale Mode');
            } else {
                $btn.removeClass('btn-outline-info').addClass('btn-outline-success').text('R').attr('title', 'Retail Mode');
            }
            
            lastSelectedPriceMode = newMode;
            
            let retailPrice = parseFloat($row.find('.retail-price').val()) || 0;
            let wholesalePrice = parseFloat($row.find('.wholesale-price').val()) || 0;
            
            let rate = (newMode === 'wholesale' && wholesalePrice > 0) ? wholesalePrice : retailPrice;
            $row.find('.visible-price').val(rate);
            $row.find('.price-per-piece').val(rate);
            
            computeRow($row);
            updateGrandTotals();
        });

        // Enter on any editable input or product row -> compute row, add new row & open product select if product is selected
        $('#salesTableBody').on('keydown', 'input, select, .select2-selection', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                // If Select2 dropdown search input is open, let Select2 handle selection
                if ($(e.target).hasClass('select2-search__field')) {
                    return;
                }

                const $current = $(this).closest('tr');
                const pid = $current.find('.product-id-hidden').val() || $current.find('.product').val();

                if (pid) {
                    e.preventDefault();
                    e.stopPropagation();

                    computeRow($current);
                    updateGrandTotals();

                    // Check if next row exists and is already empty
                    const $nextRow = $current.next('tr');
                    if ($nextRow.length > 0 && !$nextRow.find('.product-id-hidden').val() && !$nextRow.find('.product').val()) {
                        setTimeout(() => $nextRow.find('.product').select2('open'), 50);
                    } else {
                        addNewRow();
                        setTimeout(() => $('#salesTableBody tr:last-child .product').select2('open'), 50);
                    }
                } else {
                    // No product selected on this row -> open product dropdown for current row
                    e.preventDefault();
                    $current.find('.product').select2('open');
                }
            }
        });

        // Discount Toggle: % <-> PKR
        $(document).on('click', '.discount-toggle', function() {
            const $btn = $(this);
            const $row = $btn.closest('tr');
            const currentType = $btn.data('type') || 'percent';
            const newType = currentType === 'percent' ? 'pkr' : 'percent';
            $btn.data('type', newType).text(newType === 'percent' ? '%' : 'PKR');
            $btn.attr('title', newType === 'percent' ? 'Percentage Mode (Max: 100%)' : 'PKR Mode (Max: Total Amount)');
            // Sync hidden input so form submission carries correct type
            $btn.closest('.discount-wrapper').find('.discount-type-hidden').val(newType);

            const $valInput = $row.find('.discount-value');
            let curVal = toNum($valInput.val());
            const gross = toNum($row.find('.gross-amount').val()) || 0;

            if (newType === 'percent') {
                $valInput.attr('max', '100').attr('title', 'Max: 100%');
                if (curVal > 100) {
                    $valInput.val(100);
                    showGridAlert('Discount cannot exceed 100%!', 'warning');
                }
            } else {
                $valInput.attr('max', gross > 0 ? gross : '').attr('title', gross > 0 ? 'Max: Rs. ' + gross.toFixed(2) : 'Max: Total Amount');
                if (gross > 0 && curVal > gross) {
                    $valInput.val(gross.toFixed(2));
                    showGridAlert('Discount cannot exceed the total amount (Rs. ' + gross.toFixed(2) + ')!', 'warning');
                }
            }

            computeRow($btn.closest('tr'));
            updateGrandTotals();
        });

        // Buttons: Booking (Save)
        $('#btnSave').off('click').on('click', function() {
            cleanupEmptyRows();
            updateGrandTotals();
            refreshPostedState();

            const v = validateFormAll();
            if (!v.ok) {
                showAlert('warning', v.message);
                if (v.el && v.el.length) {
                    v.el.focus();
                    if (v.el.hasClass('js-customer')) v.el.select2?.('open');
                }
                return;
            }

            if ($('#sale_status').val() === 'posted') {
                $('#action').val('sale');
            } else {
                $('#action').val('booking');
            }
            ensureSaved(true);
        });

        // Buttons: Sale (Post)
        $('#btnPosted, #btnHeaderPosted').off('click').on('click', function() {
            $('#action').val('sale');
            cleanupEmptyRows();
            updateGrandTotals();
            refreshPostedState();

            const v = validateFormAll();
            if (!v.ok) {
                showAlert('warning', v.message);
                if (v.el && v.el.length) {
                    v.el.focus();
                    if (v.el.hasClass('js-customer')) v.el.select2?.('open');
                }
                return;
            }

            // Walk-in 100% Payment Validation Check
            const isWalkin = isWalkinActive();
            const invoiceNet = toNum($('#totalBalance').val());
            const paidNow = toNum($('#receiptsTotal').text());

            if (isWalkin) {
                // For walk-in, they must pay 100% upfront (with a small floating point tolerance)
                if (paidNow < (invoiceNet - 0.05)) {
                    Swal.fire({
                        icon: 'error',
                        title: '100% Payment Required',
                        text: 'Walk-in customers do not have a ledger. You must receive full payment to post this sale.',
                        confirmButtonColor: '#d33'
                    });
                    return;
                }
            }

            // Credit Limit Check
            // Credit Limit Check
            const rangeBal = toNum($('#rangeBalance').val());
            if (rangeBal > 0) {
                const prevBal = toNum($('#previousBalance').val());

                // Invoice Net Amount (Subtotal - Extra Discount)
                const invoiceNet = toNum($('#totalBalance').val());
                // Amount Paid Now
                const paidNow = toNum($('#receiptsTotal').text());

                // Projected Balance: Previous + New Debt - Payment
                const projectedBalance = prevBal + invoiceNet - paidNow;

                // Validate
                if (projectedBalance > rangeBal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Credit Limit Exceeded',
                        html: `Projected Balance (<strong>${projectedBalance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>) exceeds Credit Limit (<strong>${rangeBal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>)`,
                        confirmButtonColor: '#d33'
                    });
                    return;
                }
            }

            if (!canPost()) {
                showAlert('warning', 'No valid item lines to post.');
                return;
            }

            ensureSaved().then(postNow);
        });

        // Receipts Logic
        $(document).on('input change', '.rv-amount', function() {
            updateGrandTotals();
        });

        $('#btnAddRV').on('click', function() {
            const row = `
              <div class="d-flex gap-1 align-items-start mb-2 rv-row">
                <div class="flex-grow-1">
                  <select class="form-select form-select-sm rv-account bg-light fw-bold" name="receipt_account_id[]" style="font-size:0.75rem;">
                    <option value="" selected disabled>Select Account</option>
                  </select>
                  <div class="account-balance-badge-wrap mt-0.5" style="display: none;">
                    <span class="badge bg-light text-secondary border px-1.5 py-0.5 font-monospace fw-bold account-balance-badge" style="font-size: 0.65rem;">
                      Bal: <span class="bal-val">0.00</span>
                    </span>
                  </div>
                </div>
                <input type="number" step="0.01" class="form-control form-control-sm text-end rv-amount fw-bold" name="receipt_amount[]" placeholder="0.00" style="width: 110px; font-size:0.75rem;">
                <button type="button" class="btn btn-outline-danger btn-sm btnRemRV px-2 py-0" style="height:26px; line-height:1;">&times;</button>
              </div>`;
            $('#rvWrapper').append(row);
            loadAccountsInto($('#rvWrapper .rv-account:last'));
            updateGrandTotals();
        });

        $(document).on('click', '.btnRemRV', function() {
            $(this).closest('.rv-row').remove();
            updateGrandTotals();
        });

        // --- Customers & Accounts ---
        // Expose accountData globally on window so newly added accounts via AJAX persist across all dropdowns & new split rows
        if (!window.accountData || !Array.isArray(window.accountData) || window.accountData.length === 0) {
            window.accountData =
                @if (isset($accounts))
                    @json($accounts)
                @else
                    []
                @endif ;
        }
        let accountData = window.accountData;

        function updateAccountBalanceBadge($select) {
            const accId = $select.val();
            const $wrap = $select.closest('.rv-row').find('.account-balance-badge-wrap');
            const $badge = $select.closest('.rv-row').find('.account-balance-badge');
            const $balVal = $select.closest('.rv-row').find('.bal-val');

            if (!accId) {
                $wrap.hide();
                return;
            }

            const currentAccounts = window.accountData || accountData || [];
            const selectedAcc = (Array.isArray(currentAccounts))
                ? currentAccounts.find(a => a.id == accId)
                : null;

            if (selectedAcc && typeof selectedAcc.current_balance !== 'undefined') {
                const bal = parseFloat(selectedAcc.current_balance) || 0;
                $balVal.text(bal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

                $badge.removeClass('bg-success-subtle text-success border-success bg-danger-subtle text-danger border-danger bg-light text-secondary');
                if (bal > 0) {
                    $badge.addClass('bg-success-subtle text-success border-success');
                } else if (bal < 0) {
                    $badge.addClass('bg-danger-subtle text-danger border-danger');
                } else {
                    $badge.addClass('bg-light text-secondary border');
                }
                $wrap.show();
            } else {
                // Fallback to data-balance on option element if available
                const optBal = $select.find('option:selected').data('balance');
                if (typeof optBal !== 'undefined' && optBal !== null && optBal !== '') {
                    const bal = parseFloat(optBal) || 0;
                    $balVal.text(bal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    $badge.removeClass('bg-success-subtle text-success border-success bg-danger-subtle text-danger border-danger bg-light text-secondary');
                    if (bal > 0) {
                        $badge.addClass('bg-success-subtle text-success border-success');
                    } else if (bal < 0) {
                        $badge.addClass('bg-danger-subtle text-danger border-danger');
                    } else {
                        $badge.addClass('bg-light text-secondary border');
                    }
                    $wrap.show();
                } else {
                    $wrap.hide();
                }
            }
        }
        window.updateAccountBalanceBadge = updateAccountBalanceBadge;

        $(document).on('change', '.rv-account', function() {
            updateAccountBalanceBadge($(this));
        });

        function loadAccountsInto($select, customerId) {
            const currentVal = $select.val();
            let options = '<option value="" disabled ' + (!currentVal ? 'selected' : '') + '>Select Account</option>';
            const currentAccounts = window.accountData || accountData || [];
            currentAccounts.forEach(acc => {
                const bal = parseFloat(acc.current_balance) || 0;
                options += `<option value="${acc.id}" data-balance="${bal}">${acc.title}</option>`;
            });
            $select.html(options);
            if (currentVal) {
                $select.val(currentVal);
            }
            updateAccountBalanceBadge($select);
        }
        window.loadAccountsInto = loadAccountsInto;

        // Initialize badges on page load
        $('.rv-account').each(function() {
            updateAccountBalanceBadge($(this));
        });

        window.recomputeReceipts = function() {
            updateGrandTotals();
            $('.rv-account').each(function() {
                updateAccountBalanceBadge($(this));
            });
        }

        // --- Sidebar Direct Add Product ---
        $(document).on('click', '.add-product-direct-btn', function() {
            const prodId = $(this).data('id');
            if (!prodId) return;

            let $targetRow = $('#salesTableBody tr:last');
            const lastProdVal = $targetRow.find('.product').val();

            if (!$targetRow.length || lastProdVal) {
                addNewRow();
                $targetRow = $('#salesTableBody tr:last');
            }

            const $select = $targetRow.find('.product');
            const prodName = $(this).closest('.pos-product-card').find('.pos-product-name').text();
            if ($select.find(`option[value="${prodId}"]`).length === 0) {
                $select.append(new Option(prodName, prodId, true, true));
            } else {
                $select.val(prodId).trigger('change.select2');
            }
            $select.trigger('change');
        });

        // --- Sidebar Live Search ---
        $('#sidebarProductSearch').on('input', function() {
            const q = $(this).val().trim();
            if (q.length < 1) return;
            $.get('{{ route('search-product-name') }}', { q: q }).done(function(res) {
                let html = '';
                if (res && res.length > 0) {
                    res.forEach(p => {
                        const stockText = p.wh_stock ? `${p.wh_stock} Pcs` : '0 Pcs';
                        const priceText = p.retail_price ? parseFloat(p.retail_price).toFixed(2) : '0.00';
                        html += `
                            <div class="pos-product-card">
                                <div class="pos-product-img">
                                    <i class="fas fa-box text-secondary fs-5"></i>
                                </div>
                                <div class="pos-product-info">
                                    <div class="pos-product-name" title="${p.item_name}">${p.item_name}</div>
                                    <div class="pos-product-sub">
                                        <span class="badge-stock-green">${stockText}</span> SKU: ${p.item_code || '-'}
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="pos-product-price">${priceText}<br><small class="text-muted fs-7">PCS</small></div>
                                    <button type="button" class="pos-product-add-btn add-product-direct-btn" data-id="${p.id}" title="Add to Grid"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>`;
                    });
                } else {
                    html = '<div class="text-center text-muted py-3" style="font-size:0.75rem;">No products found</div>';
                }
                $('#sidebarProductContainer').html(html);
            });
        });

        // --- Book Order / Save Booking (F9) Handler ---
        $('#btnSaveAndComplete, #btnSaveAndComplete2, #btnHeaderSaveSale').on('click', function() {
            $('#btnSave').trigger('click');
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'F9') {
                e.preventDefault();
                $('#btnSaveAndComplete').trigger('click');
            }
        });

        // --- Open Quick Products Offcanvas Handler ---
        $(document).on('click', '#btnOpenQuickProducts, [data-bs-target="#quickProductsOffcanvas"], [data-target="#quickProductsOffcanvas"]', function(e) {
            e.preventDefault();
            const el = document.getElementById('quickProductsOffcanvas');
            if (el) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                    const offcanvasInstance = bootstrap.Offcanvas.getInstance(el) || new bootstrap.Offcanvas(el);
                    offcanvasInstance.show();
                } else {
                    $('#quickProductsOffcanvas').addClass('show').css('visibility', 'visible');
                }
            }
        });

        // --- Open Quick Add Product Modal Handler ---
        $(document).on('click', '#btnOpenCreateProduct, [data-bs-target="#quickAddProductModal"], [data-target="#quickAddProductModal"]', function(e) {
            e.preventDefault();
            const el = document.getElementById('quickAddProductModal');
            if (el) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const modalInstance = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
                    modalInstance.show();
                } else {
                    $('#quickAddProductModal').modal('show');
                }
            }
        });

        // Initialize Posted Button State
        refreshPostedState();
    }); // Close $(document).ready
</script>
