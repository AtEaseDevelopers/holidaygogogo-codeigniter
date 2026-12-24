<div class="modal fade" id="booking-excel-modal" tabindex="-1" role="dialog" aria-labelledby="booking-excel-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="booking-excel-upload" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title" id="booking-excel-title">Import Booking from Excel</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Complete the <a href="<?php echo base_url('Booking/Download_Excel_Template'); ?>">booking template</a>, then upload it here to fill this booking.</p>
                <div class="form-group mb-0">
                    <label for="booking-excel-file">Excel workbook (.xlsx, maximum 5 MB)</label>
                    <input type="file" id="booking-excel-file" name="booking_excel" class="form-control" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                </div>
                <div id="booking-excel-error" class="alert alert-danger mt-4 mb-0" role="alert" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-primary" data-dismiss="modal">Cancel</button>
                <button type="submit" id="booking-excel-import" class="btn btn-primary">Import and Fill Form</button>
            </div>
        </form>
    </div>
</div>
<script>
window.bookingExcelConfig = {
    importUrl: <?php echo json_encode(base_url('Booking/Import_Excel')); ?>,
    footerUrl: <?php echo json_encode(base_url('Footer/Read')); ?>
};
</script>
<script src="<?php echo base_url('assets/js/booking-excel-import.js'); ?>"></script>
