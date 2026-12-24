/* global bookingExcelConfig, booking_product_ids, booking_product_id, roomsList, tempRoomCounter,
          Delete_Booking_Product, Update_Booking_Product, Calculate_Subtotal, renderRoomsTable,
          toggleDepositContainer, updatePhoneFromSelectMain, updatePhoneFromSelectSecond */
(function ($) {
    'use strict';
    $(function () {
        var $modal = $('#booking-excel-modal');
        var $upload = $('#booking-excel-upload');
        var $error = $('#booking-excel-error');
        var busy = false;
        function error(message) { $error.text(message).prop('hidden', false); }
        function setEditor(id, html) {
            var editor = window.tinymce && window.tinymce.get(id);
            if (editor) { editor.setContent(html || ''); editor.save(); }
            else { document.getElementById(id).value = html || ''; }
        }
        function assertOption(id, value) {
            var select = document.getElementById(id);
            if (!select || !Array.from(select.options).some(function (option) { return option.value === String(value); })) {
                throw new Error('A dropdown option has changed. Refresh this page and download a fresh template.');
            }
        }
        async function fill(data) {
            var fields = data.booking;
            // Validate against the open form as well as the server's current records before changing anything.
            Object.keys(fields).forEach(function (id) {
                var element = document.getElementById(id);
                if (element && element.tagName === 'SELECT') { assertOption(id, fields[id]); }
            });
            data.tags.forEach(function (id) { assertOption('Tag', id); });
            data.customer_types.forEach(function (id) { assertOption('customer_type', id); });
            data.products.forEach(function (item) {
                if (!window.products.some(function (product) { return String(product.ProductID) === item.ProductID; })) {
                    throw new Error('An imported product is unavailable on this page. Refresh the page and download a fresh template.');
                }
            });
            // Fetch footer defaults first so a failed request leaves the current form intact.
            var footerValues = {};
            await Promise.all(['booking_confirmation_footer', 'travel_voucher_footer'].map(async function (id) {
                if (fields[id]) { footerValues[id] = await $.getJSON(bookingExcelConfig.footerUrl, {footer_id: fields[id]}); }
            }));
            var draft = Object.prototype.hasOwnProperty.call(fields, 'is_draft_intake_toggle')
                ? fields.is_draft_intake_toggle === '1' : $('#is_draft_intake_toggle').is(':checked');
            Object.keys(fields).forEach(function (id) {
                if (id === 'StartDate' || id === 'EndDate' || id === 'is_draft_intake_toggle' || id.indexOf('kt-tinymce-') === 0) { return; }
                var element = document.getElementById(id);
                if (!element) { return; }
                if (element.type === 'checkbox') { element.checked = fields[id] === '1'; }
                else { element.value = fields[id]; }
            });
            ['Customer', 'Customer2'].forEach(function (id) {
                // New text must not retain the identity of an earlier autocomplete selection.
                if (fields[id] !== undefined || fields[id === 'Customer' ? 'Mobile' : 'Mobile2'] !== undefined || fields[id === 'Customer' ? 'CountryCodeID' : 'CountryCodeID2'] !== undefined) {
                    $('#' + (id === 'Customer' ? 'CustomerID' : 'CustomerID2')).val('');
                    $('#' + id).removeData('selectedCode').removeAttr('data-selected-code');
                    $('#' + (id === 'Customer' ? 'customerInfo' : 'customerInfo2')).removeClass('text-success').addClass('text-muted').text('« New Customer »');
                }
            });
            if (fields.Customer !== undefined || fields.Mobile !== undefined || fields.CountryCodeID !== undefined) { $('#force_new_customer').val(''); }
            $('#customerResults, #customerResults2').hide();
            if (fields.StartDate) {
                $('#TravelDate').val(fields.StartDate + ' - ' + fields.EndDate);
                var picker = $('#kt_daterangepicker_4').data('daterangepicker');
                if (picker) { picker.setStartDate(fields.StartDate); picker.setEndDate(fields.EndDate); }
            }
            ['kt_datepicker_4_3', 'kt_datepicker_4_4'].forEach(function (id) {
                if (fields[id] && $('#' + id).data('datepicker')) { $('#' + id).datepicker('update', fields[id]); }
            });
            if (footerValues.booking_confirmation_footer) {
                $('#booking_confirmation_content').show();
                setEditor('kt-tinymce-4', footerValues.booking_confirmation_footer.BookingConfirmationContent);
            }
            if (footerValues.travel_voucher_footer) {
                var footer = footerValues.travel_voucher_footer;
                $('#travel_voucher_content, #travel_voucher_key_contacts, #travel_voucher_special_remarks').show();
                setEditor('kt-tinymce-5', footer.TravelVoucherContent);
                setEditor('kt-tinymce-6', footer.KeyContacts);
                setEditor('kt-tinymce-7', footer.SpecialRemarks);
            }
            Object.keys(fields).forEach(function (id) {
                if (id.indexOf('kt-tinymce-') === 0) {
                    // Spreadsheet text must never be interpreted as executable HTML.
                    setEditor(id, $('<div>').text(fields[id]).html().replace(/\r?\n/g, '<br>'));
                    $('#' + id).closest('.alert').show();
                }
            });
            if (data.tags.length) { $('#Tag').val(data.tags); }
            if (data.customer_types.length) { $('#customer_type').val(data.customer_types); }
            if (data.products.length) {
                booking_product_ids.slice().forEach(function (id) { Delete_Booking_Product(id); });
                data.products.forEach(function (item) {
                    var id = booking_product_id;
                    $('#create_booking_product').trigger('click');
                    $('#ProductID-' + id).val(item.ProductID);
                    Update_Booking_Product('/Product/', id);
                    ['Description', 'Quantity', 'Price', 'PaymentOutSupplierDeposit', 'PaymentOutSupplierFull'].forEach(function (field) {
                        $('#'+ field + '-' + id).val(item[field] || '');
                    });
                    $('#DisableChecklistPaymentOut-' + id).prop('checked', item.DisableChecklistPaymentOut === '1').trigger('change');
                    ['PaymentOutSupplierDeposit', 'PaymentOutSupplierFull'].forEach(function (field) {
                        $('#' + field + '-' + id).datepicker('update', item[field] || '');
                    });
                    Update_Booking_Product('/Price/', id);
                });
            }
            if (data.rooms.length) {
                roomsList = data.rooms.map(function (room) {
                    return {id: 'temp_' + (++tempRoomCounter), room_name: room.room_name.toUpperCase(),
                        adult_count: Number(room.adult_count), child_count: Number(room.child_count), infant_count: Number(room.infant_count)};
                });
                renderRoomsTable();
            }
            $('#form select.selectpicker').selectpicker('refresh');
            updatePhoneFromSelectMain();
            updatePhoneFromSelectSecond();
            $('#DepositMode').trigger('change');
            Calculate_Subtotal();
            toggleDepositContainer();
            if (draft || $('#is_draft_intake_toggle').is(':checked') !== draft) {
                $('#is_draft_intake_toggle').prop('checked', draft).trigger('change');
            }
            // The draft unlock handler enables inputs broadly. Derived values remain read-only.
            $('#Subtotal, #NetTotal, #DepositTotal, #DepositPaid, #benchmark input[id^=ProductCode-], #benchmark input[id^=Total-]').prop('disabled', true);
            if (fields.booking_number) { $('#booking_number').trigger('change'); }
        }
        $modal.on('hide.bs.modal', function (event) { if (busy) { event.preventDefault(); } });
        $modal.on('show.bs.modal', function () { $error.prop('hidden', true).text(''); });
        $upload.on('submit', async function (event) {
            event.preventDefault();
            if (busy) { return; }
            $error.prop('hidden', true);
            var file = document.getElementById('booking-excel-file').files[0];
            if (!file || !/\.xlsx$/i.test(file.name) || file.size > 5 * 1024 * 1024) {
                error('Choose an .xlsx file no larger than 5 MB.'); return;
            }
            busy = true;
            $upload.find('button').prop('disabled', true);
            $('#booking-excel-import').text('Importing…');
            try {
                var response = await $.ajax({url: bookingExcelConfig.importUrl, type: 'POST', data: new FormData($upload[0]),
                    processData: false, contentType: false, dataType: 'json'});
                if (!response.success) { throw new Error(response.error || 'Unable to import this workbook.'); }
                await fill(response.data);
                busy = false;
                $modal.modal('hide');
                $upload[0].reset();
                $('#booking-excel-success').remove();
                $('<div id="booking-excel-success" class="alert alert-success" role="status">Booking information imported. Review the form before creating the booking.</div>').prependTo('#form');
                document.getElementById('form').scrollIntoView({behavior: 'smooth', block: 'start'});
            } catch (failure) {
                error(failure.responseJSON && failure.responseJSON.error || failure.message || 'Import failed. Please use the booking template and try again.');
            } finally {
                busy = false;
                $upload.find('button').prop('disabled', false);
                $('#booking-excel-import').text('Import and Fill Form');
            }
        });
    });
})(jQuery);
