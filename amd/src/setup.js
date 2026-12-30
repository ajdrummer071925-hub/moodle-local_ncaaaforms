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
 * "Prepare my course for NCAAA": suggest activity-CLO links and warn about CLOs no activity assesses.
 *
 * @module     local_ncaaaforms/setup
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Set up the link grid.
 *
 * @param {Object} keywords assessment method keyword => words to look for in activity names
 */
export const init = (keywords) => {
    const form = document.getElementById('ncf-setup');
    if (!form) {
        return;
    }
    const heads = Array.from(form.querySelectorAll('thead th[data-methods]'));
    const warn = document.getElementById('ncf-setup-warn');
    const message = document.getElementById('ncf-suggest-msg');

    const check = async() => {
        const none = [];
        heads.forEach((th, i) => {
            const any = Array.from(form.querySelectorAll('tbody tr')).some((tr) =>
                tr.querySelectorAll('input.ncf-link')[i].checked);
            if (!any) {
                none.push(th.querySelector('span').textContent.trim());
            }
        });
        warn.textContent = none.length ? await getString('setup_unassessed', 'local_ncaaaforms', none.join(', ')) : '';
    };

    const suggest = async() => {
        let n = 0;
        form.querySelectorAll('tbody tr').forEach((tr) => {
            const name = tr.querySelector('[data-name]').getAttribute('data-name');
            const boxes = tr.querySelectorAll('input.ncf-link');
            heads.forEach((th, i) => {
                const methods = th.getAttribute('data-methods');
                const hit = Object.keys(keywords).some((k) => methods.indexOf(k) >= 0 && keywords[k].some((w) =>
                    new RegExp('(^|[^a-z])' + w + 's?([^a-z]|$)').test(name)));
                if (hit && !boxes[i].checked) {
                    boxes[i].checked = true;
                    n++;
                }
            });
        });
        message.textContent = await getString('setup_suggested', 'local_ncaaaforms', n);
        await check();
    };

    const button = document.getElementById('ncf-suggest');
    if (button) {
        button.addEventListener('click', suggest);
    }
    form.addEventListener('change', check);
    check();
};
