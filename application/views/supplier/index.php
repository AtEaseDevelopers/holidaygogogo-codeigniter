<div class="d-flex flex-column-fluid">
    <div class="container-fluid">
        <div class="card card-custom mb-5">
            <div class="card-header flex-wrap py-3" style="background-color:#D7E2F2;">
                <div class="card-title">
                    <h3 class="card-label" style="color:#6082B6;">
                        <strong>Supplier Records</strong>
                    </h3>
                </div>
                <div class="card-toolbar">
                    <a href="<?php echo base_url('Supplier/Create'); ?>" class="btn btn-primary font-weight-bold mr-2 mb-2">
                        <i class="la la-user-alt"></i>Create Supplier
                    </a>
                    <?php $current_url = base_url($_SERVER['REQUEST_URI']); ?>
                    <a href="<?php if(strpos($current_url, '?') == true) { echo base_url('Supplier/Download?') . (explode('?', $current_url))[1]; } else { echo base_url('Supplier/Download'); } ?>" class="btn btn-light-warning font-weight-bold mr-1 mb-2" style="width:180px;">
                        <i class="las la-arrow-circle-down"></i>Supplier Records
                    </a>
                    <!-- <a href="<?php echo base_url('Supplier/MapSupplierCodes'); ?>" class="btn btn-light-info font-weight-bold mb-2" style="width:200px;">
                        <i class="la la-file-upload"></i>import supplier code
                    </a> -->
                </div>
            </div>
            <div class="card-body">
                <div class="accordion accordion-solid accordion-toggle-plus">
                    <div class="card">
                        <div class="card-header">
                            <div id="supplier_header" data-toggle="collapse" data-target="#supplier_info" class="card-title collapsed" style="font-size:13px;">Filter By Supplier Information</div>
                        </div>
                        <div id="supplier_info" class="collapse">
                            <div class="card-body">
                                <form action="<?php echo base_url('Supplier') ?>" method="get" class="form">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Name</label>
                                                <div class="input-icon">
                                                    <input type="text" name="name" value="<?php if(!empty($this->input->get('name'))) { echo strtoupper($this->input->get('name')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-user-alt"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Phone</label>
                                                <div class="input-icon">
                                                    <input type="text" name="phone" value="<?php if(!empty($this->input->get('phone'))) { echo $this->input->get('phone'); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-phone"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Primary Email</label>
                                                <div class="input-icon">
                                                    <input type="email" name="primary_email" value="<?php if(!empty($this->input->get('primary_email'))) { echo strtoupper($this->input->get('primary_email')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-envelope"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Secondary Email</label>
                                                <div class="input-icon">
                                                    <input type="email" name="secondary_email" value="<?php if(!empty($this->input->get('secondary_email'))) { echo strtoupper($this->input->get('secondary_email')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-envelope"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Address</label>
                                                <div class="input-icon">
                                                    <input type="text" name="address" value="<?php if(!empty($this->input->get('address'))) { echo strtoupper($this->input->get('address')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-map-marker"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Currency Code</label>
                                                <div class="input-icon">
                                                    <input type="text" name="currency_code" value="<?php if(!empty($this->input->get('currency_code'))) { echo strtoupper($this->input->get('currency_code')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-clipboard-list"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Bank</label>
                                                <div class="input-icon">
                                                    <input type="text" name="bank" value="<?php if(!empty($this->input->get('bank'))) { echo strtoupper($this->input->get('bank')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-landmark"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Bank Account</label>
                                                <div class="input-icon">
                                                    <input type="text" name="bank_account" value="<?php if(!empty($this->input->get('bank_account'))) { echo $this->input->get('bank_account'); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-clipboard-list"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Bank Holder</label>
                                                <div class="input-icon">
                                                    <input type="text" name="bank_holder" value="<?php if(!empty($this->input->get('bank_holder'))) { echo strtoupper($this->input->get('bank_holder')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-user"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Swift Code</label>
                                                <div class="input-icon">
                                                    <input type="text" name="swift_code" value="<?php if(!empty($this->input->get('swift_code'))) { echo strtoupper($this->input->get('swift_code')); } ?>" autocomplete="off" class="form-control">
                                                    <span>
                                                        <i class="la la-clipboard-list"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="submit" value="Filter" class="btn btn-light-success font-weight-bold" style="width:80px;">
                                    <input type="button" id="reset" value="Reset" class="btn btn-light-primary font-weight-bold" style="width:80px;">
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <div class="dataTables_wrapper dt-bootstrap4 no-footer" <?php if(empty($suppliers)) { echo 'style="overflow-x:auto;"'; } ?>>
                    <table id="kt_datatable" class="table table-bordered table-head-custom table-checkable dataTable no-footer dtr-inline">
                        <thead>
                            <tr>
                                <th style="text-align:center;">No.</th>
                                <th style="text-align:center;">Name</th>
                                <th style="text-align:center;">Phone</th>
                                <th style="text-align:center;">Supplier Code (Autocount Creditor Code)</th>
                                <?php if(in_array((int)$this->session->userdata('level'), [10, 30])) { ?>
                                <th style="text-align:center;">Autocount Status</th>
                                <?php } ?>
                                <th class="action" style="text-align:center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($suppliers)) { ?>
                                <td colspan="4" style="text-align:center; padding-top:10px; padding-bottom:10px;">Supplier Records Not Found</td>
                            <?php } else { ?>
                                <?php $count = 1; ?>
                                <?php foreach($suppliers as $supplier) { ?>
                                    <tr>
                                        <td style="text-align:center; padding-top:15px; padding-bottom:15px;"><?php echo $count; ?></td>
                                        <td style="text-align:center;"><?php echo $supplier->Name; ?></td>
                                        <td style="text-align:center;"><?php echo $supplier->Phone; ?></td>
                                        <td style="text-align:center;"><?php echo $supplier->SupplierCode; ?></td>
                                        <?php if(in_array((int)$this->session->userdata('level'), [10, 30])) { ?>
                                        <td style="text-align:center;">
                                            <?php
                                                // default
                                                $statusColor = '#000000';
                                                $statusText  = 'UNKNOWN';

                                                // only handle P, S, F
                                                switch ($supplier->AutocountSyncStatus) {
                                                    case 'P': $statusColor = '#808080'; $statusText = 'Pending'; break;
                                                    case 'S': $statusColor = '#50C878'; $statusText = 'Synced'; break;
                                                    case 'F': $statusColor = '#FF4500'; $statusText = 'Failed'; break;
                                                }

                                                // tooltip
                                                $tooltipAttr = '';
                                                if (!empty($supplier->AutocountSyncMessage)) {
                                                    $decoded = json_decode($supplier->AutocountSyncMessage, true);

                                                    if (json_last_error() === JSON_ERROR_NONE) {
                                                        if (isset($decoded['error']) && $decoded['error'] === null) {
                                                            $tooltipText = "SUCCESS";
                                                        } elseif (isset($decoded['error']) && $decoded['error'] !== null) {
                                                            $tooltipText = "ERROR: " . (is_string($decoded['error']) ? $decoded['error'] : json_encode($decoded['error']));
                                                        } else {
                                                            $tooltipText = $supplier->AutocountSyncMessage; // raw JSON
                                                        }
                                                    } else {
                                                        $tooltipText = $supplier->AutocountSyncMessage;
                                                    }

                                                    $tooltipAttr = ' data-toggle="tooltip" data-placement="top" title="' . htmlspecialchars($tooltipText) . '"';
                                                }
                                            ?>
                                            <span class="font-weight-bold" style="color:<?= $statusColor ?>;" <?= $tooltipAttr ?>>
                                                <?= $statusText ?>
                                            </span>
                                        </td>
                                        <?php } ?>
                                        <td style="text-align:center;">
                                            <div class="btn-group">
                                                <button type="button" data-toggle="dropdown" class="btn btn-light-primary btn-sm dropdown-toggle" style="padding-left:3px;"></button>
                                                <div class="dropdown-menu">
                                                    <?php if(!empty($can_manage_autocount)) { ?>
                                                        <?php if(in_array($supplier->AutocountSyncStatus, ['P', 'F'])) { ?>
                                                        <button onclick="Sync_Supplier(
                                                            '<?php echo str_replace('\'', '', $supplier->Name); ?>',
                                                            <?php echo $supplier->SupplierID; ?>
                                                        )" class="dropdown-item" style="color:#1BC5BD; font-size:11px;">Sync To Autocount</button>
                                                        <?php } ?>
                                                        <button onclick="Edit_Supplier_Code(
                                                            '<?php echo str_replace('\'', '', $supplier->Name); ?>',
                                                            <?php echo $supplier->SupplierID; ?>,
                                                            '<?php echo htmlspecialchars((string)$supplier->SupplierCode, ENT_QUOTES); ?>'
                                                        )" class="dropdown-item" style="font-size:11px;">Edit Autocount Code</button>
                                                    <?php } ?>
                                                    <a href="<?php echo base_url('Supplier/Update?supplier_id=') . $supplier->SupplierID; ?>" class="dropdown-item" style="font-size:11px;">Update Supplier</a>
                                                    <?php if(!empty($can_manage_autocount)) { ?>
                                                    <button onclick="Delete_Supplier(
                                                        '<?php echo str_replace('\'', '', $supplier->Name); ?>',
                                                        <?php echo $supplier->SupplierID; ?>
                                                    )" class="dropdown-item" style="color:#E37383; font-size:11px;">Delete Supplier</button>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php $count++; ?>
                                <?php } ?>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    <?php if(!empty($this->input->get('name')) || !empty($this->input->get('phone')) || !empty($this->input->get('primary_email')) || !empty($this->input->get('secondary_email')) || !empty($this->input->get('address')) || !empty($this->input->get('currency_code')) || !empty($this->input->get('bank')) || !empty($this->input->get('bank_account')) || !empty($this->input->get('bank_holder')) || !empty($this->input->get('swift_code'))) { ?>
        $('#supplier_header').click();
    <?php } ?>
    
    $('#reset').click(function() {
        Reset('<?php echo base_url('Supplier'); ?>');
    });

    <?php $listing_redirect = (strpos($current_url, '?') == true) ? base_url('Supplier?') . (explode('?', $current_url))[1] : base_url('Supplier'); ?>
    var supplier_sweetalert = '<?php echo base_url('assets/image/sweetalert.jpg'); ?>';
    var supplier_listing_url = '<?php echo $listing_redirect; ?>';

    function Sync_Supplier(name, supplier_id) {
        const swalWithBootstrapButtons = Swal.mixin({
            customClass: { confirmButton: 'btn btn-light-success m-2', cancelButton: 'btn btn-danger m-2' },
            buttonsStyling: true
        });
        swalWithBootstrapButtons.fire({
            width: 550,
            background: 'url(' + supplier_sweetalert + ')',
            icon: 'warning',
            title: 'Sync To Autocount : ' + name + ' ?',
            text: 'This will push this supplier to AutoCount now.',
            confirmButtonText: 'Confirm',
            cancelButtonText: 'Cancel',
            showCancelButton: true
        }).then((action) => {
            if(action.isConfirmed) {
                Swal.fire({
                    width: 550,
                    background: 'url(' + supplier_sweetalert + ')',
                    title: 'Syncing To Autocount...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => { Swal.showLoading(); }
                });
                $.ajax({
                    url: '<?php echo base_url('Supplier/Sync') ?>',
                    type: 'post',
                    data: { supplier_id: supplier_id },
                    dataType: 'json',
                    success: function(res) {
                        if(res && res.success) {
                            Display_Message(supplier_sweetalert, 'Supplier Record : ' + name + ' Successfully Synced To Autocount', supplier_listing_url);
                        } else {
                            Display_Message(supplier_sweetalert, 'Sync Failed : ' + ((res && res.message) ? res.message : 'Unknown error'), supplier_listing_url);
                        }
                    },
                    error: function() {
                        Display_Message(supplier_sweetalert, 'Sync Request Could Not Be Completed', null);
                    }
                });
            }
        });
    }

    function Delete_Supplier(name, supplier_id) {
        var delete_url = '<?php echo base_url('Supplier/Delete?supplier_id='); ?>' + supplier_id;
        $.ajax({
            url: '<?php echo base_url('Supplier/Relationships') ?>',
            type: 'get',
            data: { supplier_id: supplier_id },
            dataType: 'json',
            success: function(res) {
                var warning = '';
                if(res && res.linked) {
                    var lines = [];
                    $.each(res.counts, function(label, count) {
                        lines.push(count + ' ' + label + (count > 1 ? 's' : '') + '');
                    });
                    warning =
                        '<div style="color:#E37383; font-weight:bold; margin-bottom:8px;">This supplier is still linked to:</div>' +
                        '<div style="text-align:left; display:inline-block;">&bull; ' + lines.join('<br>&bull; ') + '</div>' +
                        '<div style="margin-top:10px;">Deleting will not remove those records; they will keep referencing this supplier.</div>';
                }
                const swalWithBootstrapButtons = Swal.mixin({
                    customClass: { confirmButton: 'btn btn-light-success m-2', cancelButton: 'btn btn-danger m-2' },
                    buttonsStyling: true
                });
                swalWithBootstrapButtons.fire({
                    width: 550,
                    background: 'url(' + supplier_sweetalert + ')',
                    icon: res && res.linked ? 'warning' : 'question',
                    title: 'Delete Supplier Record : ' + name + ' ?',
                    html: warning,
                    confirmButtonText: res && res.linked ? 'Delete Anyway' : 'Confirm',
                    cancelButtonText: 'Cancel',
                    showCancelButton: true
                }).then((action) => {
                    if(action.isConfirmed) {
                        $.ajax({
                            url: delete_url,
                            type: 'get',
                            success: function() {
                                Display_Message(supplier_sweetalert, 'Supplier Record : ' + name + ' Successfully Deleted', supplier_listing_url);
                            },
                            error: function() {
                                Display_Message(supplier_sweetalert, 'Supplier Record : ' + name + ' Could Not Be Deleted', null);
                            }
                        });
                    }
                });
            },
            error: function() {
                Display_Message(supplier_sweetalert, 'Could Not Check Supplier Links', null);
            }
        });
    }

    function Edit_Supplier_Code(name, supplier_id, current_code) {
        Swal.fire({
            width: 550,
            background: 'url(' + supplier_sweetalert + ')',
            title: 'Edit Autocount Code',
            html: 'Supplier Record : <strong>' + name + '</strong>',
            input: 'text',
            inputValue: current_code,
            inputPlaceholder: 'e.g. 400-A001',
            showCancelButton: true,
            confirmButtonText: 'Save',
            cancelButtonText: 'Cancel',
            customClass: { confirmButton: 'btn btn-light-success m-2', cancelButton: 'btn btn-danger m-2' },
            buttonsStyling: true
        }).then((action) => {
            if(action.isConfirmed) {
                var code = (action.value || '').toUpperCase();
                $.ajax({
                    url: '<?php echo base_url('Supplier/UpdateCode') ?>',
                    type: 'post',
                    data: { supplier_id: supplier_id, supplier_code: code },
                    dataType: 'json',
                    success: function(res) {
                        if(res && res.success) {
                            Display_Message(supplier_sweetalert, 'Supplier Record : ' + name + ' Autocount Code Successfully Updated', supplier_listing_url);
                        } else {
                            Display_Message(supplier_sweetalert, (res && res.message) ? res.message : 'Autocount Code Could Not Be Updated', null);
                        }
                    },
                    error: function() {
                        Display_Message(supplier_sweetalert, 'Autocount Code Could Not Be Updated', null);
                    }
                });
            }
        });
    }
</script>