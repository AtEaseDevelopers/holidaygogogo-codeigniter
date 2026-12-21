<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>HolidayGoGoGo | Guest List</title>
    <link href="<?php echo base_url('assets/image/favicon.png'); ?>" rel="icon">
    <link href="<?php echo base_url('assets/image/favicon.png'); ?>" rel="apple-touch-icon">
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" rel="stylesheet">
    <link href="<?php echo base_url('assets/css/login.css'); ?>" type="text/css" rel="stylesheet">
    <link href="<?php echo base_url('assets/css/plugins-bundle.css'); ?>" type="text/css" rel="stylesheet">
    <link href="<?php echo base_url('assets/css/prismjs-bundle.css'); ?>" type="text/css" rel="stylesheet">
    <link href="<?php echo base_url('assets/css/style-bundle.css?param=kiriel'); ?>" type="text/css" rel="stylesheet">
    <script src="<?php echo base_url('assets/js/plugins-bundle.js'); ?>"></script>
</head>

<style>
	#timer {
		color: #CCCCFF;
		font-family: Verdana, sans-serif, Arial;
		font-size: 80px;
		font-weight: bold;
		text-align: center;
	}
	
	/* Merged Phone Input Styles */
	.phone-input-wrapper {
		position: relative;
		display: flex;
		align-items: stretch;
		border: 1px solid #e4e6ef;
		border-radius: 0.42rem;
		background-color: #fff;
		transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
	}
	
	.phone-input-wrapper:focus-within {
		border-color: #5e72e4;
		box-shadow: 0 0 0 0.2rem rgba(94, 114, 228, 0.25);
	}
	
	.phone-input-wrapper.disabled {
		background-color: #f3f6f9;
		opacity: 0.6;
		cursor: not-allowed;
	}
	
	.phone-country-selector {
		position: relative;
		display: flex;
		align-items: center;
		padding: 0.75rem 0.75rem;
		background-color: #f7f8fa;
		border-right: 1px solid #e4e6ef;
		cursor: pointer;
		min-width: 120px;
		user-select: none;
	}
	
	.phone-country-selector.disabled {
		cursor: not-allowed;
	}
	
	.phone-country-flag {
		font-size: 1.25rem;
		margin-right: 0.5rem;
		line-height: 1;
	}
	
	.phone-country-code {
		font-weight: 500;
		color: #3f4254;
		font-size: 0.95rem;
		margin-right: 0.25rem;
	}
	
	.phone-country-arrow {
		margin-left: auto;
		color: #7e8299;
		font-size: 0.75rem;
		transition: transform 0.2s;
	}
	
	.phone-country-selector.open .phone-country-arrow {
		transform: rotate(180deg);
	}
	
	.phone-input-field {
		flex: 1;
		border: none;
		padding: 0.75rem 1rem;
		font-size: 0.95rem;
		background: transparent;
		outline: none;
	}
	
	.phone-input-field:disabled {
		background-color: transparent;
		cursor: not-allowed;
	}
	
	.phone-dropdown {
		position: absolute;
		top: 100%;
		left: 0;
		right: 0;
		background: #fff;
		border: 1px solid #e4e6ef;
		border-radius: 0.42rem;
		box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
		z-index: 1000;
		max-height: 300px;
		overflow-y: auto;
		display: none;
		margin-top: 0.25rem;
	}
	
	.phone-dropdown.show {
		display: block;
	}
	
	.phone-dropdown-search {
		padding: 0.75rem;
		border-bottom: 1px solid #e4e6ef;
		position: sticky;
		top: 0;
		background: #fff;
		z-index: 1;
	}
	
	.phone-dropdown-search input {
		width: 100%;
		padding: 0.5rem;
		border: 1px solid #e4e6ef;
		border-radius: 0.25rem;
		font-size: 0.9rem;
	}
	
	.phone-dropdown-list {
		padding: 0.25rem 0;
		max-height: 250px;
		overflow-y: auto;
	}
	
	.phone-dropdown-item {
		display: flex;
		align-items: center;
		padding: 0.75rem;
		cursor: pointer;
		transition: background-color 0.15s;
	}
	
	.phone-dropdown-item:hover {
		background-color: #f7f8fa;
	}
	
	.phone-dropdown-item.selected {
		background-color: #e4e6ef;
	}
	
	.phone-dropdown-item-flag {
		font-size: 1.25rem;
		margin-right: 0.75rem;
		line-height: 1;
		width: 24px;
		text-align: center;
	}
	
	.phone-dropdown-item-name {
		flex: 1;
		color: #3f4254;
		font-size: 0.9rem;
	}
	
	.phone-dropdown-item-code {
		color: #7e8299;
		font-size: 0.85rem;
		font-weight: 500;
		margin-left: 0.5rem;
	}
	
	/* Hide original fields but keep them for form submission */
	.phone-hidden-field {
		display: none;
	}
</style>

