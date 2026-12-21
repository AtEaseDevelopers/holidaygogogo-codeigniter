<?php if ($guest_lists[0]->LockStatus === 'N') : ?>
<div class="card card-custom gutter-b" id="guest-import-panel">
    <div class="card-header"><h3 class="card-title">Import guest list</h3></div>
    <div class="card-body">
        <p>Download the Excel template and replace or delete the yellow sample rows. Upload one XLSX workbook, up to 20 MB and 500 guests.</p>
        <a class="btn btn-light-primary mb-3" href="<?php echo htmlspecialchars(base_url('Guest_List/import_template?gl=') . rawurlencode($this->input->get('gl')), ENT_QUOTES); ?>">Download Excel template</a>
        <div id="guest-import-files">
            <div class="form-group mb-3 guest-import-file-row">
                <label for="guest-import-file-1">Excel workbook</label>
                <div class="d-flex align-items-center">
                    <input type="file" class="form-control guest-import-file" id="guest-import-file-1" accept=".xlsx">
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-primary" id="guest-import-read">Import Excel</button>
        <p id="guest-import-status" class="mt-3" role="status" aria-live="polite"></p>
        <div id="guest-import-errors" class="text-danger"></div>
        <p class="my-3">Importing replaces the entire list. Include every guest for this booking in the Excel, with their latest information. Omitted guests and blank fields will be cleared. Passport photos must be uploaded manually in the guest list after importing.</p>
    </div>
</div>
<?php endif; ?>
