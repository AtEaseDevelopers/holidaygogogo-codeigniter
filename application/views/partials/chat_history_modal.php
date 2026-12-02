<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- Chat history modal: upload exported WhatsApp .txt chats per person, then
     view them as WhatsApp-style chat bubbles or download the raw file. Multiple
     files kept per person. Bubble look mirrors the Booking listing message log. -->
<style>
	#ch_thread { background:#ece5dd; padding:14px; border-radius:8px; max-height:56vh; overflow-y:auto; }
	.ch-bubble-row { display:flex; margin-bottom:10px; }
	.ch-bubble-row.ch-out { justify-content:flex-end; }
	.ch-bubble {
		max-width:78%; padding:8px 11px; border-radius:9px; font-size:14px; line-height:1.4;
		color:#111; box-shadow:0 1px 1px rgba(0,0,0,.12); white-space:pre-wrap; word-wrap:break-word; text-align:left;
	}
	.ch-in  .ch-bubble { background:#ffffff; border-top-left-radius:2px; }
	.ch-out .ch-bubble { background:#dcf8c6; border-top-right-radius:2px; }
	.ch-sender { font-size:12px; font-weight:600; color:#0b7d66; margin-bottom:2px; }
	.ch-out .ch-sender { color:#557a2e; }
	.ch-time  { font-size:11px; color:#667; text-align:right; margin-top:3px; }
	.ch-system {
		text-align:center; margin:8px auto; font-size:11px; color:#7e8299;
		background:#fff8e1; border:1px solid #ffe7a0; border-radius:8px;
		padding:4px 10px; max-width:90%;
	}
</style>
<div class="modal fade" id="chat_history_modal" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background-color:#D7E2F2;">
				<h5 class="modal-title" style="color:#6082B6;">
					<i class="la la-whatsapp"></i> Chat History &mdash; <span id="ch_guest_name" class="font-weight-bold"></span>
				</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<!-- List pane: upload + saved files -->
				<div id="ch_list_pane">
					<?php if($chat_history_can_edit) { ?>
					<div class="form-group row mb-2">
						<div class="col-md-6">
							<label class="font-weight-bold" style="font-size:12px;">Chat Export File (.txt or .zip) <span class="text-danger">*</span></label>
							<div class="custom-file">
								<input type="file" id="ch_file" class="custom-file-input" accept=".txt,.zip,text/plain,application/zip">
								<label class="custom-file-label" for="ch_file" id="ch_file_label">Choose .txt or .zip file</label>
							</div>
						</div>
						<div class="col-md-4">
							<label class="font-weight-bold" style="font-size:12px;">Title (optional)</label>
							<input type="text" id="ch_title" class="form-control" maxlength="200" placeholder="e.g. WhatsApp Jul 2026">
						</div>
						<div class="col-md-2 d-flex align-items-end">
							<button type="button" id="ch_upload" class="btn btn-light-success font-weight-bold btn-block">
								<i class="la la-upload"></i> Upload
							</button>
						</div>
					</div>
					<div class="form-text text-muted mb-2" style="font-size:11px;">Export a WhatsApp chat (without media) and upload the .txt here, or upload a .zip of several .txt exports at once. Max 5MB per file, 30MB per zip.</div>
					<?php } ?>
					<div id="ch_error" class="text-danger font-weight-bold mb-2" style="font-size:12px; display:none;"></div>
					<hr>
					<div id="ch_list">
						<div class="text-muted text-center py-3"><i class="la la-spinner la-spin"></i>&nbsp; Loading chats…</div>
					</div>
				</div>
				<!-- Viewer pane: parsed WhatsApp chat bubbles for one file -->
				<div id="ch_viewer_pane" style="display:none;">
					<div class="d-flex justify-content-between align-items-center mb-2">
						<button type="button" id="ch_back" class="btn btn-light btn-sm font-weight-bold"><i class="la la-arrow-left"></i> Back</button>
						<span id="ch_viewer_title" class="font-weight-bold text-dark-75 text-truncate px-2" style="font-size:13px;"></span>
						<a href="javascript:;" id="ch_viewer_download" class="btn btn-light-primary btn-sm font-weight-bold"><i class="la la-download"></i> Download</a>
					</div>
					<div id="ch_thread"></div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
$(function() {
	var CHAT_MODULE = <?php echo json_encode($chat_history_module); ?>;
	// ----- Chat history (uploaded WhatsApp .txt exports, multiple per person) -----
	// Endpoints live on the Guests controller and are called by absolute path so
	// they work from customer, guest, lead and booking listings.
	var CH_LIST_URL     = '<?php echo base_url('Guests/Chat_History'); ?>';
	var CH_UPLOAD_URL   = '<?php echo base_url('Guests/Upload_Chat_History'); ?>';
	var CH_VIEW_URL     = '<?php echo base_url('Guests/View_Chat_History'); ?>';
	var CH_DOWNLOAD_URL = '<?php echo base_url('Guests/Download_Chat_History'); ?>';
	var CH_DELETE_URL   = '<?php echo base_url('Guests/Delete_Chat_History'); ?>';
	var chDedupKey = '';
	var CH_MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

	function chEscape(v) { return $('<span>').text(v == null ? '' : v).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }

	// "2026-07-27 13:35:00" -> "27 Jul 2026 13:35".
	function chFormatDate(raw) {
		var m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(raw || '');
		if (!m) { return raw || ''; }
		return m[3] + ' ' + CH_MONTHS[parseInt(m[2], 10) - 1] + ' ' + m[1] + ' ' + m[4] + ':' + m[5];
	}

	function chShowList() { $('#ch_viewer_pane').hide(); $('#ch_list_pane').show(); }

	function chRenderList(files) {
		var $list = $('#ch_list');
		if (!files || !files.length) {
			$list.html('<div class="text-muted text-center py-3">No chat files yet.</div>');
			return;
		}
		var html = '<div>';
		for (var i = 0; i < files.length; i++) {
			var f = files[i];
			var meta = '<i class="la la-file-alt text-primary"></i> ' + chEscape(f.title);
			var sub  = chEscape(chFormatDate(f.created_at));
			if (f.created_by) { sub += ' — ' + chEscape(f.created_by); }
			html += '<div class="d-flex align-items-center border-bottom py-2" data-file-id="' + f.id + '">' +
				'<div class="flex-grow-1">' +
					'<div class="font-weight-bold text-dark-75" style="font-size:13px;">' + meta + '</div>' +
					'<div class="text-muted" style="font-size:11px;">' + sub + '</div>' +
				'</div>' +
				'<button type="button" class="btn btn-icon btn-light-primary btn-xs ch-view ml-1" data-id="' + f.id + '" data-title="' + chEscape(f.title) + '" data-toggle="tooltip" title="View chat"><i class="la la-eye"></i></button>' +
				'<a href="' + CH_DOWNLOAD_URL + '?id=' + f.id + '&module=' + CHAT_MODULE + '" class="btn btn-icon btn-light-success btn-xs ml-1" data-toggle="tooltip" title="Download .txt"><i class="la la-download"></i></a>' +
				(f.can_delete ?
					'<button type="button" class="btn btn-icon btn-light-danger btn-xs ch-delete ml-1" data-id="' + f.id + '" data-toggle="tooltip" title="Delete"><i class="la la-trash"></i></button>' : '') +
			'</div>';
		}
		html += '</div>';
		$list.html(html);
		$list.find('[data-toggle="tooltip"]').tooltip();
	}

	function chLoad() {
		$('#ch_list').html('<div class="text-muted text-center py-3"><i class="la la-spinner la-spin"></i>&nbsp; Loading chats…</div>');
		$.ajax({ url: CH_LIST_URL, method: 'GET', dataType: 'json', data: { dedup_key: chDedupKey, module: CHAT_MODULE }, timeout: 30000 })
			.done(function(res) {
				if (res && res.ok) { chRenderList(res.files); }
				else { $('#ch_list').html('<div class="text-danger text-center py-3">' + chEscape((res && res.message) || 'Could not load chats.') + '</div>'); }
			})
			.fail(function() { $('#ch_list').html('<div class="text-danger text-center py-3">Network error. Please try again.</div>'); });
	}

	// Bump the "(n)" badge on the row's Chat History action by $delta.
	function chBumpBadge(delta) {
		$(document).trigger('chat-history:changed');
		var $link = $('.js-chat-history[data-dedup-key="' + chDedupKey.replace(/"/g, '\\"') + '"]');
		$link.each(function() {
			var $a = $(this);
			var n = parseInt(($a.text().match(/\((\d+)\)/) || [0, 0])[1], 10) + delta;
			$a.text('Chat History' + (n > 0 ? ' (' + n + ')' : ''));
		});
	}

	$(document).on('click', '.js-chat-history', function() {
		chDedupKey = $(this).attr('data-dedup-key') || '';
		$('#ch_guest_name').text($(this).attr('data-name') || '');
		$('#ch_error').hide().text('');
		$('#ch_file').val('');
		$('#ch_file_label').text('Choose .txt or .zip file');
		$('#ch_title').val('');
		chShowList();
		$('#chat_history_modal').modal('show');
		chLoad();
	});

	$('#ch_file').on('change', function() {
		var name = (this.files && this.files.length) ? this.files[0].name : 'Choose .txt or .zip file';
		$('#ch_file_label').text(name);
	});

	$('#ch_upload').on('click', function() {
		var $btn = $(this), $error = $('#ch_error');
		var file = $('#ch_file')[0].files[0];
		$error.hide().text('');
		if (!file) { $error.text('Please choose a .txt or .zip file.').show(); return; }

		var fd = new FormData();
		fd.append('dedup_key', chDedupKey);
		fd.append('title', $('#ch_title').val());
		fd.append('chat_file', file);
		fd.append('module', CHAT_MODULE);

		$btn.prop('disabled', true).html('<i class="la la-spinner la-spin"></i>');
		$.ajax({ url: CH_UPLOAD_URL, method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json', timeout: 60000 })
			.done(function(res) {
				$btn.prop('disabled', false).html('<i class="la la-upload"></i> Upload');
				if (res && res.ok) {
					$('#ch_file').val(''); $('#ch_file_label').text('Choose .txt or .zip file'); $('#ch_title').val('');
					chBumpBadge(res.added || 1);
					chLoad();
				} else {
					$error.text((res && res.message) || 'Could not upload.').show();
				}
			})
			.fail(function() {
				$btn.prop('disabled', false).html('<i class="la la-upload"></i> Upload');
				$error.text('Network error. Please try again.').show();
			});
	});

	// Render one parsed file as WhatsApp-style bubbles (out=us right, in=customer
	// left, system notices centered). Messages come pre-ordered from the server.
	function chRenderThread(messages) {
		var $t = $('#ch_thread');
		if (!messages || !messages.length) {
			$t.html('<div class="text-muted text-center py-3">This chat file has no readable messages.</div>');
			return;
		}
		var html = '';
		for (var i = 0; i < messages.length; i++) {
			var m = messages[i];
			if (m.system) { html += '<div class="ch-system">' + chEscape(m.body) + '</div>'; continue; }
			var side = m.outbound ? 'ch-out' : 'ch-in';
			html += '<div class="ch-bubble-row ' + side + '">' +
				'<div class="ch-bubble">' +
					(m.sender ? '<div class="ch-sender">' + chEscape(m.sender) + '</div>' : '') +
					'<div class="ch-text">' + chEscape(m.body) + '</div>' +
					(m.ts ? '<div class="ch-time">' + chEscape(m.ts) + '</div>' : '') +
				'</div>' +
			'</div>';
		}
		$t.html(html);
		$t.scrollTop($t[0].scrollHeight); // jump to latest, like WhatsApp
	}

	$('#ch_list').on('click', '.ch-view', function() {
		var $btn = $(this), id = $btn.attr('data-id');
		$('#ch_viewer_title').text($btn.attr('data-title') || '');
		$('#ch_viewer_download').attr('data-id', id);
		$('#ch_thread').html('<div class="text-muted text-center py-3"><i class="la la-spinner la-spin"></i>&nbsp; Loading…</div>');
		$('#ch_list_pane').hide();
		$('#ch_viewer_pane').show();
		$.ajax({ url: CH_VIEW_URL, method: 'GET', dataType: 'json', data: { id: id, module: CHAT_MODULE }, timeout: 30000 })
			.done(function(res) {
				if (res && res.ok) { chRenderThread(res.messages); }
				else { $('#ch_thread').html('<div class="text-danger text-center py-3">' + chEscape((res && res.message) || 'Could not open chat.') + '</div>'); }
			})
			.fail(function() { $('#ch_thread').html('<div class="text-danger text-center py-3">Network error. Please try again.</div>'); });
	});

	$('#ch_viewer_download').on('click', function() {
		var id = $(this).attr('data-id');
		if (id) { window.open(CH_DOWNLOAD_URL + '?id=' + id + '&module=' + CHAT_MODULE, '_blank'); }
	});

	$('#ch_back').on('click', chShowList);

	$('#ch_list').on('click', '.ch-delete', function() {
		var id = $(this).attr('data-id');
		Swal.fire({
			title: 'Delete this chat file?',
			icon: 'warning', showCancelButton: true,
			confirmButtonText: 'Yes, delete', cancelButtonText: 'Cancel',
			confirmButtonColor: '#d33', cancelButtonColor: '#3085d6'
		}).then(function(result) {
			if (!result.isConfirmed) return;
			$.ajax({ url: CH_DELETE_URL, method: 'POST', dataType: 'json', data: { id: id, module: CHAT_MODULE }, timeout: 30000 })
				.done(function(res) {
					if (res && res.ok) { chBumpBadge(-1); chLoad(); }
					else { $('#ch_error').text((res && res.message) || 'Could not delete.').show(); }
				})
				.fail(function() { $('#ch_error').text('Network error. Please try again.').show(); });
		});
	});

});
</script>
