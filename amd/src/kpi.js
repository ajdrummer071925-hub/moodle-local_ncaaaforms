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
 * KPI tracker: copy a value suggested by Moodle into its input.
 *
 * @module     local_ncaaaforms/kpi
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Set up the suggestion buttons.
 */
export const init = () => {
    document.addEventListener('click', (e) => {
        const button = e.target.closest('.ncf-kpi-suggest');
        if (!button) {
            return;
        }
        const input = button.closest('td').querySelector('input');
        if (input) {
            input.value = button.getAttribute('data-value');
            input.focus();
        }
    });
};
