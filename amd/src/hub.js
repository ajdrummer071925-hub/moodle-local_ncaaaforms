// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * NCAAA hub task board: select all tasks, and confirm before deleting one.
 *
 * @module     local_ncaaaforms/hub
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Set up the task board.
 */
export const init = () => {
    const all = document.getElementById('ncf-selall');
    if (all) {
        all.addEventListener('change', () => {
            document.querySelectorAll('.ncf-taskcb').forEach((c) => {
                c.checked = all.checked;
            });
        });
    }
    document.addEventListener('click', async(e) => {
        const link = e.target.closest('a[data-ncf-confirm]');
        if (!link) {
            return;
        }
        e.preventDefault();
        const question = await getString(link.getAttribute('data-ncf-confirm'), 'local_ncaaaforms');
        // eslint-disable-next-line no-alert
        if (window.confirm(question)) {
            window.location.href = link.href;
        }
    });
};
