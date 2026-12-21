<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Guest List Locking Configuration
|--------------------------------------------------------------------------
|
| Heartbeat-based soft locking system for preventing concurrent edits
|
*/

// Heartbeat interval in seconds (how often to ping server)
$config['guest_list_heartbeat_interval'] = 30;

// Lock timeout in seconds (miss 2 heartbeats = expired)
$config['guest_list_lock_timeout'] = 90;

// Lock token length for non-logged-in users
$config['guest_list_token_length'] = 64;


// Guest imports use existing OPENAI_API_KEY and OPENAI_BASE_URL from .env.
// Optional .env settings:
// GUEST_IMPORT_OPENAI_MODEL=gpt-4o-mini (must support image input)
// TESSERACT_BIN=/usr/bin/tesseract (defaults to tesseract on PATH)
// PDFINFO_BIN=/usr/bin/pdfinfo (optional Poppler page counting for newer PDF formats)
// PDFTOPPM_BIN=/usr/bin/pdftoppm (Poppler renders PDF pages for local OCR; otherwise OpenAI reads the PDF)
// TESSERACT_LANG=eng (install the corresponding Tesseract language packs)
// PHP requires zip, curl and the extensions required by PhpSpreadsheet.
// Configure upload_max_filesize >= 20M and post_max_size > 20M for identity file uploads.
