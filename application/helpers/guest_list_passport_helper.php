<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Resolve each guest's PassportCopy value keyed by GuestListID rather than by
 * array position.
 *
 * The guest-list form posts several parallel arrays (guests[], names[], ...)
 * that Guest_List_Model::Update() consumes positionally. The passport path for
 * an already-stored file travels in a separate hidden input that client JS
 * manipulates, so that one array (existing_passport_copies) is the most prone
 * to desyncing from guests[] — a stray duplicate/missing hidden input would
 * otherwise shift every subsequent passport onto the wrong guest or null it out
 * on save. Looking the existing path up by GuestListID makes the merge immune
 * to that: a desynced payload can no longer wipe or cross-assign passports.
 *
 * The RETURN value stays positional (indexed to $guest_ids) because Update()
 * reads $_POST['passport_copies'][$i] alongside names[$i]/guests[$i].
 *
 * Deploy safety: if the posted existing map is still in the legacy POSITIONAL
 * shape (an old cached page submitting during a rollout, where $gid is not a
 * key at all), fall back to the positional slot for that guest only. Once every
 * client has reloaded the id-keyed form, that branch is never taken.
 *
 * @param array $guest_ids        Positional guests[] — the GuestListID per slot.
 * @param array $new_upload_paths Positional [i => path] of files uploaded this submit.
 * @param array $existing_by_id   Map [GuestListID => stored path] (legacy: [i => path]).
 * @return array Positional [i => path|''] aligned to $guest_ids.
 */
function gl_resolve_passport_copies(array $guest_ids, array $new_upload_paths, array $existing_by_id)
{
	$out = array();
	foreach ($guest_ids as $i => $gid) {
		if (isset($new_upload_paths[$i]) && $new_upload_paths[$i] !== '' && $new_upload_paths[$i] !== null) {
			// A file was (re)uploaded for this slot this submit — always wins.
			$out[$i] = $new_upload_paths[$i];
		} elseif (gl_passport_value_present($existing_by_id, $gid)) {
			// Id-keyed existing path (the robust, normal path).
			$out[$i] = $existing_by_id[$gid];
		} elseif (!array_key_exists($gid, $existing_by_id) && gl_passport_value_present($existing_by_id, $i)) {
			// Legacy positional payload only (gid absent as a key). Deploy-window
			// fallback; never hit once the id-keyed form is in use.
			$out[$i] = $existing_by_id[$i];
		} else {
			$out[$i] = '';
		}
	}
	return $out;
}

/**
 * True when $map has a non-empty, non-null path under $key. ('' means the guest
 * has no stored passport and must not be treated as present.)
 */
function gl_passport_value_present($map, $key)
{
	return array_key_exists($key, $map) && $map[$key] !== '' && $map[$key] !== null;
}