<body>
    <div class="login login-2 login-signin-on d-flex flex-row-fluid">
        <div class="d-flex flex-center flex-row-fluid bgi-size-cover bgi-position-top bgi-no-repeat" style="background-image:url(<?php echo base_url('assets/image/login.jpg'); ?>);">
            <div class="container p-7 position-relative overflow-hidden">
                <div class="d-flex flex-center mb-10">
                    <a>
                        <img src="<?php echo base_url('assets/image/logo.png'); ?>" class="max-h-75px">
                    </a>
                </div>
               	<div class="row mb-10">
                	<div class="col-md-6">
                		<p>Booking Number :
							<a href="<?php echo base_url('Travel_Voucher?token=') . $this->input->get('gl'); ?>" target="_blank"><?php echo $guest_lists[0]->BookingNumber; ?></a>
						</p>
                		<p>Customer : <?php echo $guest_lists[0]->Customer; ?> (<?php echo $guest_lists[0]->CustomerMobile; ?>)</p>
						<p><?php echo $guest_lists[0]->PICLabel; ?> : <?php echo $guest_lists[0]->PICText; ?></p>
                	</div>
                	<div class="col-md-6">
                		<p>Destination : 
							<b><?php echo $guest_lists[0]->Destination; ?></b>
							<?php 
								// only show for admin
								if(!empty($this->session->userdata('admin_id'))) {
									// Use product category country instead of booking destination
									$destination_country_upper = isset($destination_country_name) ? strtoupper($destination_country_name) : '';
									if($destination_country_upper == 'MALAYSIA') {
										echo ' <span style="color: #28a745; font-weight: bold;">(Malaysia)</span>';
									} else if(!empty($destination_country_upper)) {
										echo ' <span style="color: #dc3545; font-weight: bold;">(Overseas)</span>';
									} else {
										echo ' <span style="color: #6c757d; font-weight: bold;">(Not Set)</span>';
									}
								}
							?>
						</p>
                		<p>Travel Date : 
							<b><?php echo $guest_lists[0]->TravelDate; ?></b>
						</p>
                		<p id="pax_number">Pax Number : <?php echo $guest_lists[0]->PaxNumber; ?></p>
                	</div>
                </div>
				<div class="row mb-10">
					<div class="col-md-12">
						<?php if(!empty($this->session->userdata('admin_id'))) {
							if($guest_lists[0]->LockStatus == 'N') { ?>
								<a href="<?php echo base_url('Booking/Update_Lock_Status?booking_id=') . $guest_lists[0]->BookingID . '&current_lock_status=' . $guest_lists[0]->LockStatus . '&new_lock_status=Y&gl=' . $this->input->get('gl'); ?>" class="btn btn-light-danger font-weight-bold mr-1 mb-2" style="width:180px;">
									<i class="la la-lock"></i>Lock Guest List
								</a>
								<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
									<a href="<?php echo base_url('Booking/Update_Travel_Insurance_Status?booking_id=') . $guest_lists[0]->BookingID . '&current_travel_insurance_status=' . $guest_lists[0]->TravelInsuranceStatus . '&new_travel_insurance_status=N&gl=' . $this->input->get('gl'); ?>" class="btn btn-light-warning font-weight-bold mr-1 mb-2" style="width:180px;">
										<i class="la la-plane"></i>Without Insurance
									</a>
								<?php } else { ?>
									<a href="<?php echo base_url('Booking/Update_Travel_Insurance_Status?booking_id=') . $guest_lists[0]->BookingID . '&current_travel_insurance_status=' . $guest_lists[0]->TravelInsuranceStatus . '&new_travel_insurance_status=Y&gl=' . $this->input->get('gl'); ?>" class="btn btn-light-primary font-weight-bold mr-1 mb-2" style="width:180px;">
										<i class="la la-plane"></i>With Insurance
									</a>
								<?php } ?>
						<?php } else { ?>
							<a href="<?php echo base_url('Booking/Update_Lock_Status?booking_id=') . $guest_lists[0]->BookingID. '&current_lock_status=' . $guest_lists[0]->LockStatus . '&new_lock_status=N&gl=' . $this->input->get('gl'); ?>" class="btn btn-light-success font-weight-bold mr-1 mb-2" style="width:180px;">
								<i class="la la-unlock"></i>Unlock Guest List
							</a>
						<?php } ?>
							<a onclick="beforeUnloadHandler('RTB', '<?php echo base_url('Booking?booking_number=') . $guest_lists[0]->BookingNumber; ?>')" class="btn btn-light-info font-weight-bold mb-2" style="width:180px;">
								<i class="la la-arrow-circle-left"></i>Return To Booking
							</a>
							<a onclick="beforeUnloadHandler('EGL1', null)" class="btn btn-info font-weight-bold mb-2" style="width:180px;">
								<i class="la la-sign-out-alt"></i>Exit Guest List
							</a>
						<?php } else { ?>
							<a onclick="beforeUnloadHandler('EGL2', '<?php echo base_url('Message?url=' . base_url($_SERVER['REQUEST_URI'])) ?>')" class="btn btn-info font-weight-bold mb-2" style="width:180px;">
								<i class="la la-sign-out-alt"></i>Exit Guest List
							</a>
						<?php } ?>
						<br><br>
						<?php if($guest_lists[0]->LockStatus == 'N') { ?>
							<div id="timer"></div>
							<div class="p-5" style="background-color:#F8C8DC; border-radius:6px;">
								<!-- <p style="color:white; font-size:13px; text-align:justify;"><strong>We Kindly Request That You Complete The Action Within The Specified Timeframe Provided. We Understand That Unforseen Circumstances May Arise, Leading To The Need For Additional Time. By The Last Minute Of The Allocated Timeframe, A Pop-Up Will Appear Allowing You To Request An Extension.</strong></p> -->
								<div style="padding:15px; border-radius:6px;">
									<p style="color:#333; font-size:14px; text-align:justify; margin:0 0 10px 0;">
										<strong>
										We kindly request that you complete the action within the specified timeframe provided. 
										We understand that unforeseen circumstances may arise, leading to the need for additional time. 
										By the last minute of the allocated timeframe, a pop-up will appear allowing you to request an extension.
										</strong>
									</p>

									<p style="color:#333; font-size:13px; text-align:justify; margin:0;">
										By proceeding, you acknowledge that you have read and agreed to our 
										<a href="https://www.holidaygogogo.com/terms-condition/" target="_blank" style="color:#0066cc; font-weight:bold; text-decoration:underline;">Terms & Conditions</a>, 
										<a href="https://www.holidaygogogo.com/privacy-policy/" target="_blank" style="color:#0066cc; font-weight:bold; text-decoration:underline;">Privacy Policy</a>, 
										and 
										<a href="https://www.holidaygogogo.com/pdpa-notice/" target="_blank" style="color:#0066cc; font-weight:bold; text-decoration:underline;">PDPA Notice</a>.
									</p>
								</div>
							</div>
						<?php } ?>
					</div>
				</div>

				<!-- Name Formatting Guidelines -->
				<div class="row mb-5 mt-5">
					<div class="col-md-12">
						<div class="card card-custom mb-5">
							<div class="card-header py-3" style="background-color:#D7E2F2;">
								<div class="card-title">
									<h3 class="card-label" style="color:#6082B6;">
										<strong>Name Formatting Guidelines</strong>
									</h3>
								</div>
							</div>
							<div class="card-body" style="font-size:14px; color:#333;">

								<p><strong>Examples:</strong></p>
								<div class="table-responsive mb-4">
									<table class="table table-bordered text-center" style="border:1px solid #ddd;">
										<thead>
											<tr style="background-color:#f5c518; color:#333;">
												<th style="font-weight:bold; padding:12px; width:35%;">Name on the Passport / Identification Card</th>
												<th style="font-weight:bold; padding:12px; width:32.5%;">First Name</th>
												<th style="font-weight:bold; padding:12px; width:32.5%;">Last Name</th>
											</tr>
										</thead>
										<tbody>
											<tr><td>Mohd Ali Ahmad Bin Mohd Abu</td><td>Mohd Ali Ahmad</td><td>Bin Mohd Abu</td></tr>
											<tr><td>Deepika Kumar</td><td>Deepika</td><td>Kumar</td></tr>
											<tr><td>Alice Lim Su Ye</td><td>Alice Su Ye</td><td>Lim</td></tr>
											<tr><td>Ng Ah Hock</td><td>Ah Hock</td><td>Ng</td></tr>
											<tr><td>Juan M. Dela Cruz</td><td>Juan M</td><td>Dela Cruz</td></tr>
											<tr><td>Chalita Sakornchan</td><td>Chalita</td><td>Sakornchan</td></tr>
											<tr><td>Nguyen Ho Minh Lam</td><td>Ho Minh Lam</td><td>Nguyen</td></tr>
											<tr><td>John Smith</td><td>John</td><td>Smith</td></tr>
										</tbody>
									</table>
								</div>

								<p class="mt-3 mb-0"><strong style="color: red;">* Providing wrong name not according to guideline and wrong information will be denied from check in hotel / flight</strong></p>

							</div>
						</div>
					</div>
				</div>
				<!-- End Name Formatting Guidelines -->

                <?php $this->load->view('booking/guest_import'); ?>

	                <form id="form" action="<?php if($_SERVER['SERVER_NAME'] != 'gl.holidaygogogo.com') { echo base_url('Guest_List?gl=') . $this->input->get('gl'); } else { echo 'https://gl.holidaygogogo.com/?gl=' . $this->input->get('gl'); } ?>" method="post" enctype="multipart/form-data" novalidate>
					<?php if ($this->session->flashdata('error')) : ?>
						<div class="alert alert-danger" role="alert" style="margin: 16px;">
							<strong>Submission failed:</strong>
							<?php echo htmlspecialchars($this->session->flashdata('error')); ?>
						</div>
					<?php endif; ?>
					<div id="benchmark" class="row">
						<?php $counter = 1;
							$adult = 0;
							$child = 0;
							$infant = 0;
						?>
						<input type="hidden" name="new_guests">
						<input type="hidden" name="deleted_guests">
						<input type="hidden" name="adult">
						<input type="hidden" name="child">
						<input type="hidden" name="infant">
						<?php foreach($guest_lists as $guest) {
							switch($guest->Type) {
								case 'ADULT':
									$adult++;
									break;
								case 'CHILD':
									$child++;
									break;
								case 'INFANT':
									$infant++;
							}
							// Mobile & Email are optional for child guests (they don't have their own contact)
							$is_child = ($guest->Type == 'CHILD');
						?>
							<input type="hidden" name="guests[]" value="<?php echo $guest->GuestListID; ?>">
							<input type="hidden" id="<?php echo 'type-' . $guest->GuestListID; ?>" value="<?php echo $guest->Type; ?>">
							<div id="<?php echo 'guest-' . $guest->GuestListID; ?>" class="col-md-6">
								<div class="card card-custom gutter-b" style="border:1px solid lightgray;">
									<div class="card-header" style="background-color:#D7E2F2;">
										<div class="card-title w-100">
											<h3 class="card-label" style="color:#6082B6;">Guest <?php echo $counter . ' : ' . $guest->Type; ?></h3>
											<?php if(!empty($this->session->userdata('admin_id')) && $guest_lists[0]->LockStatus == 'N') { ?>
												<a onclick="Delete_Guest(<?php echo $guest->GuestListID; ?>)" class="btn btn-icon btn-light-danger" style="margin-left:auto;">
													<i class="la la-times"></i>
												</a>
											<?php } ?>
										</div>
									</div>
									<div class="card-body">
										<strong>Basic Details :</strong>
										<br><br>
										<div class="form-group">
											<div class="row">
												<div class="col-md-12 mb-6">
													<label>Room Assignment</label>
													<input type="text" class="form-control room-assignment-readonly" disabled value="<?php echo !empty($guest->RoomName) ? htmlspecialchars($guest->RoomName) : '-- No Room --'; ?>">
												</div>
												<div class="col-md-6 mb-6">
													<label id="<?php echo 'name_label-' . $guest->GuestListID; ?>">First Name (As per IC/Passport) <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
													<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="names[]" id="<?php echo 'name-' . $guest->GuestListID; ?>" value="<?php echo $guest->Guest; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
												</div>
												<div class="col-md-6 mb-6">
													<label id="<?php echo 'last_name_label-' . $guest->GuestListID; ?>">Last Name (As per IC/Passport) <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
													<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="last_names[]" id="<?php echo 'last-name-' . $guest->GuestListID; ?>" value="<?php echo $guest->GuestLastName; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
												</div>
												<div class="col-md-6">
													<label id="<?php echo 'gender_label-' . $guest->GuestListID; ?>">Gender <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
													<select <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> name="genders[]" id="<?php echo 'gender-' . $guest->GuestListID; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" class="form-control">
														<option <?php if(empty($guest->Gender)) { echo 'selected'; } ?> value="">--SELECT GENDER--</option><?php // no disabled: keeps genders[] index aligned with guests[] for rows with no selection ?>
														<option value="F" <?php if($guest->Gender == 'F') { echo 'selected'; } ?>>FEMALE</option>
														<option value="M" <?php if($guest->Gender == 'M') { echo 'selected'; } ?>>MALE</option>
													</select>
												</div>
												<div class="col-md-6">
													<label id="<?php echo 'date_of_birth_label-' . $guest->GuestListID; ?>">Date Of Birth <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
													<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="date_of_births[]" id="<?php echo 'date_of_birth-' . $guest->GuestListID; ?>" value="<?php echo $guest->DateOfBirth; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control kt_datepicker_4_3">
												</div>
											</div>
											<br>
											<div class="row">
												<div class="col-md-6 mb-7 mb-md-0">
													<label id="<?php echo 'nationality_label-' . $guest->GuestListID; ?>">Nationality</label>
													<select <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> name="nationalities[]" id="<?php echo 'nationality-' . $guest->GuestListID; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>);" class="form-control">
														<option selected disabled value="">--SELECT NATIONALITY--</option>
														<?php 
															$malaysia_id = null;
															foreach($country_codes as $nationality) {
																if(strtoupper($nationality->Country) == 'MALAYSIA') {
																	$malaysia_id = $nationality->CountryCodeID;
																}
															}
															// Determine default selection: use existing nationality if set, otherwise default to Malaysia
															$default_nationality = !empty($guest->Nationality) ? $guest->Nationality : $malaysia_id;
															foreach($country_codes as $nationality) { 
														?>
															<option <?php if($nationality->CountryCodeID == $default_nationality) { echo 'selected'; } ?> value="<?php echo $nationality->CountryCodeID; ?>"><?php echo $nationality->Country; ?></option>
														<?php } ?>
													</select>
												</div>
												<div class="col-md-6">
													<label id="<?php echo 'identification_number_label-' . $guest->GuestListID; ?>">Identification Number <?php if((!empty($guest->Guest) || !empty($guest->GuestLastName)) && $guest->NationalityName == 'MALAYSIA') { echo '<span style="color:red;">*</span>'; } ?></label>
													<input <?php if((!empty($guest->Guest) || !empty($guest->GuestLastName)) && $guest->NationalityName == 'MALAYSIA') { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="identification_numbers[]" id="<?php echo 'identification_number-' . $guest->GuestListID; ?>" value="<?php echo $guest->IdentificationNumber; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
												</div>
											</div>
											<br>
											<?php 
												// Determine if passport fields should be shown
												// Default: hide passport fields (will be shown by JS if needed)
												$show_passport_fields = false;
												$is_passport_number_required = false;   // Passport Number
												$is_passport_details_required = false;  // Issue Date / Expiry Date / Copy
												
												// Get current nationality (use default Malaysia if not set)
												$current_nationality = !empty($guest->Nationality) ? $guest->Nationality : $malaysia_id;
												$current_nationality_name = null;
												foreach($country_codes as $nc) {
													if($nc->CountryCodeID == $current_nationality) {
														$current_nationality_name = strtoupper($nc->Country);
														break;
													}
												}
												
												if((!empty($guest->Guest) || !empty($guest->GuestLastName)) && !empty($current_nationality_name)) {
													// Use product category country instead of booking destination
													$destination_country_upper = isset($destination_country_name) ? strtoupper($destination_country_name) : '';
													
													$is_malaysian = ($current_nationality_name == 'MALAYSIA');
													$going_to_malaysia = ($destination_country_upper == 'MALAYSIA');

													if($is_malaysian && !empty($destination_country_upper) && !$going_to_malaysia) {
														// Malaysian travelling outside Malaysia → all passport fields required
														$show_passport_fields = true;
														$is_passport_number_required = true;
														$is_passport_details_required = true;
													} else if(!$is_malaysian) {
														// Non-Malaysian → always show passport block; details only required when NOT going to Malaysia
														$show_passport_fields = true;
														$is_passport_number_required = true;
														$is_passport_details_required = !$going_to_malaysia;
													}
												}
											?>
											<div id="<?php echo 'passport_fields-' . $guest->GuestListID; ?>" class="passport-fields-container" style="<?php echo $show_passport_fields ? '' : 'display:none;'; ?>">
												<div class="row">
													<div class="col-md-6 mb-7 mb-md-0">
														<label id="<?php echo 'passport_number_label-' . $guest->GuestListID; ?>">Passport Number <?php if($is_passport_number_required) { echo '<span style="color:red;">*</span>'; } ?></label>
														<input <?php if($is_passport_number_required) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="passport_numbers[]" id="<?php echo 'passport_number-' . $guest->GuestListID; ?>" value="<?php echo $guest->PassportNumber; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
													</div>
													<div class="col-md-6">
														<label id="<?php echo 'passport_issue_date_label-' . $guest->GuestListID; ?>">Passport Issue Date <?php if($is_passport_details_required) { echo '<span style="color:red;">*</span>'; } ?></label>
														<input <?php if($is_passport_details_required) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="passport_issue_dates[]" id="<?php echo 'passport_issue_date-' . $guest->GuestListID; ?>" value="<?php echo !empty($guest->PassportIssueDate) ? date('d/m/Y', strtotime($guest->PassportIssueDate)) : ''; ?>" autocomplete="off" class="form-control passport_issue_datepicker">
													</div>
												</div>
												<br>
												<div class="row">
													<div class="col-md-6 mb-7 mb-md-0">
														<label id="<?php echo 'passport_expiry_date_label-' . $guest->GuestListID; ?>">Passport Expiry Date <?php if($is_passport_details_required) { echo '<span style="color:red;">*</span>'; } ?></label>
														<input <?php if($is_passport_details_required) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="passport_expiry_dates[]" id="<?php echo 'passport_expiry_date-' . $guest->GuestListID; ?>" value="<?php echo !empty($guest->PassportExpiryDate) ? date('d/m/Y', strtotime($guest->PassportExpiryDate)) : ''; ?>" autocomplete="off" class="form-control kt_datepicker_passport_expiry">
													</div>
													<div class="col-md-6">
														<label id="<?php echo 'passport_copy_label-' . $guest->GuestListID; ?>">Passport Copy <?php if($is_passport_details_required) { echo '<span style="color:red;">*</span>'; } ?></label>
														<div class="d-flex align-items-center">
															<?php $passport_copy_exists = !empty($guest->PassportCopy) && file_exists(FCPATH . $guest->PassportCopy); ?>
															<div class="custom-file flex-grow-1">
																<input type="file" name="passport_copies[]" id="<?php echo 'passport_copy-' . $guest->GuestListID; ?>" <?php if($is_passport_details_required) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> class="custom-file-input passport-copy-upload" accept=".pdf,.jpg,.jpeg,.png,.gif" data-guest-id="<?php echo $guest->GuestListID; ?>">
																<label class="custom-file-label" for="<?php echo 'passport_copy-' . $guest->GuestListID; ?>"><?php echo $passport_copy_exists ? 'File uploaded' : 'Choose file'; ?></label>
															</div>
															<?php if($passport_copy_exists) { ?>
																<button type="button" class="btn btn-sm btn-light-primary ml-2" onclick="viewPassportCopy('<?php echo base_url($guest->PassportCopy); ?>', '<?php echo basename($guest->PassportCopy); ?>', '<?php echo $counter; ?>')" style="flex-shrink: 0;" title="View Uploaded Passport">
																	<i class="la la-eye" style="font-size: 1.2rem;"></i>
																</button>
															<?php } ?>
														</div>
														<?php // Keyed by GuestListID so the server resolves each passport by guest, not by array position (desync-proof). ?>
														<?php if($passport_copy_exists) { ?>
															<input type="hidden" name="existing_passport_copies[<?php echo $guest->GuestListID; ?>]" value="<?php echo $guest->PassportCopy; ?>">
														<?php } elseif(!empty($guest->PassportCopy)) { ?>
															<small class="text-muted d-block mt-2"><?php echo PASSPORT_DELETED_MESSAGE; ?></small>
															<input type="hidden" name="existing_passport_copies[<?php echo $guest->GuestListID; ?>]" value="">
														<?php } else { ?>
															<input type="hidden" name="existing_passport_copies[<?php echo $guest->GuestListID; ?>]" value="">
														<?php } ?>
													</div>
												</div>
											</div>
											<br>
											<input type="hidden" name="dietary_requirements[]" value="<?php echo htmlspecialchars($guest->DietaryRequirement ?? '', ENT_QUOTES); ?>">
											<div class="row">
												<div class="col-md-12">
													<label id="<?php echo 'mobile_label-' . $guest->GuestListID; ?>">Mobile <?php if(!$is_child && (!empty($guest->Guest) || !empty($guest->GuestLastName))) { echo '<span style="color:red;">*</span>'; } ?></label>
													<div class="phone-input-wrapper <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?>" id="phone-wrapper-<?php echo $guest->GuestListID; ?>">
														<div class="phone-country-selector <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?>" id="phone-selector-<?php echo $guest->GuestListID; ?>">
															<span class="phone-country-flag" id="phone-flag-<?php echo $guest->GuestListID; ?>">🌐</span>
															<span class="phone-country-code" id="phone-code-<?php echo $guest->GuestListID; ?>">--</span>
															<span class="phone-country-arrow">▼</span>
														</div>
														<input type="text" name="mobiles[]" id="<?php echo 'mobile-' . $guest->GuestListID; ?>" value="<?php echo $guest->GuestMobile; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="phone-input-field" placeholder="Enter phone number" <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?>>
														<!-- Hidden field for country code -->
														<select name="country_codes[]" id="<?php echo 'country_code-' . $guest->GuestListID; ?>" class="phone-hidden-field" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>); updatePhoneFromSelect(<?php echo $guest->GuestListID; ?>);">
															<option value="">--SELECT COUNTRY CODE--</option>
															<?php 
															$selected_country_code = null;
															$malaysia_phone_id = null;
															// Find Malaysia country code ID for phone
															foreach($country_codes as $country_code) {
																if(strtoupper($country_code->Country) == 'MALAYSIA') {
																	$malaysia_phone_id = $country_code->CountryCodeID;
																	break;
																}
															}
															// Determine default: use existing if set, otherwise default to Malaysia
															$default_phone_country = !empty($guest->GuestCountryCode) ? $guest->GuestCountryCode : $malaysia_phone_id;
															foreach($country_codes as $country_code) { 
																$selected = '';
																if($country_code->CountryCodeID == $default_phone_country) {
																	$selected = 'selected';
																	$selected_country_code = $country_code;
																}
															?>
																<option <?php echo $selected; ?> value="<?php echo $country_code->CountryCodeID; ?>" data-country="<?php echo htmlspecialchars($country_code->Country); ?>" data-code="<?php echo htmlspecialchars($country_code->CountryCode); ?>"><?php echo $country_code->Country . ' ' . $country_code->CountryCode; ?></option>
															<?php } ?>
														</select>
														<div class="phone-dropdown" id="phone-dropdown-<?php echo $guest->GuestListID; ?>">
															<div class="phone-dropdown-search">
																<input type="text" placeholder="Search country..." id="phone-search-<?php echo $guest->GuestListID; ?>">
															</div>
															<div class="phone-dropdown-list" id="phone-list-<?php echo $guest->GuestListID; ?>">
																<?php foreach($country_codes as $country_code) { ?>
																	<div class="phone-dropdown-item" data-country-id="<?php echo $country_code->CountryCodeID; ?>" data-country="<?php echo htmlspecialchars(strtolower($country_code->Country)); ?>" data-code="<?php echo htmlspecialchars($country_code->CountryCode); ?>" data-country-name="<?php echo htmlspecialchars($country_code->Country); ?>">
																		<span class="phone-dropdown-item-flag">🌐</span>
																		<span class="phone-dropdown-item-name"><?php echo $country_code->Country; ?></span>
																		<span class="phone-dropdown-item-code"><?php echo $country_code->CountryCode; ?></span>
																	</div>
																<?php } ?>
															</div>
														</div>
													</div>
													<script>
													$(document).ready(function() {
														var selectedCountry = <?php echo !empty($selected_country_code) ? json_encode(['CountryCodeID' => $selected_country_code->CountryCodeID, 'Country' => $selected_country_code->Country, 'CountryCode' => $selected_country_code->CountryCode]) : 'null'; ?>;
														// If no country selected, default to Malaysia
														if(!selectedCountry && <?php echo !empty($malaysia_phone_id) ? 'true' : 'false'; ?>) {
															var malaysiaCountry = null;
															for(var i = 0; i < country_codes.length; i++) {
																if(country_codes[i].Country.toUpperCase() === 'MALAYSIA') {
																	malaysiaCountry = {
																		CountryCodeID: country_codes[i].CountryCodeID,
																		Country: country_codes[i].Country,
																		CountryCode: country_codes[i].CountryCode
																	};
																	break;
																}
															}
															selectedCountry = malaysiaCountry;
														}
														initPhoneInput(<?php echo $guest->GuestListID; ?>, selectedCountry);
													});
													</script>
												</div>
											</div>
											<br>
											<div class="row">
												<div class="col-md-6">
													<label id="<?php echo 'email_label-' . $guest->GuestListID; ?>">Email <?php if(!$is_child && (!empty($guest->Guest) || !empty($guest->GuestLastName))) { echo '<span style="color:red;">*</span>'; } ?></label>
													<input <?php if(!$is_child && (!empty($guest->Guest) || !empty($guest->GuestLastName))) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="emails[]" id="<?php echo 'email-' . $guest->GuestListID; ?>" value="<?php echo $guest->Email; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
												</div>
											</div>
										</div>
										<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
											<strong>For Guest Add-On Travel Insurance Only :</strong>
											<br><br>
											<div class="accordion accordion-solid accordion-toggle-plus">
												<div class="card">
													<div class="card-header">
														<div id="<?php echo 'travel_insurance_header-' . $guest->GuestListID; ?>" data-toggle="collapse" data-target="<?php echo '#travel_insurance_info-' . $guest->GuestListID; ?>" class="card-title collapsed" style="font-size:13px;">Travel Insurance Information</div>
													</div>
													<div id="<?php echo 'travel_insurance_info-' . $guest->GuestListID; ?>" class="collapse">
														<div class="card-body">
															<div class="form-group">
																<div class="row">
																	<div class="col-md-6 mb-7 mb-md-0">
																		<label id="<?php echo 'employment_label-' . $guest->GuestListID; ?>">Employment <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<select <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> name="employments[]" id="<?php echo 'employment-' . $guest->GuestListID; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" class="form-control">
																			<option <?php if(empty($guest->Employment)) { echo 'selected'; } ?> value="">--SELECT EMPLOYMENT--</option><?php // no disabled: keeps employments[] index aligned with guests[] ?>
																			<option value="EMPLOYED" <?php if($guest->Employment == 'EMPLOYED') { echo 'selected'; } ?>>EMPLOYED</option>
																			<option value="UNEMPLOYED" <?php if($guest->Employment == 'UNEMPLOYED') { echo 'selected'; } ?>>UNEMPLOYED</option>
																			<option value="STUDENT" <?php if($guest->Employment == 'STUDENT') { echo 'selected'; } ?>>STUDENT</option>
																			<option value="RETIRED" <?php if($guest->Employment == 'RETIRED') { echo 'selected'; } ?>>RETIRED</option>
																			<option value="HOUSEWIFE" <?php if($guest->Employment == 'HOUSEWIFE') { echo 'selected'; } ?>>HOUSEWIFE</option>
																			<?php $employment_options = array('EMPLOYED', 'UNEMPLOYED', 'STUDENT', 'RETIRED', 'HOUSEWIFE'); if(!empty($guest->Employment) && !in_array($guest->Employment, $employment_options)): ?>
																			<option value="<?php echo $guest->Employment; ?>" selected><?php echo $guest->Employment; ?></option>
																			<?php endif; ?>
																		</select>
																	</div>
																	<div class="col-md-6">
																		<label id="<?php echo 'address_label-' . $guest->GuestListID; ?>">Address <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="addresses[]" id="<?php echo 'address-' . $guest->GuestListID; ?>" value="<?php echo $guest->Address; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
																	</div>
																</div>
																<br>
																<div class="row">
																	<div class="col-md-6 mb-7 mb-md-0">
																		<label id="<?php echo 'postcode_label-' . $guest->GuestListID; ?>">Postcode <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="postcodes[]" id="<?php echo 'postcode-' . $guest->GuestListID; ?>" value="<?php echo $guest->Postcode; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
																	</div>
																	<div class="col-md-6">
																		<label id="<?php echo 'city_label-' . $guest->GuestListID; ?>">City <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="cities[]" id="<?php echo 'city-' . $guest->GuestListID; ?>" value="<?php echo $guest->City; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
																	</div>
																</div>
																<br>
																<div class="row">
																	<div class="col-md-6 mb-7 mb-md-0">
																		<label id="<?php echo 'state_label-' . $guest->GuestListID; ?>">State <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<input <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> type="text" name="states[]" id="<?php echo 'state-' . $guest->GuestListID; ?>" value="<?php echo $guest->State; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" autocomplete="off" class="form-control">
																	</div>
																	<div class="col-md-6">
																		<label id="<?php echo 'country_label-' . $guest->GuestListID; ?>">Country <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo '<span style="color:red;">*</span>'; } ?></label>
																		<select <?php if(!empty($guest->Guest) || !empty($guest->GuestLastName)) { echo 'required'; } ?> <?php if($guest_lists[0]->LockStatus == 'Y') { echo 'disabled'; } ?> name="countries[]" id="<?php echo 'country-' . $guest->GuestListID; ?>" onchange="Set_Required_Field(<?php echo $guest->GuestListID; ?>)" class="form-control">
																			<option <?php if(empty($guest->Country)) { echo 'selected'; } ?> value="">--SELECT COUNTRY--</option><?php // no disabled: keeps countries[] index aligned with guests[] ?>
																			<?php foreach($country_codes as $country) { ?>
																				<option <?php if(!empty($guest->Country) && $country->CountryCodeID == $guest->Country) { echo 'selected'; } ?> value="<?php echo $country->CountryCodeID; ?>"><?php echo $country->Country; ?></option>
																			<?php } ?>
																		</select>
																	</div>
																</div>
															</div>
														</div>
													</div>
												</div>
											</div>
										<?php } else { ?>
                                            <?php // Keep optional Excel insurance values in the save payload when insurance is not selected. ?>
                                            <?php foreach (array('employment' => array('employments', 'Employment'), 'address' => array('addresses', 'Address'), 'postcode' => array('postcodes', 'Postcode'), 'city' => array('cities', 'City'), 'state' => array('states', 'State')) as $field => $mapping) { ?>
                                                <input type="hidden" name="<?php echo $mapping[0]; ?>[]" id="<?php echo $field . '-' . $guest->GuestListID; ?>" value="<?php echo htmlspecialchars($guest->{$mapping[1]} ?? '', ENT_QUOTES); ?>">
                                            <?php } ?>
                                            <select hidden name="countries[]" id="<?php echo 'country-' . $guest->GuestListID; ?>">
                                                <option value="">--SELECT COUNTRY--</option>
                                                <?php foreach ($country_codes as $country) { ?>
                                                    <option value="<?php echo $country->CountryCodeID; ?>" <?php if ($guest->Country == $country->CountryCodeID) echo 'selected'; ?>><?php echo htmlspecialchars($country->Country, ENT_QUOTES); ?></option>
                                                <?php } ?>
                                            </select>
                                        <?php } ?>
									</div>
								</div>
							</div>
							<?php $counter++; ?>
							<script>
								<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y' && (!empty($guest->Employment) || $is_non_malaysian)) { ?>
									$(`#travel_insurance_header-${<?php echo $guest->GuestListID; ?>}`).click();
								<?php } ?>
							</script>
						<?php } ?>
					</div>
					<?php if($guest_lists[0]->LockStatus == 'N') { ?>
						<div class="text-center">
							<input type="submit" value="Update Guest List" class="btn btn-primary w-50">
						</div>
					<?php } ?>
				</form>

            </div>
        </div>
    </div>

	<script src="<?php echo base_url('assets/js/scripts-bundle.js'); ?>"></script>
	<script src="<?php echo base_url('assets/js/bootstrap-datepicker.js?param=kiriel'); ?>"></script>
	<script src="<?php echo base_url('assets/js/universal-js.js?param=angiethay'); ?>"></script>

	<script>
		var country_codes = <?php echo json_encode($country_codes) ?>;
		var array1 = [];
		var array2 = [];
		for(var i = 0; i < country_codes.length; i++) {
			array1.push('<option value="'+ country_codes[i].CountryCodeID +'">'+ country_codes[i].Country +'</option>');
			array2.push('<option value="'+ country_codes[i].CountryCodeID +'" data-country="'+ country_codes[i].Country +'" data-code="'+ country_codes[i].CountryCode +'">'+ country_codes[i].Country + ' ' + country_codes[i].CountryCode + '</option>');
		}
		
		// Comprehensive country flag mapping
		function getCountryFlag(countryName) {
			if(!countryName) return '🌐';
			var country = countryName.toUpperCase().trim();
			// Comprehensive country flags mapping
			var flags = {
				// Southeast Asia
				'MALAYSIA': '🇲🇾', 'SINGAPORE': '🇸🇬', 'THAILAND': '🇹🇭', 'INDONESIA': '🇮🇩',
				'PHILIPPINES': '🇵🇭', 'VIETNAM': '🇻🇳', 'CAMBODIA': '🇰🇭', 'MYANMAR': '🇲🇲', 'BURMA': '🇲🇲',
				'LAOS': '🇱🇦', 'BRUNEI': '🇧🇳', 'BRUNEI DARUSSALAM': '🇧🇳', 'EAST TIMOR': '🇹🇱', 'TIMOR-LESTE': '🇹🇱',
				// East Asia
				'CHINA': '🇨🇳', 'JAPAN': '🇯🇵', 'SOUTH KOREA': '🇰🇷', 'KOREA': '🇰🇷', 'NORTH KOREA': '🇰🇵',
				'HONG KONG': '🇭🇰', 'MACAU': '🇲🇴', 'TAIWAN': '🇹🇼', 'MONGOLIA': '🇲🇳',
				// South Asia
				'INDIA': '🇮🇳', 'PAKISTAN': '🇵🇰', 'BANGLADESH': '🇧🇩', 'SRI LANKA': '🇱🇰',
				'NEPAL': '🇳🇵', 'BHUTAN': '🇧🇹', 'MALDIVES': '🇲🇻', 'AFGHANISTAN': '🇦🇫',
				// Oceania
				'AUSTRALIA': '🇦🇺', 'NEW ZEALAND': '🇳🇿', 'FIJI': '🇫🇯', 'PAPUA NEW GUINEA': '🇵🇬',
				'NEW CALEDONIA': '🇳🇨', 'FRENCH POLYNESIA': '🇵🇫', 'SAMOA': '🇼🇸', 'TONGA': '🇹🇴',
				// North America
				'UNITED STATES': '🇺🇸', 'USA': '🇺🇸', 'CANADA': '🇨🇦', 'MEXICO': '🇲🇽',
				// Central America & Caribbean
				'GUATEMALA': '🇬🇹', 'BELIZE': '🇧🇿', 'EL SALVADOR': '🇸🇻', 'HONDURAS': '🇭🇳',
				'NICARAGUA': '🇳🇮', 'COSTA RICA': '🇨🇷', 'PANAMA': '🇵🇦', 'CUBA': '🇨🇺',
				'JAMAICA': '🇯🇲', 'HAITI': '🇭🇹', 'DOMINICAN REPUBLIC': '🇩🇴', 'BAHAMAS': '🇧🇸',
				'BARBADOS': '🇧🇧', 'TRINIDAD AND TOBAGO': '🇹🇹', 'PUERTO RICO': '🇵🇷',
				// South America
				'BRAZIL': '🇧🇷', 'ARGENTINA': '🇦🇷', 'CHILE': '🇨🇱', 'COLOMBIA': '🇨🇴',
				'PERU': '🇵🇪', 'VENEZUELA': '🇻🇪', 'ECUADOR': '🇪🇨', 'BOLIVIA': '🇧🇴',
				'PARAGUAY': '🇵🇾', 'URUGUAY': '🇺🇾', 'GUYANA': '🇬🇾', 'SURINAME': '🇸🇷',
				// Europe - Western
				'UNITED KINGDOM': '🇬🇧', 'UK': '🇬🇧', 'IRELAND': '🇮🇪', 'FRANCE': '🇫🇷',
				'GERMANY': '🇩🇪', 'ITALY': '🇮🇹', 'SPAIN': '🇪🇸', 'PORTUGAL': '🇵🇹',
				'NETHERLANDS': '🇳🇱', 'BELGIUM': '🇧🇪', 'SWITZERLAND': '🇨🇭', 'AUSTRIA': '🇦🇹',
				'LUXEMBOURG': '🇱🇺', 'MONACO': '🇲🇨', 'LIECHTENSTEIN': '🇱🇮', 'ANDORRA': '🇦🇩',
				'SAN MARINO': '🇸🇲', 'VATICAN CITY': '🇻🇦', 'MALTA': '🇲🇹',
				// Europe - Northern
				'SWEDEN': '🇸🇪', 'NORWAY': '🇳🇴', 'DENMARK': '🇩🇰', 'FINLAND': '🇫🇮',
				'ICELAND': '🇮🇸', 'ESTONIA': '🇪🇪', 'LATVIA': '🇱🇻', 'LITHUANIA': '🇱🇹',
				// Europe - Eastern
				'RUSSIA': '🇷🇺', 'POLAND': '🇵🇱', 'CZECH REPUBLIC': '🇨🇿', 'HUNGARY': '🇭🇺',
				'ROMANIA': '🇷🇴', 'BULGARIA': '🇧🇬', 'CROATIA': '🇭🇷', 'SERBIA': '🇷🇸',
				'SLOVAKIA': '🇸🇰', 'SLOVENIA': '🇸🇮', 'BOSNIA AND HERZEGOVINA': '🇧🇦',
				'MACEDONIA': '🇲🇰', 'ALBANIA': '🇦🇱', 'MONTENEGRO': '🇲🇪', 'KOSOVO': '🇽🇰',
				'BELARUS': '🇧🇾', 'UKRAINE': '🇺🇦', 'MOLDOVA': '🇲🇩', 'GEORGIA': '🇬🇪',
				'ARMENIA': '🇦🇲', 'AZERBAIJAN': '🇦🇿',
				// Europe - Southern
				'GREECE': '🇬🇷', 'TURKEY': '🇹🇷', 'CYPRUS': '🇨🇾',
				// Middle East
				'SAUDI ARABIA': '🇸🇦', 'UNITED ARAB EMIRATES': '🇦🇪', 'UAE': '🇦🇪',
				'QATAR': '🇶🇦', 'KUWAIT': '🇰🇼', 'BAHRAIN': '🇧🇭', 'OMAN': '🇴🇲',
				'YEMEN': '🇾🇪', 'IRAQ': '🇮🇶', 'IRAN': '🇮🇷', 'ISRAEL': '🇮🇱',
				'PALESTINE': '🇵🇸', 'JORDAN': '🇯🇴', 'LEBANON': '🇱🇧', 'SYRIA': '🇸🇾',
				// Africa - North
				'EGYPT': '🇪🇬', 'LIBYA': '🇱🇾', 'TUNISIA': '🇹🇳', 'ALGERIA': '🇩🇿',
				'MOROCCO': '🇲🇦', 'SUDAN': '🇸🇩', 'SOUTH SUDAN': '🇸🇸', 'ETHIOPIA': '🇪🇹',
				// Africa - South & East
				'SOUTH AFRICA': '🇿🇦', 'KENYA': '🇰🇪', 'TANZANIA': '🇹🇿', 'UGANDA': '🇺🇬',
				'RWANDA': '🇷🇼', 'GHANA': '🇬🇭', 'NIGERIA': '🇳🇬', 'SENEGAL': '🇸🇳',
				'IVORY COAST': '🇨🇮', 'CAMEROON': '🇨🇲', 'GABON': '🇬🇦', 'CONGO': '🇨🇬',
				'ANGOLA': '🇦🇴', 'MOZAMBIQUE': '🇲🇿', 'MADAGASCAR': '🇲🇬', 'MAURITIUS': '🇲🇺',
				'SEYCHELLES': '🇸🇨', 'ZIMBABWE': '🇿🇼', 'BOTSWANA': '🇧🇼', 'NAMIBIA': '🇳🇦',
				// Other
				'KAZAKHSTAN': '🇰🇿', 'UZBEKISTAN': '🇺🇿', 'TURKMENISTAN': '🇹🇲', 'KYRGYZSTAN': '🇰🇬',
				'TAJIKISTAN': '🇹🇯'
			};
			return flags[country] || '🌐';
		}
		
		// Update all flags in dropdown after page load
		function updateAllFlags() {
			$('.phone-dropdown-item').each(function() {
				var countryName = $(this).data('country-name') || $(this).find('.phone-dropdown-item-name').text();
				var flag = getCountryFlag(countryName);
				$(this).find('.phone-dropdown-item-flag').text(flag);
			});
		}
		
		// Generate phone dropdown items for new guests
		function generatePhoneDropdownItems(guestId) {
			var html = '';
			for(var i = 0; i < country_codes.length; i++) {
				var country = country_codes[i].Country;
				var code = country_codes[i].CountryCode;
				var id = country_codes[i].CountryCodeID;
				html += '<div class="phone-dropdown-item" data-country-id="'+ id +'" data-country="'+ country.toLowerCase() +'" data-code="'+ code +'" data-country-name="'+ country +'">' +
					'<span class="phone-dropdown-item-flag">'+ getCountryFlag(country) +'</span>' +
					'<span class="phone-dropdown-item-name">'+ country +'</span>' +
					'<span class="phone-dropdown-item-code">'+ code +'</span>' +
					'</div>';
			}
			return html;
		}
		
		// Initialize phone input
		function initPhoneInput(guestId, selectedCountry) {
			var selector = $('#phone-selector-' + guestId);
			var dropdown = $('#phone-dropdown-' + guestId);
			var searchInput = $('#phone-search-' + guestId);
			var countrySelect = $('#country_code-' + guestId);
			var phoneInput = $('#mobile-' + guestId);
			var flagSpan = $('#phone-flag-' + guestId);
			var codeSpan = $('#phone-code-' + guestId);
			
			// Update flags in dropdown for this guest
			$('#phone-list-' + guestId + ' .phone-dropdown-item').each(function() {
				var countryName = $(this).data('country-name') || $(this).find('.phone-dropdown-item-name').text();
				var flag = getCountryFlag(countryName);
				$(this).find('.phone-dropdown-item-flag').text(flag);
			});
			
			// Set initial value if selectedCountry is provided
			if(selectedCountry) {
				updatePhoneDisplay(guestId, selectedCountry.Country, selectedCountry.CountryCode, selectedCountry.CountryCodeID);
			}
			
			// Toggle dropdown
			selector.on('click', function(e) {
				if(selector.hasClass('disabled')) return;
				e.stopPropagation();
				dropdown.toggleClass('show');
				if(dropdown.hasClass('show')) {
					searchInput.focus();
				}
			});
			
			// Search functionality
			searchInput.on('input', function() {
				var searchTerm = $(this).val().toLowerCase();
				$('#phone-list-' + guestId + ' .phone-dropdown-item').each(function() {
					var country = $(this).data('country') || '';
					var code = $(this).data('code') || '';
					var name = $(this).find('.phone-dropdown-item-name').text().toLowerCase();
					if(name.indexOf(searchTerm) !== -1 || code.indexOf(searchTerm) !== -1 || country.indexOf(searchTerm) !== -1) {
						$(this).show();
					} else {
						$(this).hide();
					}
				});
			});
			
			// Select country
			$(document).on('click', '#phone-list-' + guestId + ' .phone-dropdown-item', function() {
				var countryId = $(this).data('country-id');
				var country = $(this).find('.phone-dropdown-item-name').text();
				var code = $(this).data('code');
				
				updatePhoneDisplay(guestId, country, code, countryId);
				countrySelect.val(countryId).trigger('change');
				dropdown.removeClass('show');
				searchInput.val('');
				$('#phone-list-' + guestId + ' .phone-dropdown-item').show();
			});
			
			// Close dropdown when clicking outside
			$(document).on('click', function(e) {
				if(!$(e.target).closest('#phone-wrapper-' + guestId).length) {
					dropdown.removeClass('show');
				}
			});
		}
		
		// Update phone display
		function updatePhoneDisplay(guestId, country, code, countryId) {
			$('#phone-flag-' + guestId).text(getCountryFlag(country));
			$('#phone-code-' + guestId).text(code || '--');
			$('#phone-selector-' + guestId).removeClass('open');
			
			// Update selected state in dropdown
			$('#phone-list-' + guestId + ' .phone-dropdown-item').removeClass('selected');
			$('#phone-list-' + guestId + ' .phone-dropdown-item[data-country-id="' + countryId + '"]').addClass('selected');
		}
		
		// Update phone display from hidden select field
		function updatePhoneFromSelect(guestId) {
			var select = $('#country_code-' + guestId);
			var selectedOption = select.find('option:selected');
			if(selectedOption.length && selectedOption.val()) {
				var country = selectedOption.data('country') || selectedOption.text().split(' ')[0];
				var code = selectedOption.data('code') || selectedOption.text().split(' ').pop();
				var countryId = selectedOption.val();
				updatePhoneDisplay(guestId, country, code, countryId);
			} else {
				$('#phone-flag-' + guestId).text('🌐');
				$('#phone-code-' + guestId).text('--');
			}
		}
		var counter = <?php echo $counter ?>;
		var adult = <?php echo $adult ?>;
		var child = <?php echo $child ?>;
		var infant = <?php echo $infant ?>;
		var guest_list_id = -1;
		var new_guests = [];
		var deleted_guests = [];
		// Use product category country instead of booking destination
		var destination = <?php echo json_encode(isset($destination_country_name) ? strtoupper($destination_country_name) : ''); ?>;

		function Set_Required_Field(guest_list_id)
		{
			// Mobile & Email are optional for child guests (they don't have their own contact)
			var is_child = ($(`#type-${guest_list_id}`).val() == 'CHILD');

			//Basic Details
			var name = $(`#name-${guest_list_id}`).val();
			var last_name = $(`#last-name-${guest_list_id}`).val();
			var gender = $(`#gender-${guest_list_id}`).val();
			var date_of_birth = $(`#date_of_birth-${guest_list_id}`).val();
			var nationality = $(`#nationality-${guest_list_id}`).val();
			var identification_number = $(`#identification_number-${guest_list_id}`).val();
			var passport_number = $(`#passport_number-${guest_list_id}`).val();
			var country_code = $(`#country_code-${guest_list_id}`).val();
			var mobile = $(`#mobile-${guest_list_id}`).val();
			var email = $(`#email-${guest_list_id}`).val();

			//Travel Insurance
			var employment = $(`#employment-${guest_list_id}`).val();
			var address = $(`#address-${guest_list_id}`).val() || '';
			var postcode = $(`#postcode-${guest_list_id}`).val() || '';
			var city = $(`#city-${guest_list_id}`).val() || '';
			var state = $(`#state-${guest_list_id}`).val() || '';
			var country = $(`#country-${guest_list_id}`).val() || '';

			if(name != '' || last_name != '' || gender != '' || date_of_birth != '' || identification_number != '' || passport_number != '' || mobile != '' || email != '' || employment != '' || address != '' || postcode != '' || city != '' || state != '' || country != '') {
				$(`#name_label-${guest_list_id}`).html('First Name <span style="color:red;">*</span>');
				$(`#name-${guest_list_id}`).prop('required', 'true');
				$(`#last_name_label-${guest_list_id}`).html('Last Name <span style="color:red;">*</span>');
				$(`#last-name-${guest_list_id}`).prop('required', 'true');
				$(`#gender_label-${guest_list_id}`).html('Gender <span style="color:red;">*</span>');
				$(`#gender-${guest_list_id}`).prop('required', 'true');
				$(`#date_of_birth_label-${guest_list_id}`).html('Date Of Birth <span style="color:red;">*</span>');
				$(`#date_of_birth-${guest_list_id}`).prop('required', 'true');
				if(is_child) {
					// Child: contact & email stay optional
					$(`#email_label-${guest_list_id}`).html('Email');
					$(`#email-${guest_list_id}`).removeAttr('required');
					$(`#country_code_label-${guest_list_id}`).html('Country Code');
					$(`#country_code-${guest_list_id}`).removeAttr('required');
					$(`#mobile_label-${guest_list_id}`).html('Mobile');
					$(`#mobile-${guest_list_id}`).removeAttr('required');
				} else {
					$(`#email_label-${guest_list_id}`).html('Email <span style="color:red;">*</span>');
					$(`#email-${guest_list_id}`).prop('required', 'true');
					$(`#country_code_label-${guest_list_id}`).html('Country Code <span style="color:red;">*</span>');
					$(`#country_code-${guest_list_id}`).prop('required', 'true');
					$(`#mobile_label-${guest_list_id}`).html('Mobile <span style="color:red;">*</span>');
					$(`#mobile-${guest_list_id}`).prop('required', 'true');
				}

				//Nationality and Passport validation
				if(nationality != null) {
					var nationality_text = $(`#nationality-${guest_list_id} option:selected`).text().toUpperCase();
					var destination_upper = (destination || '').toUpperCase();
					var is_malaysian = (nationality_text == 'MALAYSIA');
					var passport_container = $(`#passport_fields-${guest_list_id}`);

					if(is_malaysian) {
						// Malaysian: show identification number as required
						$(`#identification_number_label-${guest_list_id}`).html('Identification Number <span style="color:red;">*</span>');
						$(`#identification_number-${guest_list_id}`).prop('required', 'true');

						// Check destination for Malaysians
						// If destination is empty or Malaysia, don't require passport fields
						if(!destination_upper || destination_upper == '' || destination_upper == 'MALAYSIA') {
							// Malaysian traveling within Malaysia or destination not set - hide passport fields
							passport_container.hide();
							
							// Remove required from all passport fields
							$(`#passport_number_label-${guest_list_id}`).html('Passport Number');
							$(`#passport_number-${guest_list_id}`).removeAttr('required').val('');
							$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date');
							$(`#passport_issue_date-${guest_list_id}`).removeAttr('required').val('');
							$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date');
							$(`#passport_expiry_date-${guest_list_id}`).removeAttr('required').val('');
							$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy');
							$(`#passport_copy-${guest_list_id}`).removeAttr('required');
							// Clear file input
							$(`#passport_copy-${guest_list_id}`).val('');
						} else {
							// Malaysian traveling outside Malaysia - show and require passport fields
							passport_container.show();
							
							// Set all passport fields as required
							$(`#passport_number_label-${guest_list_id}`).html('Passport Number <span style="color:red;">*</span>');
							$(`#passport_number-${guest_list_id}`).prop('required', 'true');
							$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date <span style="color:red;">*</span>');
							$(`#passport_issue_date-${guest_list_id}`).prop('required', 'true');
							$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date <span style="color:red;">*</span>');
							$(`#passport_expiry_date-${guest_list_id}`).prop('required', 'true');
							$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy <span style="color:red;">*</span>');
							$(`#passport_copy-${guest_list_id}`).prop('required', 'true');
						}
					} else {
						// Non-Malaysian - show passport fields
						passport_container.show();

						// Passport Number is always required for Non-Malaysian
						$(`#passport_number_label-${guest_list_id}`).html('Passport Number <span style="color:red;">*</span>');
						$(`#passport_number-${guest_list_id}`).prop('required', 'true');

						if(destination_upper == 'MALAYSIA') {
							// Non-Malaysian travelling to Malaysia → issue date / expiry date / copy NOT required
							$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date');
							$(`#passport_issue_date-${guest_list_id}`).removeAttr('required');
							$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date');
							$(`#passport_expiry_date-${guest_list_id}`).removeAttr('required');
							$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy');
							$(`#passport_copy-${guest_list_id}`).removeAttr('required');
						} else {
							// Non-Malaysian travelling overseas (not Malaysia) → all details required
							$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date <span style="color:red;">*</span>');
							$(`#passport_issue_date-${guest_list_id}`).prop('required', 'true');
							$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date <span style="color:red;">*</span>');
							$(`#passport_expiry_date-${guest_list_id}`).prop('required', 'true');
							$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy <span style="color:red;">*</span>');
							$(`#passport_copy-${guest_list_id}`).prop('required', 'true');
						}

						// Remove identification number requirement for non-Malaysians
						$(`#identification_number_label-${guest_list_id}`).html('Identification Number');
						$(`#identification_number-${guest_list_id}`).removeAttr('required');
					}
				} else {
					// No nationality selected - hide passport fields by default
					var passport_container = $(`#passport_fields-${guest_list_id}`);
					if(passport_container.length) {
						passport_container.hide();
					}
					// Remove required from passport fields
					$(`#passport_number_label-${guest_list_id}`).html('Passport Number');
					$(`#passport_number-${guest_list_id}`).removeAttr('required');
					$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date');
					$(`#passport_issue_date-${guest_list_id}`).removeAttr('required');
					$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date');
					$(`#passport_expiry_date-${guest_list_id}`).removeAttr('required');
					$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy');
					$(`#passport_copy-${guest_list_id}`).removeAttr('required');
				}

				//Travel Insurance
				<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
					$(`#employment_label-${guest_list_id}`).html('Employment <span style="color:red;">*</span>');
					$(`#employment-${guest_list_id}`).prop('required', 'true');
					$(`#address_label-${guest_list_id}`).html('Address <span style="color:red;">*</span>');
					$(`#address-${guest_list_id}`).prop('required', 'true');
					$(`#postcode_label-${guest_list_id}`).html('Postcode <span style="color:red;">*</span>');
					$(`#postcode-${guest_list_id}`).prop('required', 'true');
					$(`#city_label-${guest_list_id}`).html('City <span style="color:red;">*</span>');
					$(`#city-${guest_list_id}`).prop('required', 'true');
					$(`#state_label-${guest_list_id}`).html('State <span style="color:red;">*</span>');
					$(`#state-${guest_list_id}`).prop('required', 'true');
					$(`#country_label-${guest_list_id}`).html('Country <span style="color:red;">*</span>');
					$(`#country-${guest_list_id}`).prop('required', 'true');
				<?php } ?>
			} else {
				$(`#name_label-${guest_list_id}`).html('First Name');
				$(`#name-${guest_list_id}`).removeAttr('required');
				$(`#last_name_label-${guest_list_id}`).html('Last Name');
				$(`#last-name-${guest_list_id}`).removeAttr('required');
				$(`#gender_label-${guest_list_id}`).html('Gender');
				$(`#gender-${guest_list_id}`).removeAttr('required');
				$(`#date_of_birth_label-${guest_list_id}`).html('Date Of Birth');
				$(`#date_of_birth-${guest_list_id}`).removeAttr('required');
				$(`#email_label-${guest_list_id}`).html('Email');
				$(`#email-${guest_list_id}`).removeAttr('required');
				$(`#country_code_label-${guest_list_id}`).html('Country Code');
				$(`#country_code-${guest_list_id}`).removeAttr('required');
				$(`#mobile_label-${guest_list_id}`).html('Mobile');
				$(`#mobile-${guest_list_id}`).removeAttr('required');
				
				// Clear passport and identification number requirements when form is cleared
				var passport_container = $(`#passport_fields-${guest_list_id}`);
				if(passport_container.length) {
					passport_container.hide(); // Hide by default when form is cleared
				}
				$(`#passport_number_label-${guest_list_id}`).html('Passport Number');
				$(`#passport_number-${guest_list_id}`).removeAttr('required');
				$(`#passport_issue_date_label-${guest_list_id}`).html('Passport Issue Date');
				$(`#passport_issue_date-${guest_list_id}`).removeAttr('required');
				$(`#passport_expiry_date_label-${guest_list_id}`).html('Passport Expiry Date');
				$(`#passport_expiry_date-${guest_list_id}`).removeAttr('required');
				$(`#passport_copy_label-${guest_list_id}`).html('Passport Copy');
				$(`#passport_copy-${guest_list_id}`).removeAttr('required');
				$(`#identification_number_label-${guest_list_id}`).html('Identification Number');
				$(`#identification_number-${guest_list_id}`).removeAttr('required');

				//Travel Insurance
				<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
					$(`#employment_label-${guest_list_id}`).html('Employment');
					$(`#employment-${guest_list_id}`).removeAttr('required');
					$(`#address_label-${guest_list_id}`).html('Address');
					$(`#address-${guest_list_id}`).removeAttr('required');
					$(`#postcode_label-${guest_list_id}`).html('Postcode');
					$(`#postcode-${guest_list_id}`).removeAttr('required');
					$(`#city_label-${guest_list_id}`).html('City');
					$(`#city-${guest_list_id}`).removeAttr('required');
					$(`#state_label-${guest_list_id}`).html('State');
					$(`#state-${guest_list_id}`).removeAttr('required');
					$(`#country_label-${guest_list_id}`).html('Country');
					$(`#country-${guest_list_id}`).removeAttr('required');
				<?php } ?>
			}
		}

		function Delete_Guest(guest_list_id) {
			if(guest_list_id > 0) {
				deleted_guests.push(guest_list_id);
				$('input[name="deleted_guests"]').val(deleted_guests);
			} else {
				new_guests = new_guests.filter(function(value) {
					return value != guest_list_id;
				});
				$('input[name="new_guests"]').val(new_guests);
			}
			$('input[name="guests[]"]').filter(function() { return this.value == guest_list_id; }).remove();
			$(`#guest-${guest_list_id}`).remove();
		}

		// Read a select's actually-chosen value, ignoring the disabled placeholder option.
		// Some browsers (notably mobile WebKit) leave .val() pointing at the placeholder
		// even when a real option is the displayed/selected one.
		function selectedOptionValue(sel) {
			var $opt = $(sel).find('option:selected').not(':disabled');
			return $opt.length ? $opt.val() : '';
		}

		$('#form').on('submit.guestValidation', function(event) {
				event.preventDefault();
				const swalWithBootstrapButtons = Swal.mixin({
					customClass: {
						confirmButton: 'btn btn-light-success m-2',
						cancelButton: 'btn btn-danger m-2'
					},
					buttonsStyling: true
				});
				$.ajax({
					url: '<?php echo base_url('Guest_List/Populate_Form_Data') ?>',
					type: 'post',
					data: { booking_id: <?php echo $guest_lists[0]->BookingID; ?> },
					dataType: 'json',
					success: function(array) { 
						if(array[0].LockStatus != '<?php echo $guest_lists[0]->LockStatus ?>' || array[0].TravelInsuranceStatus != '<?php echo $guest_lists[0]->TravelInsuranceStatus ?>') {
							Display_Message('<?php echo base_url('assets/image/sweetalert.jpg') ?>', 'Data Has Been Changed, Page Will Refresh', window.location.href);
							return;
						}
						$.each(array, function(key, value) {
                            if (document.getElementById('import-replaced-' + value.GuestListID)) return;
							if(value.Guest != null && $(`#name-${value.GuestListID}`).val() == '') {
								$(`#name-${value.GuestListID}`).val(value.Guest);
							}
							if(value.GuestLastName != null && $(`#last-name-${value.GuestListID}`).val() == '') {
								$(`#last-name-${value.GuestListID}`).val(value.GuestLastName);
							}
							if(value.Gender != null && $(`#gender-${value.GuestListID}`).val() == '') {
								$(`#gender-${value.GuestListID}`).val(value.Gender).change();
							}
							if(value.DateOfBirth != null && $(`#date_of_birth-${value.GuestListID}`).val() == '') {
								$(`#date_of_birth-${value.GuestListID}`).val(value.DateOfBirth);
							}
							if(value.Nationality != null && $(`#nationality-${value.GuestListID}`).val() == '') {
								$(`#nationality-${value.GuestListID}`).val(value.Nationality).change();
							}
							if(value.IdentificationNumber != null && $(`#identification_number-${value.GuestListID}`).val() == '') {
								$(`#identification_number-${value.GuestListID}`).val(value.IdentificationNumber);
							}
							if(value.PassportNumber != null && $(`#passport_number-${value.GuestListID}`).val() == '') {
								$(`#passport_number-${value.GuestListID}`).val(value.PassportNumber);
							}
							if(value.GuestCountryCode != null && $(`#country_code-${value.GuestListID}`).val() == '') {
								$(`#country_code-${value.GuestListID}`).val(value.GuestCountryCode).change();
								// Update phone input display
								var selectedOption = $(`#country_code-${value.GuestListID} option:selected`);
								if(selectedOption.length && selectedOption.val()) {
									var country = selectedOption.data('country') || selectedOption.text().split(' ')[0];
									var code = selectedOption.data('code') || selectedOption.text().split(' ').pop();
									updatePhoneDisplay(value.GuestListID, country, code, value.GuestCountryCode);
								}
							}
							if(value.GuestMobile != null && $(`#mobile-${value.GuestListID}`).val() == '') {
								$(`#mobile-${value.GuestListID}`).val(value.GuestMobile);
							}
							if(value.Email != null && $(`#email-${value.GuestListID}`).val() == '') {
								$(`#email-${value.GuestListID}`).val(value.Email);
							}
							if(value.Employment != null && $(`#employment-${value.GuestListID}`).val() == '') {
								$(`#employment-${value.GuestListID}`).val(value.Employment);
							}
							if(value.Address != null && $(`#address-${value.GuestListID}`).val() == '') {
								$(`#address-${value.GuestListID}`).val(value.Address);
							}
							if(value.Postcode != null && $(`#postcode-${value.GuestListID}`).val() == '') {
								$(`#postcode-${value.GuestListID}`).val(value.Postcode);
							}
							if(value.City != null && $(`#city-${value.GuestListID}`).val() == '') {
								$(`#city-${value.GuestListID}`).val(value.City);
							}
							if(value.State != null && $(`#state-${value.GuestListID}`).val() == '') {
								$(`#state-${value.GuestListID}`).val(value.State);
							}
							if(value.Country != null && $(`#country-${value.GuestListID}`).val() == '') {
								$(`#country-${value.GuestListID}`).val(value.Country).change();
							}
						});

						// Validate every submitted guest, including blank cards.
						var validation_errors = [];
						var guest_counter = 1;

						// Validate existing guests
						$('input[name="guests[]"]').each(function() {
							var gid = $(this).val();
							if ($(`#guest-${gid}`).length == 0) return; // skip deleted existing guests
							var name = $.trim($(`#name-${gid}`).val() || "");
							var last_name = $.trim($(`#last-name-${gid}`).val() || "");
							var gender = selectedOptionValue(`#gender-${gid}`);
							var dob = $.trim($(`#date_of_birth-${gid}`).val() || "");
							var email = $.trim($(`#email-${gid}`).val() || "");
							var country_code = $(`#country_code-${gid}`).val();
							var mobile = $.trim($(`#mobile-${gid}`).val() || "");
							var identification_number = $.trim($(`#identification_number-${gid}`).val() || "");
							var nationality_text = $(`#nationality-${gid} option:selected`).text().toUpperCase();
							// Contact (Email/Mobile/Country Code) is optional for child guests
							var is_child = ($(`#type-${gid}`).val() == 'CHILD');

							{
								var missing = [];
								if (name == '') missing.push('First Name');
								if (last_name == '') missing.push('Last Name');
								if (gender == '' || gender == null) missing.push('Gender');
								if (dob == '') missing.push('Date Of Birth');
								if (!is_child) {
									if (email == '') missing.push('Email');
									if (country_code == '' || country_code == null) missing.push('Country Code');
									if (mobile == '') missing.push('Mobile');
								}
								if (nationality_text == 'MALAYSIA' && (identification_number == '' || identification_number == null)) missing.push('Identification Number');
								<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
								if ($(`#employment-${gid}`).val() == '') missing.push('Employment');
								// Address/Postcode/City/State/Country required for all pax (same as first pax)
								if ($(`#address-${gid}`).val() == '') missing.push('Address');
								if ($(`#postcode-${gid}`).val() == '') missing.push('Postcode');
								if ($(`#city-${gid}`).val() == '') missing.push('City');
								if ($(`#state-${gid}`).val() == '') missing.push('State');
								if (selectedOptionValue(`#country-${gid}`) == '') missing.push('Country');
								<?php } ?>

								$(`#guest-${gid}`).find(':input[required]').each(function() {
									if (this.type === 'file' && $(this).closest('.card').find('input[name^="existing_passport_copies["], input[name^="new_passport_copies["]').filter(function() { return $.trim(this.value) !== ''; }).length) return;
									if ($.trim($(this).val() || '') === '') {
										var label = $(this).closest('.form-group, .col-md-6').find('label').first().text().replace(/\*/g, '').trim();
										if (label && missing.indexOf(label) === -1) missing.push(label);
									}
								});

								if (missing.length > 0) {
									validation_errors.push('Guest ' + guest_counter + ': ' + missing.join(', '));
								}
							}
							guest_counter++;
						});

						// Validate new guests
						$.each(new_guests, function(index, gid) {
							if ($(`#guest-${gid}`).length == 0) return; // skip deleted new guests
							var name = $.trim($(`#name-${gid}`).val() || "");
							var last_name = $.trim($(`#last-name-${gid}`).val() || "");
							var gender = selectedOptionValue(`#gender-${gid}`);
							var dob = $.trim($(`#date_of_birth-${gid}`).val() || "");
							var email = $.trim($(`#email-${gid}`).val() || "");
							var country_code = $(`#country_code-${gid}`).val();
							var mobile = $.trim($(`#mobile-${gid}`).val() || "");
							var identification_number = $.trim($(`#identification_number-${gid}`).val() || "");
							var nationality_text = $(`#nationality-${gid} option:selected`).text().toUpperCase();
							// Contact (Email/Mobile/Country Code) is optional for child guests
							var is_child = ($(`#type-${gid}`).val() == 'CHILD');

							{
								var missing = [];
								if (name == '') missing.push('First Name');
								if (last_name == '') missing.push('Last Name');
								if (gender == '' || gender == null) missing.push('Gender');
								if (dob == '') missing.push('Date Of Birth');
								if (!is_child) {
									if (email == '') missing.push('Email');
									if (country_code == '' || country_code == null) missing.push('Country Code');
									if (mobile == '') missing.push('Mobile');
								}
								if (nationality_text == 'MALAYSIA' && (identification_number == '' || identification_number == null)) missing.push('Identification Number');
								<?php if($guest_lists[0]->TravelInsuranceStatus == 'Y') { ?>
								if ($(`#employment-${gid}`).val() == '') missing.push('Employment');
								// Address/Postcode/City/State/Country required for all pax (same as first pax)
								if ($(`#address-${gid}`).val() == '') missing.push('Address');
								if ($(`#postcode-${gid}`).val() == '') missing.push('Postcode');
								if ($(`#city-${gid}`).val() == '') missing.push('City');
								if ($(`#state-${gid}`).val() == '') missing.push('State');
								if (selectedOptionValue(`#country-${gid}`) == '') missing.push('Country');
								<?php } ?>

								$(`#guest-${gid}`).find(':input[required]').each(function() {
									if (this.type === 'file' && $(this).closest('.card').find('input[name^="existing_passport_copies["], input[name^="new_passport_copies["]').filter(function() { return $.trim(this.value) !== ''; }).length) return;
									if ($.trim($(this).val() || '') === '') {
										var label = $(this).closest('.form-group, .col-md-6').find('label').first().text().replace(/\*/g, '').trim();
										if (label && missing.indexOf(label) === -1) missing.push(label);
									}
								});

								if (missing.length > 0) {
									validation_errors.push('Guest ' + guest_counter + ': ' + missing.join(', '));
								}
							}
							guest_counter++;
						});

						if (validation_errors.length > 0) {
							Swal.fire({
								width: 550,
								background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
								icon: 'error',
								title: 'Please complete all required fields',
								html: validation_errors.join('<br>'),
								showConfirmButton: true
							});
							return;
						}

						swalWithBootstrapButtons.fire({
							width: 550,
							background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
							icon: 'warning',
							title: 'Update Guest List Information ?',
							confirmButtonText: 'Confirm',
							cancelButtonText: 'Cancel',
							showCancelButton: true
						}).then((action) => {
							if(action.isConfirmed) {
								if (typeof releaseLock === 'function') releaseLock();
								HTMLFormElement.prototype.submit.call(document.getElementById('form'));
							}
						});
					},
					error: function() {
						Display_Message('<?php echo base_url('assets/image/sweetalert.jpg') ?>', 'Guest List Could Not Be Updated', null);
					}
				});
		});
		
		<?php if($guest_lists[0]->LockStatus == 'N') { ?>
			// ============================================
			// Guest List Locking System (Heartbeat-based)
			// ============================================
			var guestListHash = '<?php echo $this->input->get('gl'); ?>';
			var lockToken = null;
			var heartbeatInterval = null;
			var heartbeatIntervalMs = <?php echo $this->config->item('guest_list_heartbeat_interval') * 1000; ?>;
			var isLockGranted = false;
			var heartbeatPaused = false;
			var serverExpiresAt = null; // Server expiration time
			var extensionUsed = false; // Track if extension was used
			var timerInterval = null;
			var timerInitialized = false; // Track if timer has been started

			// Generate or retrieve lock token from sessionStorage
			function getLockToken() {
				var storageKey = 'guest_list_lock_token_' + guestListHash;
				lockToken = sessionStorage.getItem(storageKey);
				if (!lockToken) {
					// Generate UUID v4
					lockToken = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
						var r = Math.random() * 16 | 0;
						var v = c == 'x' ? r : (r & 0x3 | 0x8);
						return v.toString(16);
					});
					sessionStorage.setItem(storageKey, lockToken);
				}
				return lockToken;
			}

			// Acquire lock on page load
			function acquireLock() {
				var token = getLockToken();
				$.ajax({
					url: '<?php echo base_url('GuestListLock/acquire'); ?>',
					type: 'POST',
					data: {
						guest_list_hash: guestListHash,
						lock_token: token
					},
					dataType: 'json',
					success: function(response) {
						if (response.status === 'granted') {
							isLockGranted = true;
							serverExpiresAt = response.expires_at || null;
							extensionUsed = response.extension_used || false;
							console.log('Lock acquired:', {expires_at: serverExpiresAt, extension_used: extensionUsed});
							enableForm();
							startHeartbeat();
							startTimer(); // Start countdown timer
						} else if (response.status === 'locked') {
							isLockGranted = false;
							disableForm();
							showLockMessage(response.expires_at);
						}
					},
					error: function(xhr) {
						if (xhr.status === 423) {
							// Locked by another user
							var response = JSON.parse(xhr.responseText);
							isLockGranted = false;
							disableForm();
							showLockMessage(response.expires_at);
						} else {
							console.error('Failed to acquire lock:', xhr);
							// On error, allow editing but warn user
							isLockGranted = true;
							// Set fallback expiration
							var fallbackExpiration = new Date(Date.now() + 10 * 60 * 1000);
							serverExpiresAt = fallbackExpiration.getFullYear() + '-' + 
								String(fallbackExpiration.getMonth() + 1).padStart(2, '0') + '-' + 
								String(fallbackExpiration.getDate()).padStart(2, '0') + ' ' + 
								String(fallbackExpiration.getHours()).padStart(2, '0') + ':' + 
								String(fallbackExpiration.getMinutes()).padStart(2, '0') + ':' + 
								String(fallbackExpiration.getSeconds()).padStart(2, '0');
							enableForm();
							startHeartbeat();
							startTimer(); // Start timer with fallback
						}
					}
				});
			}

			// Start heartbeat timer
			function startHeartbeat() {
				if (heartbeatInterval) {
					clearInterval(heartbeatInterval);
				}

				heartbeatInterval = setInterval(function() {
					if (!heartbeatPaused && isLockGranted) {
						sendHeartbeat();
					}
				}, heartbeatIntervalMs);

				// Send initial heartbeat
				sendHeartbeat();
			}

			// Send heartbeat to server
			function sendHeartbeat() {
				if (!isLockGranted || !lockToken) return;

				$.ajax({
					url: '<?php echo base_url('GuestListLock/heartbeat'); ?>',
					type: 'POST',
					data: {
						guest_list_hash: guestListHash,
						lock_token: lockToken
					},
					dataType: 'json',
					success: function(response) {
						if (response.status === 'ok') {
							// Lock is alive - update expiration if server sent it
							if (response.expires_at) {
								serverExpiresAt = response.expires_at;
							}
						}
					},
					error: function(xhr) {
						if (xhr.status === 403 || xhr.status === 404) {
							// Lost ownership or lock deleted
							console.warn('Lost lock ownership');
							isLockGranted = false;
							disableForm();
							showLockMessage();
						}
					}
				});
			}

			// Release lock
			function releaseLock(callback) {
				if (!lockToken) {
					if (callback) callback();
					return;
				}

				$.ajax({
					url: '<?php echo base_url('GuestListLock/release'); ?>',
					type: 'POST',
					data: {
						guest_list_hash: guestListHash,
						lock_token: lockToken
					},
					async: false, // Synchronous for page unload
					success: function(response) {
						console.log('Lock released:', response);
						if (callback) callback();
					},
					error: function(xhr) {
						console.warn('Failed to release lock:', xhr);
						if (callback) callback(); // Continue even if release fails
					}
				});
			}

            // Imports only populate this form; existing save/validation remains authoritative.
            var importBusy = false;
            var importFields = {
                first_name: 'name', last_name: 'last-name', gender: 'gender', date_of_birth: 'date_of_birth',
                nationality: 'nationality', identification_number: 'identification_number', passport_number: 'passport_number',
                passport_issue_date: 'passport_issue_date', passport_expiry_date: 'passport_expiry_date',
                mobile: 'mobile', phone_country: 'country_code', email: 'email', address: 'address',
                postcode: 'postcode', city: 'city', state: 'state', country: 'country', employment: 'employment'
            };
            function importSlots() {
                return $('input[name="guests[]"]').map(function(i) {
                    var id = this.value;
                    return {id: id, label: 'Guest ' + (i + 1) + ' (' + $('#type-' + id).val() + ') ' +
                        ($('#name-' + id).val() || '') + ' ' + ($('#last-name-' + id).val() || ''),
                        empty: !$.trim($('#name-' + id).val()) && !$.trim($('#last-name-' + id).val())};
                }).get();
            }
            async function requestImport(file) {
                if (!isLockGranted) throw new Error('Your editing session expired. Reload before importing.');
                var data = new FormData(); data.append('import_file', file); data.append('lock_token', lockToken || '');
                <?php if ($this->config->item('csrf_protection')) : ?>
                data.append(<?php echo json_encode($this->security->get_csrf_token_name()); ?>, <?php echo json_encode($this->security->get_csrf_hash()); ?>);
                <?php endif; ?>
                try {
                    return await $.ajax({url: <?php echo json_encode(base_url('Guest_List/import_preview?gl=') . rawurlencode($this->input->get('gl'))); ?>,
                        type: 'POST', data: data, processData: false, contentType: false, dataType: 'json', timeout: 100000});
                } catch (xhr) { throw new Error(xhr.responseJSON && xhr.responseJSON.message || 'Import request failed. Check your connection and upload size.'); }
            }
            $('#guest-import-read').on('click', async function() {
                if (importBusy) return;
                var file = document.getElementById('guest-import-file-1').files[0];
                if (!file) { $('#guest-import-status').text('Choose an Excel workbook first.'); return; }
                if (file.size > 20 * 1024 * 1024 || !/\.xlsx$/i.test(file.name)) { $('#guest-import-status').text('Use an XLSX workbook, up to 20 MB.'); return; }
                if (!isLockGranted) { $('#guest-import-status').text('Wait for the editing lock, or reload if your session expired.'); return; }
                importBusy = true;
                $('#guest-import-read, .guest-import-file').prop('disabled', true);
                $('#guest-import-errors').empty();
                $('#guest-import-status').text('Reading ' + file.name + '…');
                try {
                    var result = await requestImport(file);
                    await replaceImportedGuestList(result.rows || []);
                } catch (error) {
                    $('#guest-import-status').text('Import failed. The guest list has not been replaced.');
                    $('#guest-import-errors').text(error.message);
                } finally {
                    importBusy = false;
                    $('#guest-import-read, .guest-import-file').prop('disabled', !isLockGranted);
                }
            });
            function clearImportedGuestSlot(id) {
                var card = document.getElementById('guest-' + id);
                if (!card) return;
                card.dataset.importGeneration = String(Number(card.dataset.importGeneration || 0) + 1);
                card.querySelectorAll('input[name], select[name], textarea[name]').forEach(function(input) {
                    if (input.name === 'guests[]' || input.classList.contains('room-assignment-readonly')) return;
                    if (input.tagName === 'SELECT') {
                        var blank = Array.from(input.options).find(function(option) { return option.value === ''; });
                        if (!blank) { blank = document.createElement('option'); blank.value = ''; blank.text = '--SELECT--'; input.insertBefore(blank, input.firstChild); }
                        blank.disabled = false;
                    }
                    if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
                    else input.value = '';
                    if ($(input).data('datepicker')) $(input).datepicker('update', '');
                });
                $(card).find('.custom-file-label').text('Choose file');
                $(card).find('[onclick^="viewPassportCopy("]').remove();
                var marker = document.getElementById('import-replaced-' + id);
                if (!marker) {
                    marker = document.createElement('input'); marker.type = 'hidden';
                    marker.id = 'import-replaced-' + id; marker.name = 'import_replaced_guests[' + id + ']';
                    document.getElementById('form').appendChild(marker);
                }
                marker.value = '1';
            }
            async function replaceImportedGuestList(rows) {
                var slots = importSlots();
                if (!isLockGranted) { $('#guest-import-status').text('Your editing session expired. Reload before importing.'); return; }
                if (autoSaveInFlight) { $('#guest-import-status').text('A save is in progress. Try importing again when it finishes.'); return; }
                if (!rows.length) { $('#guest-import-status').text('The workbook contains no guests.'); return; }
                if (rows.length > slots.length) { $('#guest-import-status').text('Increase the booking guest count before importing the full list. No guests have been changed.'); return; }
                if (!window.confirm('Replace the entire guest list with ' + rows.length + ' guest(s) from this Excel file?\n\nAll existing guest details, including passport photos, will be replaced. Omitted guests and blank fields will be cleared. Please ensure the Excel includes every guest with their latest information.')) {
                    $('#guest-import-status').text('Import cancelled. The guest list has not been changed.');
                    return;
                }
                if (!isLockGranted || autoSaveInFlight) { $('#guest-import-status').text('Your editing session changed. Try importing again.'); return; }
                var selections = rows.map(function(row, i) { return {id: slots[i].id, fields: Object.assign({}, row.fields)}; });
                var unknown = [];
                importSlots().forEach(function(slot) { clearImportedGuestSlot(slot.id); Set_Required_Field(slot.id); });
                selections.forEach(function(row) {
                    if (!row.fields.phone_country) row.fields.phone_country = '+60';
                    Object.keys(importFields).forEach(function(field) {
                        var input = document.getElementById(importFields[field] + '-' + row.id), value = row.fields[field];
                        if (!input || !value || input.disabled) return;
                        if (input.tagName === 'SELECT') {
                            var option = Array.from(input.options).find(function(o) { return !o.disabled && (o.text.trim().toUpperCase() === value.toUpperCase() || (o.getAttribute('data-country') || '').toUpperCase() === value.toUpperCase() || (field === 'phone_country' && String(o.getAttribute('data-code') || '').replace(/^\+/, '') === value.replace(/^\+/, '')) || o.value === value); });
                            if (!option) { unknown.push(field + ': ' + value); return; }
                            value = option.value;
                        }
                        $(input).val(value);
                        if (field.indexOf('date') !== -1 && $(input).data('datepicker')) $(input).datepicker('update', value);
                    });
                    Set_Required_Field(row.id); updatePhoneFromSelect(row.id);
                });
                $('#guest-import-status').text('Saving imported guest list…');
                await new Promise(function(resolve) {
                    performAutoSave(function(saved) {
                        $('#guest-import-status').text(saved
                            ? selections.length + ' guest(s) imported and saved. Omitted guests were cleared. Complete missing information and upload passport photos manually in the guest list.' + (unknown.length ? ' Unmatched selections (enter manually): ' + unknown.join('; ') : '')
                            : 'The imported list is in the form but could not be saved. Keep this page open and import the Excel again once your editing session and connection are active.');
                        resolve();
                    });
                });
            }


			// ============================================
			// Auto-save on timeout
			// ============================================
			// Saves whatever the user has typed so far into the real guest_list
			// rows without the "all required" validation that gates normal submit.
			// Called when the timer hits 0 or the user declines the extension.
			// Runs best-effort: onDone is always invoked so the caller's release
			// + reload flow still runs even if the save fails.
			var autoSaveInFlight = false;
			function performAutoSave(onDone) {
				if (autoSaveInFlight) {
					if (onDone) onDone(false);
					return;
				}
				autoSaveInFlight = true;

				// $('#form').serialize() skips file inputs automatically — passport
				// files are uploaded on change via uploadSinglePassport() and their
				// filenames live in the existing_passport_copies / new_passport_copies
				// hidden inputs, so they travel with the serialized payload.
				// Append the lock identity so the server can reject an auto-save
				// from a stale/expired session (prevents wiping saved guest data).
				var payload = $('#form').serialize()
					+ '&lock_token=' + encodeURIComponent(lockToken || '')
					+ '&guest_list_hash=' + encodeURIComponent(guestListHash || '');

				var saved = false;
				$.ajax({
					url: '<?php echo base_url('Guest_List/auto_save'); ?>',
					type: 'POST',
					data: payload,
					dataType: 'json',
					timeout: 15000,
                    success: function(response) { saved = response && response.status === 'ok'; },
					complete: function() {
						autoSaveInFlight = false;
						if (onDone) onDone(saved);
					}
				});
			}

			// Upload a passport file immediately when the user picks it, so it's
			// preserved even if they never hit submit and the timer runs out.
			function uploadSinglePassport(fileInput) {
				var $input = $(fileInput);
				if (!fileInput.files || fileInput.files.length === 0) return;

				var uploadCard = fileInput.closest('[id^="guest-"]');
                var uploadGeneration = uploadCard ? uploadCard.dataset.importGeneration || '0' : '0';
				var file = fileInput.files[0];
				var isNew = $input.attr('name') === 'new_passport_copies[]';
				var slot;

				if (isNew) {
					// Position among sibling new_passport_copies inputs
					var newInputs = $('input[type="file"][name="new_passport_copies[]"]');
					var idx = newInputs.index(fileInput);
					slot = 'new:' + idx;
				} else {
					var guestId = $input.data('guest-id');
					if (!guestId) return;
					slot = 'existing:' + guestId;
				}

				var fd = new FormData();
				fd.append('passport_copy', file);
				fd.append('slot', slot);

				var $label = $input.siblings('.custom-file-label');
				var originalLabel = $label.text();
				$label.text('Uploading…');

				$.ajax({
					url: '<?php echo base_url('Guest_List/upload_passport_single'); ?>',
					type: 'POST',
					data: fd,
					processData: false,
					contentType: false,
					dataType: 'json',
					success: function(response) {
                        if (uploadCard && (uploadCard.dataset.importGeneration || '0') !== uploadGeneration) return;
						if (response && response.status === 'ok' && response.filename) {
							// Stash the returned path in the parallel hidden input so
							// both auto_save and normal submit see it.
							// Existing guests' hidden input is keyed by GuestListID
							// (existing_passport_copies[<id>]) so the server resolves
							// passports by guest, not position. New-guest rows have no id
							// yet, so they stay positional (new_passport_copies[]).
							var guestId = $input.data('guest-id');
							var hiddenName = isNew ? 'new_passport_copies[]' : ('existing_passport_copies[' + guestId + ']');
							// Scope the lookup to the passport-copy column (.col-md-6),
							// which is where the view pre-renders exactly ONE
							// existing_passport_copies[] hidden input per guest (it sits
							// as a sibling of the .d-flex wrapper, NOT inside it). We must
							// UPDATE that pre-rendered input in place — if we searched the
							// narrower .custom-file/.d-flex wrapper it would never be found,
							// and the fallback below would append a DUPLICATE hidden input,
							// adding an extra element to the existing_passport_copies[]
							// array. That desyncs it from guests[] and makes the server's
							// index-aligned merge loop wipe passports on save.
							var $col = $input.closest('.col-md-6');
							if ($col.length === 0) $col = $input.closest('.custom-file').parent();
							var $hidden = $col.find('input[type="hidden"][name="' + hiddenName + '"]');
							if ($hidden.length === 0) {
								// No pre-rendered hidden (e.g. a new-guest row) — create a
								// single one in this guest's column.
								$hidden = $('<input type="hidden" name="' + hiddenName + '">').appendTo($col);
							}
							$hidden.val(response.filename);
							$label.text('File uploaded');
						} else {
							$label.text(originalLabel);
							console.warn('Passport upload failed:', response);
						}
					},
					error: function(xhr) {
                        if (uploadCard && (uploadCard.dataset.importGeneration || '0') !== uploadGeneration) return;
						$label.text(originalLabel);
						console.warn('Passport upload error:', xhr);
					}
				});
			}

			// Bind to both existing (passport_copies[]) and any new-guest rows
			$(document).on('change', 'input[type="file"][name="passport_copies[]"], input[type="file"][name="new_passport_copies[]"]', function() {
				uploadSinglePassport(this);
			});

			// Enable form editing
			function enableForm() {
				$('input, select, textarea').not('[type="hidden"]').not('.room-assignment-readonly').prop('disabled', false);
				$('#lock-message').hide();
			}

			// Disable form editing
			function disableForm() {
				$('input, select, textarea').not('[type="hidden"]').prop('disabled', true);
			}

			// Show lock message
			function showLockMessage(expiresAt) {
				var message = 'This guest list is currently being edited by another user. Please try again later.';
				if (expiresAt) {
					var expiresDate = new Date(expiresAt);
					message += ' (Lock expires at ' + expiresDate.toLocaleTimeString() + ')';
				}
				
				if ($('#lock-message').length === 0) {
					$('#timer').after('<div id="lock-message" class="alert alert-warning" style="text-align:center; margin:20px 0;"><strong>' + message + '</strong></div>');
				} else {
					$('#lock-message').html('<strong>' + message + '</strong>').show();
				}
			}

			// Pause heartbeat when page is hidden
			document.addEventListener('visibilitychange', function() {
				heartbeatPaused = document.hidden;
				if (!heartbeatPaused && isLockGranted) {
					// Resume - send immediate heartbeat
					sendHeartbeat();
				}
			});

			// Release lock on form submit
			$('#form').on('submit', function(event) {
				if (!event.isDefaultPrevented()) releaseLock();
			});

			// Release lock on page unload (keep for safety)
			window.addEventListener('beforeunload', function() {
				if (lockToken && guestListHash) {
					// Synchronous release on page unload
					var xhr = new XMLHttpRequest();
					xhr.open('POST', '<?php echo base_url('GuestListLock/release'); ?>', false); // false = synchronous
					xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
					xhr.send('guest_list_hash=' + encodeURIComponent(guestListHash) + '&lock_token=' + encodeURIComponent(lockToken));
				}
			});

			// Initialize on page load
			$(document).ready(function() {
				acquireLock();
			});

			// ============================================
			// Timer System (uses server expiration)
			// ============================================
			function twoDigits(n) {
				return (n <= 9 ? "0" + n : n);
			}

			function startTimer() {
				var element = document.getElementById("timer");
				if (!element) {
					console.error('Timer element not found');
					return;
				}

				// Set initial display
				element.innerHTML = '10:00';

				function updateTimer() {
					// If no expiration set yet, wait
					if (!serverExpiresAt || String(serverExpiresAt).trim() === '' || serverExpiresAt === 'null' || serverExpiresAt === 'undefined') {
						// Use fallback 10 minutes if we don't have server expiration
						if (!timerInitialized) {
							var fallbackExpiration = new Date(Date.now() + 10 * 60 * 1000);
							serverExpiresAt = fallbackExpiration.getFullYear() + '-' + 
								String(fallbackExpiration.getMonth() + 1).padStart(2, '0') + '-' + 
								String(fallbackExpiration.getDate()).padStart(2, '0') + ' ' + 
								String(fallbackExpiration.getHours()).padStart(2, '0') + ':' + 
								String(fallbackExpiration.getMinutes()).padStart(2, '0') + ':' + 
								String(fallbackExpiration.getSeconds()).padStart(2, '0');
							console.log('Using fallback expiration:', serverExpiresAt);
						} else {
							// Timer already initialized but lost expiration - keep showing last time
							return;
						}
					}

					var now = new Date();
					var expiration;
					
					try {
						// Parse MySQL datetime format: "YYYY-MM-DD HH:MM:SS"
						var dateStr = String(serverExpiresAt).trim();
						
						// Validate format
						if (!dateStr.match(/^\d{4}-\d{2}-\d{2}[\sT]\d{2}:\d{2}:\d{2}$/)) {
							console.warn('Invalid date format, using fallback:', dateStr);
							expiration = new Date(Date.now() + 10 * 60 * 1000);
						} else {
							// Replace space with T for ISO format
							dateStr = dateStr.replace(' ', 'T');
							expiration = new Date(dateStr);
							
							// Validate date
							if (isNaN(expiration.getTime())) {
								console.error('Invalid expiration date after parsing:', serverExpiresAt);
								// Use fallback
								expiration = new Date(Date.now() + 10 * 60 * 1000);
							}
						}
					} catch (e) {
						console.error('Error parsing expiration date:', e, serverExpiresAt);
						// Use fallback
						expiration = new Date(Date.now() + 10 * 60 * 1000);
					}
					
					var msLeft = expiration - now;

					if (msLeft <= 0) {
						clearInterval(timerInterval);
						element.innerHTML = '00:00';
						// Time expired - auto-save partial form data first so the user
						// doesn't have to refill on next load, then show the expiry
						// message and do the existing release/reload flow.
						performAutoSave(function() {
							swal.fire({
								width: 550,
								background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
								icon: 'warning',
								title: 'Time Expired',
								text: 'Your time has expired. Your progress has been saved. The page will reload.',
								confirmButtonText: 'OK',
								allowOutsideClick: false
							}).then(() => {
								releaseLock();
								window.location.reload();
							});
						});
						return;
					}

					// Show extension prompt when less than 2 minutes remaining
					if (msLeft < 120000 && msLeft > 0 && !extensionUsed) {
						clearInterval(timerInterval);
						swal.fire({
							width: 550,
							background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
							icon: 'question',
							title: 'Time Over Soon, Need More Time ?',
							text: 'You have one chance to extend the timer by 12 minutes. By clicking "No", your progress will be saved automatically.',
							confirmButtonText: 'Yes, Extend',
							cancelButtonText: 'No',
							showCancelButton: true,
							timer: Math.min(120000, msLeft),
							allowOutsideClick: false
						}).then((action) => {
							if (action.isConfirmed) {
								// Extend lock
								$.ajax({
									url: '<?php echo base_url('GuestListLock/extend'); ?>',
									type: 'POST',
									data: {
										guest_list_hash: guestListHash,
										lock_token: lockToken
									},
									dataType: 'json',
									success: function(response) {
										if (response.status === 'extended') {
											serverExpiresAt = response.expires_at;
											extensionUsed = true;
											timerInterval = setInterval(updateTimer, 1000);
											updateTimer();
										} else {
											swal.fire({
												width: 550,
												background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
												icon: 'error',
												title: 'Extension Failed',
												text: response.message || 'Could not extend. Extension may have already been used.',
												confirmButtonText: 'OK'
											}).then(() => {
												timerInterval = setInterval(updateTimer, 1000);
												updateTimer();
											});
										}
									},
									error: function() {
										swal.fire({
											width: 550,
											background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
											icon: 'error',
											title: 'Extension Failed',
											text: 'Could not extend. Extension may have already been used.',
											confirmButtonText: 'OK'
										}).then(() => {
											timerInterval = setInterval(updateTimer, 1000);
											updateTimer();
										});
									}
								});
							} else {
								// User declined extension — save progress before
								// releasing the lock so it survives the redirect.
								performAutoSave(function() {
									releaseLock();
									window.location.href = '<?php echo base_url('Message?url=' . base_url($_SERVER['REQUEST_URI'])) ?>';
								});
							}
						});
					} else {
						// Calculate and display time
						var totalSeconds = Math.floor(msLeft / 1000);
						if (totalSeconds < 0) {
							totalSeconds = 0;
						}
						var hours = Math.floor(totalSeconds / 3600);
						var minutes = Math.floor((totalSeconds % 3600) / 60);
						var seconds = totalSeconds % 60;
						
						// Ensure we have valid numbers
						if (isNaN(hours) || isNaN(minutes) || isNaN(seconds)) {
							console.error('Invalid time calculation:', {msLeft: msLeft, totalSeconds: totalSeconds, hours: hours, minutes: minutes, seconds: seconds});
							element.innerHTML = '10:00';
							return;
						}
						
						element.innerHTML = (hours ? hours + ':' + twoDigits(minutes) : minutes) + ':' + twoDigits(seconds);
					}
				}

				// Update timer every second
				if (timerInterval) {
					clearInterval(timerInterval);
				}
				timerInterval = setInterval(updateTimer, 1000);
				timerInitialized = true;
				updateTimer(); // Initial update
			}

			// ============================================
			// Legacy Timer (keeping for compatibility)
			// ============================================
			function countdown(elementName, minutes, seconds)
			{
				var element, endTime, hours, mins, msLeft, time;

				function twoDigits(n)
				{
					return (n <= 9 ? "0" + n : n);
				}

				function updateTimer()
				{
					msLeft = endTime - (+ new Date);
					if(msLeft < 120000) {
						swal.fire({
							width: 550,
							background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
							icon: 'question',
							title: 'Time Over Soon, Need More Time ?',
							text: 'By Clicking "No", All Changes Done To The Form WILL NOT Be Saved Automatically',
							confirmButtonText: 'Yes',
							cancelButtonText: 'No',
							showCancelButton: true,
							timer: 120000,
							allowOutsideClick: false
						}).then((action) => {
							if(action.isConfirmed) {
								countdown("timer", 12, 0);
								$.ajax({
									url: '<?php echo base_url('Guest_List/Update_GL_Session_Expiration') ?>',
									type: 'post',
									data: { booking_id: <?php echo $guest_lists[0]->BookingID; ?> },
									success: function() {
										console.log("Nick here loh");
									}
								});
							} else {
								$.ajax({
									url: '<?php echo base_url('Guest_List/Unlock') ?>',
									type: 'post',
									data: { booking_id: <?php echo $guest_lists[0]->BookingID; ?> },
									success: function() {
										window.location.href = '<?php echo base_url('Message?url=' . base_url($_SERVER['REQUEST_URI'])) ?>';
									}
								});
							}
						});
					} else {
						time = new Date(msLeft);
						hours = time.getUTCHours();
						mins = time.getUTCMinutes();
						element.innerHTML = (hours ? hours + ':' + twoDigits(mins) : mins) + ':' + twoDigits(time.getUTCSeconds());
						setTimeout(updateTimer, time.getUTCMilliseconds() + 500);
					}
				}

				element = document.getElementById(elementName);
				endTime = (+ new Date) + 1000 * (60 * minutes + seconds) + 500;
				updateTimer();
			}
			// Old timer function - kept for compatibility but not used
			// New timer system uses startTimer() which is called after lock acquisition
		<?php } ?>

		function beforeUnloadHandler(value, url) {
			// Show the same message as timer expiration
			swal.fire({
				width: 550,
				background: 'url(<?php echo base_url('assets/image/sweetalert.jpg') ?>)',
				icon: 'warning',
				title: 'Exiting Guest List',
				text: 'You are exiting the guest list. The lock will be released and the page will redirect.',
				confirmButtonText: 'OK',
				allowOutsideClick: false
			}).then(() => {
				// Release the lock before navigating (same as timer expiration)
				if (typeof releaseLock === 'function') {
					releaseLock(function() {
						// Navigate after lock is released
						if(value == 'RTB' || value == 'EGL2') {
							window.location.href = url;
						} else {
							// For EGL1, redirect to message page like timer expiration
							window.location.href = '<?php echo base_url('Message?url=' . base_url($_SERVER['REQUEST_URI'])) ?>';
						}
					});
				} else {
					// Fallback: release lock and navigate
					var lockReleased = false;
					
					// Try to release lock using new system
					if (typeof guestListHash !== 'undefined' && typeof lockToken !== 'undefined' && lockToken) {
						$.ajax({
							url: '<?php echo base_url('GuestListLock/release'); ?>',
							type: 'POST',
							data: {
								guest_list_hash: guestListHash,
								lock_token: lockToken
							},
							async: false,
							success: function(response) {
								console.log('Lock released:', response);
								lockReleased = true;
							},
							error: function(xhr) {
								console.warn('Failed to release lock:', xhr);
								lockReleased = true;
							}
						});
					} else {
						// Fallback to old unlock method
						$.ajax({
							url: '<?php echo base_url('Guest_List/Unlock') ?>',
							type: 'post',
							data: { booking_id: <?php echo $guest_lists[0]->BookingID; ?> },
							async: false,
							success: function(response) {
								console.log("API Response:", response);
								lockReleased = true;
							},
							error: function() {
								lockReleased = true;
							}
						});
					}
					
					// Navigate after lock is released
					if(value == 'RTB' || value == 'EGL2') {
						window.location.href = url;
					} else {
						window.location.href = '<?php echo base_url('Message?url=' . base_url($_SERVER['REQUEST_URI'])) ?>';
					}
				}
			});
		}

		// Attach event handlers on page load
		$(document).ready(function() {

			// Initialize date pickers for existing passport date fields
			$('input[id^="passport_issue_date-"]').each(function() {
				if ($(this).hasClass('passport_issue_datepicker')) {
					$(this).datepicker({
						orientation: 'bottom left',
						todayHighlight: true,
						format: 'dd/mm/yyyy',
						autoclose: true
					});
				}
			});
			
			$('input[id^="passport_expiry_date-"]').each(function() {
				if ($(this).hasClass('kt_datepicker_passport_expiry')) {
					$(this).datepicker({
						orientation: 'bottom left',
						todayHighlight: true,
						format: 'dd/mm/yyyy',
						autoclose: true
					});
				}
			});
			
			// Handle file input labels for existing passport copy fields - always show "Choose file"
			$('.passport-copy-upload').on('change', function() {
				$(this).next('.custom-file-label').html('File uploaded');
			});
			
			// Trigger Set_Required_Field for all existing guests to ensure proper initial state
			$('select[id^="nationality-"]').each(function() {
				var guestId = $(this).attr('id').replace('nationality-', '');
				if(guestId && !isNaN(guestId) && guestId > 0) {
					// Only trigger for existing guests (positive IDs)
					Set_Required_Field(guestId);
				}
			});
			
			// Update all flags in dropdowns
			updateAllFlags();
		});

		// Function to view passport copy in modal
		function viewPassportCopy(fileUrl, fileName, guestCounter) {
			var fileExtension = fileName.split('.').pop().toLowerCase();
			var modalContent = '';
			var isMobile = window.innerWidth <= 768;
			var maxHeight = isMobile ? 'calc(100vh - 150px)' : '80vh';
			
			if (fileExtension === 'pdf') {
				modalContent = '<div style="width: 100%; height: ' + maxHeight + '; overflow: auto;">' +
					'<iframe src="' + fileUrl + '" style="width: 100%; height: 100%; border: none;" frameborder="0"></iframe>' +
					'</div>';
			} else {
				modalContent = '<div style="text-align: center; width: 100%;">' +
					'<img src="' + fileUrl + '" alt="' + fileName + '" style="max-width: 100%; max-height: ' + maxHeight + '; height: auto; object-fit: contain;" class="img-fluid">' +
					'</div>';
			}
			
			$('#passportModalBody').html(modalContent);
			$('#passportModalTitle').text('Passport Copy : Guest ' + guestCounter);
			$('#passportModal').modal('show');
		}
	</script>

	<!-- Passport Copy View Modal -->
	<div class="modal fade" id="passportModal" tabindex="-1" role="dialog" aria-labelledby="passportModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-lg" role="document" style="max-width: 95%; margin: 10px auto;">
			<div class="modal-content" style="border-radius: 10px; max-width: 1200px; margin: auto;">
				<div class="modal-header" style="background-color: #f8f9fa; border-bottom: 1px solid #dee2e6;">
					<h5 class="modal-title" id="passportModalTitle" style="font-weight: 600; color: #333;">Passport Copy</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem; padding: 0.5rem;">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body" id="passportModalBody" style="padding: 15px; background-color: #fff; overflow: auto; max-height: 85vh;">
					<!-- Content will be loaded here -->
				</div>
				<div class="modal-footer" style="background-color: #f8f9fa; border-top: 1px solid #dee2e6; padding: 10px 15px;">
					<button type="button" class="btn btn-secondary" data-dismiss="modal" style="width: 100%; padding: 10px; font-size: 16px;">Close</button>
				</div>
			</div>
		</div>
	</div>

	<style>
		/* Mobile-friendly styles for passport copy modal */
		@media (max-width: 768px) {
			#passportModal .modal-dialog {
				margin: 5px;
				max-width: 100%;
				width: calc(100% - 10px);
			}
			#passportModal .modal-content {
				border-radius: 5px;
				margin: 0;
			}
			#passportModal .modal-header {
				padding: 10px 15px;
			}
			#passportModal .modal-body {
				padding: 10px;
				max-height: calc(100vh - 120px);
				overflow-y: auto;
			}
			#passportModal .modal-header h5 {
				font-size: 16px;
				word-break: break-word;
			}
			#passportModal .modal-footer {
				padding: 10px 15px;
			}
			#passportModal iframe {
				max-height: calc(100vh - 150px) !important;
				height: calc(100vh - 150px) !important;
			}
			#passportModal img {
				max-height: calc(100vh - 150px) !important;
				width: 100% !important;
				height: auto !important;
			}
			#passportModal .close {
				font-size: 2rem;
				padding: 0.25rem 0.5rem;
			}
		}
		
		/* Mobile-friendly styles for passport copy field */
		@media (max-width: 768px) {
			.passport-copy-upload {
				font-size: 14px;
			}
			.custom-file-label {
				font-size: 14px;
				padding: 8px 12px;
				white-space: nowrap;
				overflow: hidden;
				text-overflow: ellipsis;
			}
			.custom-file {
				width: 100%;
			}
			.d-flex.align-items-center {
				flex-wrap: nowrap;
			}
			.btn-sm.btn-light-primary {
				padding: 8px 12px;
				font-size: 14px;
				min-width: 45px;
				flex-shrink: 0;
			}
		}
		
		/* Desktop styles for passport copy field */
		@media (min-width: 769px) {
			.btn-sm.btn-light-primary {
				min-width: 45px;
				padding: 8px 12px;
			}
		}
		
		/* Desktop styles */
		@media (min-width: 769px) {
			#passportModal .modal-dialog {
				max-width: 900px;
			}
		}
	</style>

</body>

</html>