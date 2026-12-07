<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'">
<style>
@page {size:297mm 48mm;margin:10mm 10mm 0}
* {box-sizing:border-box}
body {margin:0;color:#000;font:12px/1.4 Arial,sans-serif;print-color-adjust:exact;-webkit-print-color-adjust:exact}
.letterhead {display:grid;grid-template-columns:165px minmax(0,1fr);align-items:center;gap:16px;border-bottom:2px solid #444;padding-bottom:12px}
img {display:block;width:160px;height:auto}
.details {text-align:center}
.name {font-size:24px;font-weight:700;line-height:1.2;margin-bottom:8px}
p {margin:2px 0}
</style></head><body>
<?php $logo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents(FCPATH . 'assets/image/pdflogo-new.jpeg')); ?>
<div class="letterhead">
  <img src="<?php echo $logo; ?>" alt="HolidayGoGoGo">
  <div class="details">
    <div class="name"><?php echo html_escape($print_company['Name'] ?? ''); ?></div>
    <p>(Co. Reg. No. - <?php echo html_escape($print_company['RegistrationNumber'] ?? ''); ?> | Travel Agent License No. - <?php echo html_escape($print_company['LicenseNumber'] ?? ''); ?>)</p>
    <p>Address : <?php echo html_escape($print_company['Address'] ?? ''); ?></p>
    <p>Website : <?php echo html_escape($print_company['Website'] ?? ''); ?></p>
  </div>
</div>
</body></html>
