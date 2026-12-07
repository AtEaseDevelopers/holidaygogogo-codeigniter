<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('supplier_can_manage_autocount'))
{
	/**
	 * Who may use the per-row AutoCount actions (Sync / Edit Autocount Code /
	 * Delete) on the Supplier listing.
	 *
	 * Owners (level 10) always qualify. Beyond that, a small allow-list of
	 * specific admins is granted — currently AdminID 7 = ERNIDA (Finance), so
	 * she can manage AutoCount sync without opening the gate to all Finance.
	 *
	 * Pure (no $this / DB) so the controller guards and the view share one
	 * source of truth and it can be unit-tested.
	 *
	 * @param int|string $level             admin.Level of the current user
	 * @param int|string $admin_id          admin.AdminID of the current user
	 * @param array      $allowed_admin_ids extra AdminIDs allowed besides owners
	 * @return bool
	 */
	function supplier_can_manage_autocount($level, $admin_id, array $allowed_admin_ids = array(7))
	{
		if ((int) $level === 10) { // OWNER
			return true;
		}

		return in_array((int) $admin_id, array_map('intval', $allowed_admin_ids), true);
	}
}
