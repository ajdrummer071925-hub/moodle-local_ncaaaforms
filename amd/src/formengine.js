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
 * NCAAA form engine: renders a schema into a dynamic, responsive form.
 *
 * @module     local_ncaaaforms/formengine
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/notification', 'core/str'], function(Notification, Str) {
    'use strict';

    /** Language strings used by the form engine, loaded by init(). */
    var STRINGS = ['fe_src_course', 'fe_src_course_help', 'fe_src_grades', 'fe_src_grades_help', 'fe_src_outcomes',
        'fe_src_outcomes_help', 'fe_week', 'fe_throughout', 'fe_belowtarget', 'fe_notmet', 'fe_clocode', 'fe_att_outcomes',
        'fe_att_questions', 'fe_att_and', 'fe_att_evidence', 'fe_att_from', 'fe_choose', 'fe_clicktochoose',
        'fe_clicktochoosesearch', 'fe_typeenter', 'fe_nooptions', 'fe_remove', 'fe_addvalue', 'fe_chooseortype', 'fe_applies',
        'fe_nothing_aprbelow', 'fe_nothing_belowtarget', 'fe_nothing_prevplan', 'fe_nothingtitle', 'fe_nothing',
        'fe_replacetitle', 'fe_replacerows', 'fe_replace', 'fe_prevnote', 'fe_earliercycle', 'fe_openit', 'fe_noprev',
        'col_no', 'fe_actions', 'fe_pickcourse', 'fe_linkedtitle', 'fe_linked', 'fe_unlink', 'fe_useoutcome',
        'fe_useoutcomedots', 'fe_moveup', 'fe_removerow', 'fe_additem', 'fe_noclos', 'fe_addrow', 'total', 'fe_change',
        'fe_musttotal', 'fe_manualgrades', 'fe_calcgrades', 'fe_gradebook', 'fe_nogradebook', 'fe_calctitle', 'fe_calcreplace',
        'gd_grades', 'gd_statuses', 'gd_students', 'gd_percentage', 'fe_lettergrades', 'fe_lettergradesof', 'domain_k',
        'domain_s', 'domain_v', 'matrix_coursecode', 'fe_matrixempty', 'fe_required', 'fe_approvalnote', 'nospecs',
        'fe_reviewernote', 'fe_copiedfrom', 'fe_fromcheck', 'fe_stillcorrect', 'fe_checkedsame', 'fe_updatedsince',
        'fe_carrycount', 'fe_tocheck', 'fe_basisbanner', 'fe_startblank', 'fe_optional', 'fe_complete', 'fe_requireditems',
        'fe_progress', 'fe_val_improvement', 'fe_val_devplan', 'fe_val_aprfollowup', 'fe_val_followup', 'fe_val_table',
        'fe_val_total', 'fe_srchead', 'fe_srchelp', 'fe_nogradeitems', 'fe_nooutcomes', 'fe_setupoutcomes', 'fe_checkactivities',
        'fe_frommoodle', 'fe_manual', 'fe_sections', 'fe_fixitems', 'fe_unchecked', 'fe_submittitle', 'fe_submitconfirm',
        'fe_submit', 'val_achieved', 'val_notachieved', 'val_deniedentry', 'val_inprogress', 'val_incomplete', 'val_pass',
        'val_fail', 'val_withdrawn'];
    var STR = {};

    /**
     * A loaded language string, with {$a} or {$a->name} filled in.
     *
     * @param {string} key String identifier
     * @param {*} a Value(s) for the placeholders
     * @returns {string}
     */
    function t(key, a) {
        var s = STR[key] === undefined ? '[[' + key + ']]' : STR[key];
        if (a === undefined || a === null) {
            return s;
        }
        if (typeof a === 'object') {
            return s.replace(/\{\$a->(\w+)\}/g, function(m, p) {
                return a[p] === undefined ? m : a[p];
            });
        }
        return s.replace(/\{\$a\}/g, a);
    }

    /** Stored values that have a label in the user's language. */
    var VALUES = {'Achieved': 'val_achieved', 'Not achieved': 'val_notachieved', 'Denied Entry': 'val_deniedentry',
        'In Progress': 'val_inprogress', 'Incomplete': 'val_incomplete', 'Pass': 'val_pass', 'Fail': 'val_fail',
        'Withdrawn': 'val_withdrawn'};

    /**
     * Label of a stored value.
     *
     * @param {string} v Value
     * @returns {string}
     */
    function valueLabel(v) {
        return VALUES[v] ? t(VALUES[v]) : v;
    }

    var S = {schema: null, data: {}, ctx: {}, isnew: false, notes: {}, dirty: false, updaters: {}, sectionEls: {},
        rendering: null, basis: null, freshurl: ''};

    /* ---------- helpers ---------- */

    /**
     * Create a DOM element.
     *
     * @param {string} tag Tag name
     * @param {Object} attrs Attributes
     * @param {Array|string|Node} kids Children
     */
    function el(tag, attrs, kids) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function(k) {
            var v = attrs[k];
            if (v === null || v === undefined || v === false) {
                return;
            }
            if (k === 'text') {
                e.textContent = v;
            } else if (k === 'html') {
                e.innerHTML = v;
            } else if (k.indexOf('on') === 0) {
                e.addEventListener(k.substring(2), v);
            } else if (k === 'value') {
                e.value = v;
            } else if (k === 'checked') {
                e.checked = !!v;
            } else {
                e.setAttribute(k, v === true ? '' : v);
            }
        });
        (kids || []).forEach(function(c) {
            if (c === null || c === undefined) {
                return;
            }
            e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
        });
        return e;
    }

    var uid = 0;
    /**
     * Return a new unique element id.
     */
    function nextId() {
        uid++;
        return 'ncf-' + uid;
    }

    /**
     * Deep-copy a JSON value.
     *
     * @param {*} o Value
     */
    function clone(o) {
        return JSON.parse(JSON.stringify(o));
    }

    /**
     * Parse a number, returning NaN for empty values.
     *
     * @param {*} v Value
     */
    function num(v) {
        var n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }

    /**
     * Round a number to a number of decimals.
     *
     * @param {number} n Number
     * @param {number} d Decimals
     */
    function round(n, d) {
        var p = Math.pow(10, d || 1);
        return Math.round(n * p) / p;
    }

    /**
     * Whether a field value counts as filled in.
     *
     * @param {*} v Value
     */
    function isFilled(v) {
        if (v === null || v === undefined || v === '' || v === false) {
            return false;
        }
        if (Array.isArray(v)) {
            return v.length > 0;
        }
        return true;
    }

    /* ---------- data source (from Moodle or manual) ---------- */

    var SOURCES = [
        {key: 'course', label: 'fe_src_course', help: 'fe_src_course_help'},
        {key: 'grades', label: 'fe_src_grades', help: 'fe_src_grades_help'},
        {key: 'outcomes', label: 'fe_src_outcomes', help: 'fe_src_outcomes_help'}
    ];

    /**
     * Whether a data source group is filled from Moodle.
     *
     * @param {string} group Data source group
     */
    function isAuto(group) {
        if (!group) {
            return true;
        }
        return ((S.data._source || {})[group] || 'auto') !== 'manual';
    }

    /**
     * Default data source choice (Moodle or manual) for each group.
     */
    function defaultSources() {
        var av = S.ctx.available || {};
        var mode = S.ctx.defaultsource || 'smart';
        var out = {};
        SOURCES.forEach(function(src) {
            if (mode === 'manual') {
                out[src.key] = 'manual';
            } else if (mode === 'auto') {
                out[src.key] = 'auto';
            } else {
                out[src.key] = av[src.key] === false ? 'manual' : 'auto';
            }
        });
        return out;
    }

    /**
     * Mark the form as having unsaved changes.
     */
    function markDirty() {
        S.dirty = true;
        runUpdaters();
    }

    /**
     * Run every registered live-update callback.
     */
    function runUpdaters() {
        Object.keys(S.updaters).forEach(function(k) {
            S.updaters[k].forEach(function(fn) {
                fn();
            });
        });
    }

    /**
     * Register a callback run after each change.
     *
     * @param {Function} fn Callback
     */
    function pushUpdater(fn) {
        var k = S.rendering || '_';
        S.updaters[k] = S.updaters[k] || [];
        S.updaters[k].push(fn);
    }

    /* ---------- option sources ---------- */

    /**
     * Normalise a list of strings or objects to {value, label} options.
     *
     * @param {Array} arr Options
     */
    function toOpts(arr) {
        return (arr || []).map(function(x) {
            return typeof x === 'object' ? x : {value: String(x), label: String(x)};
        });
    }

    /**
     * Resolve an options source (list, Moodle data, schema) to options.
     *
     * @param {string|Array} src Options source
     * @param {string} group Data source group
     */
    function options(src, group) {
        if (Array.isArray(src)) {
            // Either a literal list of strings, or a list of sources to merge.
            var allSources = src.length && src.every(function(s) {
                return typeof s === 'string' && /^(list|moodle|plos|spec|report|apr):/.test(s);
            });
            if (allSources) {
                var merged = [];
                var seen = {};
                src.forEach(function(s) {
                    options(s, group).forEach(function(o) {
                        if (!seen[o.value]) {
                            seen[o.value] = true;
                            merged.push(o);
                        }
                    });
                });
                return merged;
            }
            return toOpts(src);
        }
        if (!src) {
            return [];
        }
        var m = /^range:(\d+):(\d+)$/.exec(src);
        if (m) {
            var r = [];
            for (var i = parseInt(m[1], 10); i <= parseInt(m[2], 10); i++) {
                r.push(String(i));
            }
            return toOpts(r);
        }
        if (src === 'weeks') {
            var w = [];
            for (var j = 1; j <= (S.ctx.weeks || 18); j++) {
                // The stored value stays in English; the label is in the user's language.
                w.push({value: 'Week ' + j, label: t('fe_week', j)});
            }
            w.push({value: 'Throughout the semester', label: t('fe_throughout')});
            return toOpts(w);
        }
        if (src.indexOf('list:') === 0) {
            return toOpts(S.ctx.lists[src.substring(5)]);
        }
        if (src.indexOf('plos:') === 0) {
            var p = (S.ctx.plos || {})[S.data.program] || {};
            var g = src.substring(5) === 'group' ? group : src.substring(5);
            var keys = g ? [g] : ['k', 's', 'v'];
            var out = [];
            keys.forEach(function(k) {
                (p[k] || []).forEach(function(plo) {
                    out.push({value: plo.code, label: plo.code + ' - ' + plo.text});
                });
            });
            return out;
        }
        switch (src) {
            case 'moodle:courses':
                return (S.ctx.courses || []).map(function(c) {
                    return {value: c.label, label: c.label};
                });
            case 'moodle:teachers':
                return toOpts(S.ctx.teachers);
            case 'moodle:sections':
                return toOpts(S.ctx.sections);
            case 'moodle:gradeitems':
                return (S.ctx.gradeitems || []).map(function(g) {
                    return {value: g.name, label: g.name};
                });
            case 'moodle:outcomes':
                return (S.ctx.outcomes || []).map(function(o) {
                    return {value: o.label, label: o.label, id: o.id};
                });
            case 'spec:topics':
                return toOpts(S.ctx.spec ? S.ctx.spec.topics : []);
            case 'apr:targets':
                var tg = [];
                (S.data.plo_results || []).forEach(function(r) {
                    var low = r.actual !== '' && r.actual !== undefined && r.actual !== null &&
                        num(r.actual) < num(r.target === '' || r.target === undefined ? S.ctx.target : r.target);
                    tg.push({value: r.code, label: low ? t('fe_belowtarget', r.code) : r.code});
                });
                (S.data.kpi_results || []).forEach(function(r) {
                    if (r.kpi && r.result === 'Not met') {
                        var c = String(r.kpi).split('|')[0].trim();
                        tg.push({value: c, label: t('fe_notmet', c)});
                    }
                });
                return tg;
            case 'report:clos':
                var below = belowTarget();
                return reportClos().map(function(r) {
                    var low = below.indexOf(r.code) >= 0;
                    var lbl = t('fe_clocode', r.code);
                    return {value: r.code, label: low ? t('fe_belowtarget', lbl) : lbl};
                });
        }
        return [];
    }

    /* ---------- closing the loop ---------- */

    /**
     * CLOs of the Course Report as options.
     */
    function reportClos() {
        var out = [];
        var v = S.data.clo_results || {};
        ['k', 's', 'v'].forEach(function(g) {
            (v[g] || []).forEach(function(r) {
                if (r && r.code) {
                    out.push(r);
                }
            });
        });
        return out;
    }

    /**
     * CLO rows of the Course Report whose actual level is below target.
     */
    function belowTarget() {
        return reportClos().filter(function(r) {
            return r.actual !== '' && r.actual !== undefined && r.actual !== null &&
                num(r.actual) < num(r.target === '' || r.target === undefined ? S.ctx.target : r.target);
        }).map(function(r) {
            return r.code;
        });
    }

    /** Preloaded Annual Program Report data for the chosen program and year. */
    function aprData() {
        var p = S.data.program;
        var y = S.data.academic_year;
        return p && y && S.ctx.apr && S.ctx.apr[p] && S.ctx.apr[p][y] ? S.ctx.apr[p][y] : null;
    }

    /**
     * Actual level of a CLO from Moodle: outcome ratings and CLO-tagged quiz questions combined.
     *
     * @param {Object} r CLO row
     * @returns {number|undefined}
     */
    function attFor(r) {
        if (r.code && S.ctx.cloatt && S.ctx.cloatt[r.code] !== undefined) {
            return S.ctx.cloatt[r.code].actual;
        }
        return r.outcomeid && S.ctx.attainment ? S.ctx.attainment[r.outcomeid] : undefined;
    }

    /**
     * Where a CLO's actual level comes from, for a tooltip.
     *
     * @param {Object} r CLO row
     * @returns {string}
     */
    function attSource(r) {
        var c = r.code && S.ctx.cloatt ? S.ctx.cloatt[r.code] : null;
        if (!c) {
            return '';
        }
        var parts = [];
        if (c.outcomes) {
            parts.push(t('fe_att_outcomes', c.outcomes));
        }
        if (c.questions) {
            parts.push(t('fe_att_questions', {n: c.questions, code: r.code}));
        }
        return t('fe_att_from', {achieved: c.achieved, students: c.students,
            basis: parts.join(t('fe_att_and')) || t('fe_att_evidence')});
    }

    /** The latest earlier report from a different cycle than this one. */
    function prevReport() {
        var cur = (S.data.academic_year || '') + '|' + (S.data.semester || '');
        return (S.ctx.reports || []).filter(function(r) {
            return (r.year + '|' + r.semester) !== cur;
        })[0] || null;
    }

    /**
     * Actual level of a CLO in the previous cycle's report.
     *
     * @param {string} code CLO code
     */
    function prevActual(code) {
        var p = prevReport();
        var c = p && p.clos ? p.clos[code] : null;
        return c && c.actual !== null && c.actual !== undefined ? c.actual : '';
    }

    /* ---------- widgets ---------- */

    /**
     * Single-choice drop-down that also accepts typed values.
     *
     * @param {Array} opts Options
     * @param {*} value Current value
     * @param {Function} set Called with the new value
     * @param {Object} def Field definition
     */
    function selectWidget(opts, value, set, def) {
        var s = el('select', {'class': 'custom-select form-control', id: def.id, disabled: def.disabled});
        s.appendChild(el('option', {value: '', text: def.placeholder || t('fe_choose')}));
        var found = false;
        opts.forEach(function(o) {
            var opt = el('option', {value: o.value, text: o.label});
            if (String(value) === o.value) {
                opt.selected = true;
                found = true;
            }
            s.appendChild(opt);
        });
        if (value && !found) {
            // Keep values that are no longer in the list.
            var keep = el('option', {value: value, text: value});
            keep.selected = true;
            s.appendChild(keep);
        }
        s.addEventListener('change', function() {
            set(s.value, true);
        });
        return s;
    }

    /**
     * Group of checkboxes or radio buttons.
     *
     * @param {Array} opts Options
     * @param {*} value Current value
     * @param {Function} set Called with the new value
     * @param {Object} def Field definition
     * @param {boolean} radio Single choice
     */
    function checksWidget(opts, value, set, def, radio) {
        value = Array.isArray(value) ? value.slice() : (value ? [value] : []);
        var name = nextId();
        var wrap = el('div', {'class': 'ncf-checks' + (opts.length > 4 ? ' ncf-checks-cols' : '')});
        opts.forEach(function(o) {
            var id = nextId();
            var input = el('input', {type: radio ? 'radio' : 'checkbox', 'class': 'custom-control-input', id: id,
                name: name, value: o.value, checked: value.indexOf(o.value) >= 0});
            input.addEventListener('change', function() {
                if (radio) {
                    set(o.value, true);
                    return;
                }
                if (input.checked) {
                    value.push(o.value);
                } else {
                    value = value.filter(function(x) {
                        return x !== o.value;
                    });
                }
                set(value.slice(), true);
            });
            wrap.appendChild(el('div', {'class': 'custom-control ' + (radio ? 'custom-radio' : 'custom-checkbox')}, [
                input, el('label', {'class': 'custom-control-label', 'for': id, text: o.label})
            ]));
        });
        return wrap;
    }

    /**
     * Multi-choice picker with removable chips.
     *
     * @param {Array} opts Options
     * @param {*} value Current value
     * @param {Function} set Called with the new value
     * @param {Object} def Field definition
     */
    function pickerWidget(opts, value, set, def) {
        value = Array.isArray(value) ? value.slice() : [];
        if (!opts.length && /^plos:/.test(String(def.options || ''))) {
            // No approved Program Specification with PLOs yet: let faculty type the PLO codes.
            def = Object.assign({}, def, {allowcustom: true});
        }
        var wrap = el('div', {'class': 'ncf-picker'});
        var chips = el('div', {'class': 'ncf-chips'});
        var input = el('input', {type: 'text', 'class': 'form-control form-control-sm', id: def.id,
            placeholder: opts.length ? t(opts.length > 8 ? 'fe_clicktochoosesearch' : 'fe_clicktochoose') :
                t(def.allowcustom ? 'fe_typeenter' : 'fe_nooptions'), autocomplete: 'off'});
        var list = el('div', {'class': 'ncf-picklist', role: 'listbox'});
        var focused = false;

        /**
         * Label of an option value.
         *
         * @param {*} v Value
         */
        function label(v) {
            if (def.chipvalue) {
                return v;
            }
            var o = opts.filter(function(x) {
                return x.value === v;
            })[0];
            return o ? o.label : v;
        }
        /**
         * Title text of an option value.
         *
         * @param {*} v Value
         */
        function title(v) {
            var o = opts.filter(function(x) {
                return x.value === v;
            })[0];
            return o ? o.label : v;
        }
        /**
         * Add a value to the selection.
         *
         * @param {*} v Value
         */
        function add(v) {
            if (value.indexOf(v) < 0) {
                value.push(v);
                set(value.slice(), false);
            }
            input.value = '';
            draw();
            input.focus();
        }
        /**
         * Redraw the widget.
         */
        function draw() {
            chips.innerHTML = '';
            value.forEach(function(v) {
                var x = el('button', {type: 'button', 'class': 'ncf-chip-x', 'aria-label': t('fe_remove'), text: '×',
                    onclick: function() {
                        value = value.filter(function(y) {
                            return y !== v;
                        });
                        set(value.slice(), false);
                        draw();
                    }});
                chips.appendChild(el('span', {'class': 'ncf-chip', title: title(v)}, [label(v), x]));
            });
            list.innerHTML = '';
            var q = input.value.toLowerCase().trim();
            var shown = opts.filter(function(o) {
                return value.indexOf(o.value) < 0 && (!q || o.label.toLowerCase().indexOf(q) >= 0);
            }).slice(0, 200);
            shown.forEach(function(o) {
                list.appendChild(el('div', {'class': 'ncf-pickitem', role: 'option', text: o.label,
                    onmousedown: function(e) {
                        e.preventDefault();
                        add(o.value);
                    }}));
            });
            var exact = opts.some(function(o) {
                return o.label.toLowerCase() === q;
            });
            if (def.allowcustom && q && !exact) {
                list.appendChild(el('div', {'class': 'ncf-pickitem ncf-pickadd', text: t('fe_addvalue', input.value.trim()),
                    onmousedown: function(e) {
                        e.preventDefault();
                        add(input.value.trim());
                    }}));
            }
            list.style.display = focused && list.childNodes.length ? 'block' : 'none';
        }
        input.addEventListener('focus', function() {
            focused = true;
            draw();
        });
        input.addEventListener('blur', function() {
            focused = false;
            setTimeout(draw, 150);
        });
        input.addEventListener('input', draw);
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var first = list.querySelector('.ncf-pickitem');
                if (first) {
                    first.dispatchEvent(new MouseEvent('mousedown'));
                }
            } else if (e.key === 'Escape') {
                input.blur();
            }
        });
        wrap.appendChild(chips);
        wrap.appendChild(el('div', {'class': 'ncf-pickbox'}, [input, list]));
        draw();
        return wrap;
    }

    /**
     * Text input with suggestions from a list.
     *
     * @param {Array} opts Options
     * @param {*} value Current value
     * @param {Function} set Called with the new value
     * @param {Object} def Field definition
     */
    function comboWidget(opts, value, set, def) {
        var listid = nextId();
        var input = el('input', {type: 'text', 'class': 'form-control', id: def.id, list: listid, value: value || '',
            placeholder: opts.length ? t('fe_chooseortype') : '', autocomplete: 'off'});
        var dl = el('datalist', {id: listid});
        opts.forEach(function(o) {
            dl.appendChild(el('option', {value: o.value}));
        });
        input.addEventListener('input', function() {
            set(input.value, false);
        });
        input.addEventListener('change', function() {
            set(input.value, false);
        });
        return el('div', {}, [input, dl]);
    }

    /**
     * Create the input widget for a field or column.
     * set(value, structural) stores the value; structural changes may re-render dependent sections.
     * @param {Object} def Field or column definition
     * @param {*} value Current value
     * @param {Function} set Called with the new value
     * @param {string} group Data source group
     */
    function widget(def, value, set, group) {
        switch (def.type) {
            case 'textarea':
                var ta = el('textarea', {'class': 'form-control', id: def.id, rows: def.rows || 3});
                ta.value = value || '';
                ta.addEventListener('input', function() {
                    set(ta.value, false);
                });
                ta.addEventListener('change', function() {
                    set(ta.value, true);
                });
                return ta;
            case 'number':
                var n = el('input', {type: 'number', 'class': 'form-control', id: def.id, min: 0, step: 'any',
                    value: value === undefined || value === null ? '' : value, disabled: def.disabled});
                n.addEventListener('input', function() {
                    set(n.value, false);
                });
                n.addEventListener('change', function() {
                    set(n.value, true);
                });
                return n;
            case 'date':
                var d = el('input', {type: 'date', 'class': 'form-control', id: def.id, value: value || ''});
                d.addEventListener('change', function() {
                    set(d.value, true);
                });
                return d;
            case 'select':
                return selectWidget(options(def.options, group), value, set, def);
            case 'radio':
                return checksWidget(options(def.options, group), value, set, def, true);
            case 'checks':
                return checksWidget(options(def.options, group), value, set, def, false);
            case 'multi':
                return pickerWidget(options(def.options, group), value, set, def);
            case 'combo':
                return comboWidget(options(def.options, group), value, set, def);
            case 'checkbox':
                var id = nextId();
                var cb = el('input', {type: 'checkbox', 'class': 'custom-control-input', id: id, checked: !!value});
                cb.addEventListener('change', function() {
                    set(cb.checked, true);
                });
                return el('div', {'class': 'custom-control custom-checkbox'}, [cb,
                    el('label', {'class': 'custom-control-label', 'for': id}, [el('span', {'class': 'sr-only',
                        text: t('fe_applies')})])]);
            case 'readonly':
                return el('div', {'class': 'ncf-ro', text: value || ''});
            default:
                var inp = el('input', {type: 'text', 'class': 'form-control', id: def.id, value: value || '',
                    readonly: def.readonly});
                inp.addEventListener('input', function() {
                    set(inp.value, false);
                });
                inp.addEventListener('change', function() {
                    set(inp.value, true);
                });
                return inp;
        }
    }

    /* ---------- importers (pull data from Moodle) ---------- */

    var importers = {
        sections: function() {
            return (S.ctx.sections || []).map(function(s) {
                return {topic: s, hours: ''};
            });
        },
        gradeitems: function() {
            return (S.ctx.gradeitems || []).map(function(g) {
                return {activity: g.name, week: '', percent: g.weight};
            });
        },
        kpis: function() {
            return (S.ctx.lists.kpis || []).map(function(k) {
                return {kpi: k, target: '', method: '', time: ''};
            });
        },
        speccourses: function() {
            return (S.ctx.courses || []).filter(function(c) {
                return c.spec && c.spec.status === 'approved' && c.spec.program === S.data.program;
            }).map(courseRow);
        },
        aprstats: function() {
            var d = aprData();
            if (!d) {
                return null;
            }
            var cur = Array.isArray(S.data.stats) ? S.data.stats : [];
            return [0, 1, 2, 3, 4].map(function(i) {
                var r = clone(cur[i] || {});
                if (i === 3) {
                    r.value = d.stats.courses;
                }
                if (i === 4) {
                    r.value = d.stats.reports;
                }
                return r;
            });
        },
        prevprogplan: function() {
            var d = aprData();
            return d && d.prevplan.length ? clone(d.prevplan) : null;
        },
        aprplos: function() {
            var d = aprData();
            return d && d.plos.length ? clone(d.plos) : null;
        },
        aprcourses: function() {
            var d = aprData();
            return d && d.courses.length ? clone(d.courses) : null;
        },
        aprkpis: function() {
            var d = aprData();
            return d && d.kpis.length ? clone(d.kpis) : null;
        },
        aprbelow: function() {
            var have = {};
            (S.data.devplan || []).forEach(function(r) {
                (r.targets || []).forEach(function(c) {
                    have[c] = true;
                });
            });
            var add = (S.data.plo_results || []).filter(function(r) {
                return r.code && !have[r.code] && r.actual !== '' && r.actual !== undefined && r.actual !== null &&
                    num(r.actual) < num(r.target === '' || r.target === undefined ? S.ctx.target : r.target);
            }).map(function(r) {
                return {targets: [r.code], area: 'PLO attainment', actions: '', responsibility: '', timeline: ''};
            });
            return add.length ? {append: add} : null;
        },
        prevplan: function() {
            var p = prevReport();
            if (!p || !p.plan || !p.plan.length) {
                return null;
            }
            return p.plan.map(function(r) {
                return {clos: r.clos, recommendation: r.recommendation, action: r.action, status: '', evidence: ''};
            });
        },
        belowtarget: function() {
            var have = {};
            (S.data.improvement || []).forEach(function(r) {
                (r.clos || []).forEach(function(c) {
                    have[c] = true;
                });
            });
            var add = belowTarget().filter(function(c) {
                return !have[c];
            }).map(function(c) {
                return {clos: [c], recommendation: '', action: [], support: []};
            });
            return add.length ? {append: add} : null;
        },
        specclos: function() {
            if (!S.ctx.spec) {
                return null;
            }
            var out = {};
            ['k', 's', 'v'].forEach(function(g) {
                out[g] = (S.ctx.spec.clos[g] || []).map(function(c) {
                    var att = isAuto('outcomes') ? attFor(c) : undefined;
                    return {code: c.code, clo: c.clo, plos: c.plos, methods: c.methods, target: S.ctx.target,
                        actual: att === undefined ? '' : att, status: '', comment: '', outcomeid: c.outcomeid || null};
                });
            });
            return out;
        }
    };

    /**
     * Table row for a course in the plan.
     *
     * @param {Object} c Column or course
     */
    function courseRow(c) {
        var sp = c.spec || {};
        return {level: sp.level || '', courseid: c.id, code: c.code, title: c.title, reqel: sp.reqel || '',
            prereq: sp.prereq || '', credits: sp.credits || '', type: sp.type || ''};
    }

    /**
     * Whether a table value has at least one filled row.
     *
     * @param {*} v Value
     */
    function hasRows(v) {
        if (Array.isArray(v)) {
            return v.length > 0;
        }
        if (v && typeof v === 'object') {
            return Object.keys(v).some(function(k) {
                return Array.isArray(v[k]) && v[k].length > 0;
            });
        }
        return false;
    }

    /**
     * Fill a table from one of its import sources.
     *
     * @param {Object} def Field definition
     * @param {string} source Import source
     * @param {boolean} ask Ask before replacing rows (the import then runs when the user confirms)
     * @param {Function} [done] Called after rows were imported
     * @returns {boolean} Whether rows were imported straight away
     */
    function runImport(def, source, ask, done) {
        var rows = importers[source] ? importers[source]() : null;
        var finish = function() {
            if (done) {
                done();
            }
            return true;
        };
        if (rows && rows.append) {
            S.data[def.key] = (Array.isArray(S.data[def.key]) ? S.data[def.key] : []).concat(rows.append);
            return finish();
        }
        if (!rows || !hasRows(rows)) {
            if (ask) {
                var nothing = ['aprbelow', 'belowtarget', 'prevplan'].indexOf(source) >= 0 ? t('fe_nothing_' + source) :
                    t('fe_nothing');
                Notification.alert(t('fe_nothingtitle'), nothing);
            }
            return false;
        }
        if (ask && hasRows(S.data[def.key])) {
            Notification.saveCancelPromise(t('fe_replacetitle'), t('fe_replacerows'), t('fe_replace'))
                .then(function() {
                    S.data[def.key] = rows;
                    return finish();
                })
                .catch(function() {
                    return false;
                });
            return false;
        }
        S.data[def.key] = rows;
        return finish();
    }

    /* ---------- tables ---------- */

    /**
     * Rows of a computed table.
     *
     * @param {Object} def Field definition
     * @param {Array} rows Rows
     */
    function computeRows(def, rows) {
        var totals = {};
        def.columns.forEach(function(c) {
            if (c.type === 'sum') {
                rows.forEach(function(r) {
                    var s = 0;
                    var any = false;
                    (c.sumof || []).forEach(function(k) {
                        if (r[k] !== '' && r[k] !== undefined && r[k] !== null) {
                            any = true;
                        }
                        s += num(r[k]);
                    });
                    r[c.key] = any ? round(s, 2) : '';
                });
            }
            if (c.type === 'prev') {
                rows.forEach(function(r) {
                    r[c.key] = prevActual(r.code);
                });
            }
            if (c.type === 'status') {
                rows.forEach(function(r) {
                    if (r.actual === '' || r.actual === undefined || r.actual === null) {
                        r[c.key] = '';
                    } else {
                        r[c.key] = num(r.actual) >= num(r.target) ? 'Achieved' : 'Not achieved';
                    }
                });
            }
        });
        def.columns.forEach(function(c) {
            if (c.total) {
                totals[c.key] = rows.reduce(function(a, r) {
                    return a + num(r[c.key]);
                }, 0);
            }
        });
        def.columns.forEach(function(c) {
            if (c.type === 'pct') {
                var tot = totals[c.pctof] || 0;
                rows.forEach(function(r) {
                    r[c.key] = (tot > 0 && r[c.pctof] !== '' && r[c.pctof] !== undefined) ?
                        round(num(r[c.pctof]) / tot * 100, 1) : '';
                });
            }
        });
        return totals;
    }

    /**
     * Render a repeating or fixed table field.
     *
     * @param {Object} def Field definition
     * @param {string} sectionKey Section key
     */
    function renderTable(def, sectionKey) {
        var mode = def.mode || 'repeat';
        var wrap = el('div', {'class': 'ncf-tablewrap'});
        var cols = def.columns;
        if (def.autoload && !(S.data[def.key] || []).some(function(r) {
            return r && Object.keys(r).some(function(k) {
                return k !== '_label' && r[k] !== '' && r[k] !== null && r[k] !== undefined;
            });
        })) {
            runImport(def, def.autoload, false);
        }
        var data = S.data[def.key];

        if (mode === 'fixed') {
            data = Array.isArray(data) ? data : [];
            def.rows.forEach(function(r, i) {
                if (!data[i]) {
                    data[i] = r.defaults ? clone(r.defaults) : {};
                }
                data[i]._label = r.label;
            });
            data.length = def.rows.length;
        } else if (mode === 'grouped') {
            data = (data && typeof data === 'object' && !Array.isArray(data)) ? data : {};
            def.groups.forEach(function(g) {
                if (!Array.isArray(data[g.key])) {
                    data[g.key] = [];
                }
            });
        } else {
            data = Array.isArray(data) ? data : [];
        }
        S.data[def.key] = data;

        var toolbar = el('div', {'class': 'ncf-toolbar'});
        (def.import || []).filter(function(imp) {
            return !imp.importer || isAuto(imp.source);
        }).forEach(function(imp) {
            toolbar.appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary',
                html: '<i class="fa fa-download" aria-hidden="true"></i> ' + imp.label,
                onclick: function() {
                    runImport(def, imp.importer || imp.source, true, function() {
                        markDirty();
                        rerenderSection(sectionKey);
                    });
                }}));
        });
        if (toolbar.childNodes.length) {
            wrap.appendChild(toolbar);
        }
        if (cols.some(function(c) {
            return c.type === 'prev';
        })) {
            var pr = prevReport();
            wrap.appendChild(el('div', {'class': 'small ncf-prevnote mb-1'}, pr ? [
                el('i', {'class': 'fa fa-history mr-1', 'aria-hidden': 'true'}),
                document.createTextNode(t('fe_prevnote', {cycle: pr.cycle || t('fe_earliercycle'), status: pr.statuslabel}) +
                    ' '),
                el('a', {href: pr.url, target: '_blank', text: t('fe_openit')})] :
                [document.createTextNode(t('fe_noprev'))]));
        }

        var table = el('table', {'class': 'table table-sm table-bordered ncf-edittable'});
        var headRow = el('tr');
        if (mode === 'fixed') {
            headRow.appendChild(el('th', {text: def.rowheader || ''}));
        } else if (mode === 'repeat') {
            headRow.appendChild(el('th', {'class': 'ncf-no', text: t('col_no')}));
        }
        cols.forEach(function(c) {
            headRow.appendChild(el('th', {text: c.label, style: c.width ? 'width:' + c.width : null}));
        });
        if (mode !== 'fixed' && !def.noadd) {
            headRow.appendChild(el('th', {'class': 'ncf-act'}, [el('span', {'class': 'sr-only', text: t('fe_actions')})]));
        }
        table.appendChild(el('thead', {}, [headRow]));
        var tbody = el('tbody');
        table.appendChild(tbody);

        if (def.emptytext && mode === 'repeat' && !data.length) {
            wrap.appendChild(el('div', {'class': 'text-muted font-italic', text: def.emptytext}));
            return wrap;
        }
        var calcCells = []; // {row, col, td}
        var allRows = [];

        /**
         * Render one table cell.
         *
         * @param {Object} c Column or course
         * @param {Object} row Row values
         * @param {string} group Data source group
         * @param {number} rowIndex Row index
         */
        function cellFor(c, row, group, rowIndex) {
            var td = el('td', {'data-label': c.label});
            if (def.key === 'clo_results' && c.key === 'actual' && attSource(row)) {
                td.title = attSource(row);
                td.classList.add('ncf-hasevidence');
            }
            if (c.type === 'code') {
                var g = (def.groups || []).filter(function(x) {
                    return x.key === group;
                })[0];
                if (g && !row.lockcode) {
                    row.code = g.prefix + (rowIndex + 1);
                }
                td.appendChild(el('span', {'class': 'ncf-code', text: row.code || ''}));
                return td;
            }
            if (c.type === 'pct' || c.type === 'sum' || c.type === 'status' || c.type === 'prev') {
                calcCells.push({row: row, col: c, td: td});
                return td;
            }
            if (c.type === 'coursepick') {
                var opts = (S.ctx.courses || []).map(function(co) {
                    return {value: String(co.id), label: co.label};
                });
                td.appendChild(selectWidget(opts, row.courseid ? String(row.courseid) : '', function(v) {
                    row.courseid = v ? parseInt(v, 10) : '';
                    var co = (S.ctx.courses || []).filter(function(x) {
                        return String(x.id) === v;
                    })[0];
                    if (co) {
                        var filled = courseRow(co);
                        Object.keys(filled).forEach(function(k) {
                            if (filled[k] !== '' || !row[k]) {
                                row[k] = filled[k];
                            }
                        });
                    }
                    markDirty();
                    rerenderSection(sectionKey);
                    S.dependents('courses');
                }, {placeholder: t('fe_pickcourse')}));
                return td;
            }
            if (c.type === 'combo' && c.multiline) {
                return outcomeCell(c, row, group, td);
            }
            var cdef = Object.assign({}, c, {id: nextId()});
            if (c.enabledby && !row[c.enabledby]) {
                cdef.disabled = true;
            }
            var w = widget(cdef, row[c.key], function(v, structural) {
                row[c.key] = v;
                markDirty();
                if (structural && (c.type === 'checkbox')) {
                    rerenderSection(sectionKey);
                }
                if (structural) {
                    S.dependents(def.key);
                }
            }, group);
            td.appendChild(w);
            return td;
        }

        /**
         * Render a cell that links a CLO to a Moodle outcome.
         *
         * @param {Object} c Column or course
         * @param {Object} row Row values
         * @param {string} group Data source group
         * @param {HTMLElement} td Cell element
         */
        function outcomeCell(c, row, group, td) {
            var ta = el('textarea', {'class': 'form-control', rows: 3, 'aria-label': c.label});
            ta.value = row[c.key] || '';
            ta.addEventListener('input', function() {
                row[c.key] = ta.value;
                markDirty();
            });
            td.appendChild(ta);
            var opts = isAuto('outcomes') ? options(c.options, group) : [];
            if (!opts.length) {
                return td;
            }
            var link = el('div', {'class': 'small mt-1'});
            /**
             * Redraw the outcome link state.
             */
            function drawLink() {
                link.innerHTML = '';
                if (row.outcomeid) {
                    link.appendChild(el('span', {'class': 'badge badge-info', title: t('fe_linkedtitle'), text: t('fe_linked')}));
                    link.appendChild(el('button', {type: 'button', 'class': 'btn btn-link btn-sm p-0 ml-1', text: t('fe_unlink'),
                        onclick: function() {
                            row.outcomeid = null;
                            markDirty();
                            drawLink();
                        }}));
                }
            }
            var sel = el('select', {'class': 'custom-select custom-select-sm mt-1', 'aria-label': t('fe_useoutcome')});
            sel.appendChild(el('option', {value: '', text: t('fe_useoutcomedots')}));
            opts.forEach(function(o) {
                sel.appendChild(el('option', {value: String(o.id), text: o.label}));
            });
            sel.addEventListener('change', function() {
                var o = opts.filter(function(x) {
                    return String(x.id) === sel.value;
                })[0];
                if (o) {
                    ta.value = o.value;
                    row[c.key] = o.value;
                    row.outcomeid = o.id;
                    markDirty();
                    drawLink();
                }
                sel.value = '';
            });
            td.appendChild(sel);
            td.appendChild(link);
            drawLink();
            return td;
        }

        /**
         * Render one table row.
         *
         * @param {Object} row Row values
         * @param {number} i Row index
         * @param {Array} rowsArr All rows
         * @param {string} group Data source group
         * @param {boolean} first First row of its group
         */
        function rowEl(row, i, rowsArr, group, first) {
            var tr = el('tr');
            if (first) {
                tr.appendChild(first);
            }
            cols.forEach(function(c) {
                tr.appendChild(cellFor(c, row, group, i));
            });
            if (mode !== 'fixed' && !def.noadd) {
                var acts = el('td', {'class': 'ncf-act'});
                if (i > 0) {
                    acts.appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-link p-0 mr-1', title: t('fe_moveup'),
                        html: '<i class="fa fa-arrow-up" aria-hidden="true"></i>', 'aria-label': t('fe_moveup'),
                        onclick: function() {
                            rowsArr.splice(i - 1, 0, rowsArr.splice(i, 1)[0]);
                            markDirty();
                            rerenderSection(sectionKey);
                            S.dependents(def.key);
                        }}));
                }
                acts.appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-link text-danger p-0',
                    title: t('fe_removerow'),
                    html: '<i class="fa fa-trash" aria-hidden="true"></i>', 'aria-label': t('fe_removerow'),
                    onclick: function() {
                        rowsArr.splice(i, 1);
                        markDirty();
                        rerenderSection(sectionKey);
                        S.dependents(def.key);
                    }}));
                tr.appendChild(acts);
            }
            allRows.push(row);
            return tr;
        }

        /**
         * Button that adds a row to a table.
         *
         * @param {Array} rowsArr All rows
         * @param {string} label Button label
         */
        function addButton(rowsArr, label) {
            return el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-primary',
                html: '<i class="fa fa-plus" aria-hidden="true"></i> ' + label,
                onclick: function() {
                    var fresh = {};
                    cols.forEach(function(c) {
                        if (c.defaultctx && S.ctx[c.defaultctx] !== undefined) {
                            fresh[c.key] = S.ctx[c.defaultctx];
                        }
                    });
                    rowsArr.push(fresh);
                    markDirty();
                    rerenderSection(sectionKey);
                }});
        }

        var ncols = cols.length + (mode === 'grouped' ? 0 : 1) + (mode !== 'fixed' && !def.noadd ? 1 : 0);
        if (mode === 'grouped') {
            def.groups.forEach(function(g) {
                tbody.appendChild(el('tr', {'class': 'ncf-group'}, [el('td', {colspan: ncols, text: g.label})]));
                var rowsArr = data[g.key];
                rowsArr.forEach(function(row, i) {
                    tbody.appendChild(rowEl(row, i, rowsArr, g.key, null));
                });
                if (!def.noadd) {
                    tbody.appendChild(el('tr', {'class': 'ncf-addrow'}, [el('td', {colspan: ncols},
                        [addButton(rowsArr, t('fe_additem', g.label.replace(/^[\d.]+\s*/, '')))])]));
                }
                if (def.noadd && !rowsArr.length) {
                    tbody.appendChild(el('tr', {}, [el('td', {colspan: ncols, 'class': 'text-muted small',
                        text: t('fe_noclos')})]));
                }
            });
        } else if (mode === 'fixed') {
            def.rows.forEach(function(r, i) {
                tbody.appendChild(rowEl(data[i], i, data, null, el('th', {text: r.label})));
            });
        } else {
            data.forEach(function(row, i) {
                tbody.appendChild(rowEl(row, i, data, null, el('td', {'class': 'ncf-no', text: (i + 1) + '.'})));
            });
            if (!def.noadd) {
                tbody.appendChild(el('tr', {'class': 'ncf-addrow'}, [el('td', {colspan: ncols},
                    [addButton(data, t('fe_addrow'))])]));
            }
        }

        var totalCells = {};
        if (def.totalrow && mode !== 'grouped') {
            var tr = el('tr', {'class': 'ncf-total'}, [el('th', {text: t('total')})]);
            cols.forEach(function(c) {
                var th = el('th');
                totalCells[c.key] = th;
                tr.appendChild(th);
            });
            if (mode !== 'fixed' && !def.noadd) {
                tr.appendChild(el('th'));
            }
            table.appendChild(el('tfoot', {}, [tr]));
        }
        var warn = el('div', {'class': 'ncf-warn small text-danger'});

        /**
         * Refresh the computed values.
         */
        function update() {
            var totals = computeRows(def, allRows);
            calcCells.forEach(function(cc) {
                var v = cc.row[cc.col.key];
                cc.td.innerHTML = '';
                if (cc.col.type === 'prev') {
                    if (v === '' || v === undefined) {
                        cc.td.appendChild(el('span', {'class': 'text-muted', text: '-'}));
                    } else {
                        cc.td.appendChild(el('span', {'class': 'ncf-calc', text: v + '%'}));
                        var a = cc.row.actual;
                        if (a !== '' && a !== undefined && a !== null) {
                            var d = round(num(a) - num(v), 1);
                            cc.td.appendChild(el('div', {'class': 'small ' + (d > 0 ? 'text-success' : (d < 0
                                ? 'text-danger' : 'text-muted')),
                                title: t('fe_change'),
                                text: d > 0 ? '\u25B2 +' + d : (d < 0 ? '\u25BC ' + d : '= 0')}));
                        }
                    }
                } else if (cc.col.type === 'status') {
                    if (v) {
                        cc.td.appendChild(el('span', {'class': 'badge ' + (v === 'Achieved' ? 'badge-success' : 'badge-danger'),
                            text: valueLabel(v)}));
                    }
                } else {
                    cc.td.appendChild(el('span', {'class': 'ncf-calc', text: v === '' ? '' : v + (cc.col.type === 'pct'
                        ? '%' : '')}));
                }
            });
            Object.keys(totalCells).forEach(function(k) {
                var c = cols.filter(function(x) {
                    return x.key === k;
                })[0];
                if (c.total) {
                    totalCells[k].textContent = round(totals[k] || 0, 2) + (c.suffix || '');
                } else if (c.type === 'pct') {
                    totalCells[k].textContent = (totals[c.pctof] || 0) > 0 ? '100%' : '';
                }
            });
            var msgs = [];
            Object.keys(def.musttotal || {}).forEach(function(k) {
                var tot = round(totals[k] || 0, 2);
                if (allRows.length && tot !== def.musttotal[k]) {
                    var c = cols.filter(function(x) {
                        return x.key === k;
                    })[0];
                    msgs.push(t('fe_musttotal', {label: c.label, total: def.musttotal[k] + (c.suffix || ''), now: tot}));
                    if (totalCells[k]) {
                        totalCells[k].classList.add('text-danger');
                    }
                } else if (totalCells[k]) {
                    totalCells[k].classList.remove('text-danger');
                }
            });
            warn.textContent = msgs.join(' ');
        }
        pushUpdater(update);
        wrap.appendChild(el('div', {'class': 'table-responsive'}, [table]));
        wrap.appendChild(warn);
        update();
        return wrap;
    }

    /* ---------- grade distribution ---------- */

    /**
     * Render the grade distribution table.
     *
     * @param {Object} def Field definition
     * @param {string} sectionKey Section key
     */
    function renderGradeDist(def, sectionKey) {
        var v = S.data[def.key] && S.data[def.key].counts ? S.data[def.key] : {counts: {}};
        S.data[def.key] = v;
        var all = def.grades.concat(def.statuses);
        var wrap = el('div');
        if (!isAuto('grades')) {
            wrap.appendChild(el('p', {'class': 'small text-muted',
                text: t('fe_manualgrades')}));
        }
        wrap.appendChild(el('div', {'class': 'ncf-toolbar' + (isAuto('grades') ? '' : ' d-none')}, [el('button', {type: 'button',
            'class': 'btn btn-sm btn-outline-secondary',
            onclick: function() {
                if (!S.ctx.gradedist) {
                    Notification.alert(t('fe_gradebook'), t('fe_nogradebook'));
                    return;
                }
                Notification.saveCancelPromise(t('fe_calctitle'), t('fe_calcreplace'), t('fe_replace'))
                    .then(function() {
                        S.data[def.key] = clone(S.ctx.gradedist);
                        markDirty();
                        rerenderSection(sectionKey);
                        return true;
                    })
                    .catch(function() {
                        return false;
                    });
            }}, [el('i', {'class': 'fa fa-calculator', 'aria-hidden': 'true'}), ' ' + t('fe_calcgrades')])]));
        var h1 = el('tr', {}, [el('th', {rowspan: 2}), el('th', {colspan: def.grades.length, text: t('gd_grades')}),
            el('th', {colspan: def.statuses.length, text: t('gd_statuses')})]);
        var h2 = el('tr');
        var r1 = el('tr', {}, [el('th', {text: t('gd_students')})]);
        var r2 = el('tr', {}, [el('th', {text: t('gd_percentage')})]);
        var pcts = {};
        all.forEach(function(k) {
            h2.appendChild(el('th', {text: valueLabel(k)}));
            var input = el('input', {type: 'number', min: 0, step: 1, 'class': 'form-control form-control-sm ncf-num',
                'aria-label': valueLabel(k), value: v.counts[k] === undefined ? '' : v.counts[k]});
            input.addEventListener('input', function() {
                v.counts[k] = input.value;
                markDirty();
            });
            r1.appendChild(el('td', {}, [input]));
            pcts[k] = el('td', {'class': 'ncf-calc'});
            r2.appendChild(pcts[k]);
        });
        var info = el('div', {'class': 'small mt-1'});
        /**
         * Refresh the computed values.
         */
        function update() {
            var base = num(S.data.students_start);
            var gsum = def.grades.reduce(function(a, k) {
                return a + num(v.counts[k]);
            }, 0);
            if (base <= 0) {
                base = gsum;
            }
            all.forEach(function(k) {
                var n = v.counts[k];
                pcts[k].textContent = (n !== '' && n !== undefined && base > 0) ? round(num(n) / base * 100, 1) + '%' : '';
            });
            var started = num(S.data.students_start);
            info.className = 'small mt-1 ' + (started && gsum !== started ? 'text-warning' : 'text-muted');
            info.textContent = started ? t('fe_lettergradesof', {n: gsum, started: started}) : t('fe_lettergrades', gsum);
        }
        pushUpdater(update);
        wrap.appendChild(el('div', {'class': 'table-responsive'}, [el('table',
            {'class': 'table table-sm table-bordered ncf-edittable ncf-gradedist'},
            [el('thead', {}, [h1, h2]), el('tbody', {}, [r1, r2])])]));
        wrap.appendChild(info);
        update();
        return wrap;
    }

    /* ---------- PLO mapping matrix ---------- */

    /**
     * Render a matrix (rows by columns) field.
     *
     * @param {Object} def Field definition
     */
    function renderMatrix(def) {
        var plos = S.data[def.colsfrom] || {};
        var groups = [['k', t('domain_k')], ['s', t('domain_s')], ['v', t('domain_v')]];
        var cols = [];
        var h1 = el('tr', {}, [el('th', {rowspan: 2, text: t('matrix_coursecode')})]);
        var h2 = el('tr');
        groups.forEach(function(g) {
            var codes = (plos[g[0]] || []).map(function(p) {
                return p.code;
            }).filter(Boolean);
            if (!codes.length) {
                return;
            }
            h1.appendChild(el('th', {colspan: codes.length, text: g[1]}));
            codes.forEach(function(c) {
                var plo = (plos[g[0]] || []).filter(function(p) {
                    return p.code === c;
                })[0];
                h2.appendChild(el('th', {text: c, title: plo ? plo.text : ''}));
                cols.push(c);
            });
        });
        var rows = (S.data[def.rowsfrom] || []).filter(function(r) {
            return r.code || r.title;
        });
        if (!cols.length || !rows.length) {
            return el('div', {'class': 'alert alert-info', text: t('fe_matrixempty')});
        }
        var m = S.data[def.key] && typeof S.data[def.key] === 'object' && !Array.isArray(S.data[def.key]) ?
            S.data[def.key] : {};
        S.data[def.key] = m;
        var tbody = el('tbody');
        rows.forEach(function(r) {
            var key = r.code ? r.code : ((r.code || '') + ' ' + (r.title || '')).trim();
            m[key] = m[key] || {};
            var tr = el('tr', {}, [el('th', {text: ((r.code || '') + ' ' + (r.title || '')).trim()})]);
            cols.forEach(function(c) {
                var s = selectWidget(toOpts(def.options), m[key][c] || '', function(v) {
                    m[key][c] = v;
                    s.className = 'custom-select custom-select-sm ncf-mx ncf-mx-' + (v || 'none');
                    markDirty();
                }, {placeholder: '-'});
                s.className = 'custom-select custom-select-sm ncf-mx ncf-mx-' + (m[key][c] || 'none');
                s.setAttribute('aria-label', r.code + ' ' + c);
                tr.appendChild(el('td', {}, [s]));
            });
            tbody.appendChild(tr);
        });
        return el('div', {'class': 'table-responsive'}, [el('table',
            {'class': 'table table-sm table-bordered ncf-edittable ncf-matrix'},
            [el('thead', {}, [h1, h2]), tbody])]);
    }

    /* ---------- sections ---------- */

    /**
     * Whether a field is shown under its show-if rule.
     *
     * @param {Object} f Field definition
     */
    function fieldVisible(f) {
        if (!f.showif) {
            return true;
        }
        var v = S.data[f.showif.field];
        if (f.showif.empty) {
            return !isFilled(v);
        }
        if (f.showif.has) {
            return Array.isArray(v) && v.indexOf(f.showif.has) >= 0;
        }
        return isFilled(v);
    }

    /**
     * Whether a table field has content.
     *
     * @param {Object} f Field definition
     * @param {*} v Value
     */
    function tableFilled(f, v) {
        var rows = [];
        if (f.mode === 'grouped') {
            Object.keys(v || {}).forEach(function(k) {
                rows = rows.concat(v[k] || []);
            });
        } else {
            rows = v || [];
        }
        return rows.some(function(r) {
            return Object.keys(r || {}).some(function(k) {
                return ['code', '_label', 'percent', 'status'].indexOf(k) < 0 && isFilled(r[k]);
            });
        });
    }

    /**
     * Whether a field has content.
     *
     * @param {Object} f Field definition
     */
    function fieldFilled(f) {
        var v = S.data[f.key];
        if (f.type === 'table') {
            return tableFilled(f, v);
        }
        if (f.type === 'gradedist') {
            return !!(v && v.counts && Object.keys(v.counts).some(function(k) {
                return v.counts[k] !== '' && v.counts[k] !== undefined;
            }));
        }
        return isFilled(v);
    }

    /**
     * Completion status of a section.
     *
     * @param {Object} sec Section definition
     */
    function sectionStatus(sec) {
        var req = sec.fields.filter(function(f) {
            return f.required && fieldVisible(f);
        });
        var done = req.filter(fieldFilled).length;
        return {req: req.length, done: done};
    }

    /**
     * Render a field of a section.
     *
     * @param {Object} f Field definition
     * @param {Object} sec Section definition
     */
    function renderField(f, sec) {
        if (!fieldVisible(f)) {
            return null;
        }
        var id = nextId();
        var box = el('div', {'class': 'ncf-field ' + (f.width === 'half' ? 'col-md-6' : 'col-12'), 'data-key': f.key});
        if (f.label && ['approval', 'speclinks'].indexOf(f.type) < 0) {
            var lbl = el('label', {'for': id, 'class': 'ncf-label', text: f.label});
            if (f.required) {
                lbl.appendChild(el('span', {'class': 'text-danger ml-1', title: t('fe_required'), text: '*'}));
            }
            box.appendChild(lbl);
        }
        var w;
        switch (f.type) {
            case 'table':
                w = renderTable(f, sec.key);
                break;
            case 'gradedist':
                w = renderGradeDist(f, sec.key);
                break;
            case 'matrix':
                w = renderMatrix(f);
                break;
            case 'approval':
                w = el('div', {'class': 'alert alert-secondary mb-0',
                    text: t('fe_approvalnote')});
                break;
            case 'speclinks':
                var links = (S.ctx.courses || []).filter(function(c) {
                    return c.spec && c.spec.status === 'approved' && c.spec.program === S.data.program;
                });
                w = links.length ? el('ul', {}, links.map(function(c) {
                    return el('li', {text: c.label});
                })) : el('div', {'class': 'text-muted', text: t('nospecs')});
                break;
            default:
                w = widget(Object.assign({}, f, {id: id}), S.data[f.key], function(v, structural) {
                    S.data[f.key] = v;
                    markDirty();
                    if (structural) {
                        S.dependents(f.key);
                    }
                    refreshToc();
                });
        }
        box.appendChild(w);
        if (f.help) {
            box.appendChild(el('small', {'class': 'form-text text-muted', text: f.help}));
        }
        if (carried(f.key)) {
            var m = {key: f.key, sec: sec.key, box: box, el: el('div', {'class': 'ncf-carrymark'})};
            box.insertBefore(m.el, box.firstChild);
            CARRY.push(m);
            drawCarry(m);
        }
        return box;
    }

    /**
     * Render the fields of a section into its body.
     *
     * @param {Object} sec Section definition
     * @param {HTMLElement} body Section body
     */
    function renderSectionBody(sec, body) {
        body.innerHTML = '';
        S.rendering = sec.key;
        S.updaters[sec.key] = [];
        if (S.notes[sec.key]) {
            body.appendChild(el('div', {'class': 'alert alert-warning'}, [el('strong', {text: t('fe_reviewernote') + ' '}),
                document.createTextNode(S.notes[sec.key])]));
        }
        if (sec.note) {
            body.appendChild(el('p', {'class': 'text-muted small', text: sec.note}));
        }
        var row = el('div', {'class': 'form-row'});
        sec.fields.forEach(function(f) {
            var n = renderField(f, sec);
            if (n) {
                row.appendChild(n);
            }
        });
        body.appendChild(row);
        S.rendering = null;
    }

    /**
     * Render a section again after its dependencies changed.
     *
     * @param {string} key Section key
     */
    function rerenderSection(key) {
        var item = S.sectionEls[key];
        if (!item) {
            return;
        }
        renderSectionBody(item.sec, item.body);
        runUpdaters();
        refreshToc();
    }

    /* ---------- carried over from the previous version ---------- */

    var CARRY = [];
    var carryBanner = null;

    /**
     * Whether a section was carried over from last year.
     *
     * @param {string} key Section key
     */
    function carried(key) {
        return !!(S.basis && S.basis.data && key.charAt(0) !== '_' && isFilled(S.basis.data[key]));
    }

    /**
     * Carry-over state of a section (unchanged, confirmed or edited).
     *
     * @param {string} key Section key
     */
    function carryState(key) {
        if (!same(S.data[key], S.basis.data[key])) {
            return 'updated';
        }
        return (S.data._confirmed || []).indexOf(key) >= 0 ? 'checked' : 'carried';
    }

    /**
     * Draw the carry-over marker of a section.
     *
     * @param {Object} m Marker element and state
     */
    function drawCarry(m) {
        var st = carryState(m.key);
        m.box.classList.toggle('ncf-carried', st === 'carried');
        m.el.innerHTML = '';
        var v = 'v' + (S.basis.version || '');
        if (st === 'carried') {
            m.el.appendChild(el('span', {'class': 'badge badge-warning', title: t('fe_copiedfrom', S.basis.label),
                text: t('fe_fromcheck', v)}));
            m.el.appendChild(el('button', {type: 'button', 'class': 'btn btn-link btn-sm p-0 ml-2', text: t('fe_stillcorrect'),
                onclick: function() {
                    S.data._confirmed = (S.data._confirmed || []).concat([m.key]);
                    markDirty();
                }}));
        } else if (st === 'checked') {
            m.el.appendChild(el('span', {'class': 'badge badge-light border', text: '\u2713 ' + t('fe_checkedsame', v)}));
        } else {
            m.el.appendChild(el('span', {'class': 'badge badge-info', text: t('fe_updatedsince', v)}));
        }
    }

    /**
     * Count carried-over sections by state.
     */
    function carryCounts() {
        var c = {carried: 0, checked: 0, updated: 0, bysec: {}};
        CARRY.forEach(function(m) {
            var st = carryState(m.key);
            c[st]++;
            if (st === 'carried') {
                c.bysec[m.sec] = (c.bysec[m.sec] || 0) + 1;
            }
        });
        return c;
    }

    /**
     * Refresh the carry-over markers and banner.
     */
    function refreshCarry() {
        if (!S.basis) {
            return;
        }
        CARRY = CARRY.filter(function(m) {
            return document.body.contains(m.el);
        });
        CARRY.forEach(drawCarry);
        var c = carryCounts();
        if (carryBanner) {
            carryBanner.textContent = t('fe_carrycount', c);
            carryBanner.className = 'badge ' + (c.carried ? 'badge-warning' : 'badge-success') + ' ncf-carrycount';
        }
        Object.keys(tocItems).forEach(function(k) {
            var pill = tocItems[k].querySelector('.ncf-tocpill');
            if (pill) {
                pill.textContent = c.bysec[k] ? t('fe_tocheck', c.bysec[k]) : '';
                pill.style.display = c.bysec[k] ? '' : 'none';
            }
        });
    }

    /**
     * Banner naming the document this form started from.
     */
    function renderBasisBanner() {
        carryBanner = el('span', {'class': 'badge badge-warning ncf-carrycount'});
        var kids = [el('i', {'class': 'fa fa-clone mr-2', 'aria-hidden': 'true'}),
            el('a', {href: S.basis.url, target: '_blank', text: S.basis.label}),
            document.createTextNode(' ' + t('fe_basisbanner') + ' '), carryBanner];
        if (S.freshurl) {
            kids.push(el('a', {href: S.freshurl, 'class': 'ml-3 small', text: t('fe_startblank')}));
        }
        return el('div', {'class': 'alert alert-info ncf-basisbanner'}, kids);
    }

    /* ---------- table of contents & progress ---------- */

    var tocItems = {};
    var progressBar = null;
    var progressText = null;

    /**
     * Refresh the section list and progress bar.
     */
    function refreshToc() {
        var totalReq = 0;
        var totalDone = 0;
        S.schema.sections.forEach(function(sec) {
            var st = sectionStatus(sec);
            totalReq += st.req;
            totalDone += st.done;
            var item = tocItems[sec.key];
            if (!item) {
                return;
            }
            var badge = item.querySelector('.ncf-tocstate');
            if (st.req === 0) {
                badge.className = 'ncf-tocstate ncf-opt';
                badge.title = t('fe_optional');
            } else if (st.done === st.req) {
                badge.className = 'ncf-tocstate ncf-done';
                badge.title = t('fe_complete');
            } else {
                badge.className = 'ncf-tocstate ncf-todo';
                badge.title = t('fe_requireditems', {done: st.done, req: st.req});
            }
        });
        var pct = totalReq ? Math.round(totalDone / totalReq * 100) : 100;
        if (progressBar) {
            progressBar.style.width = pct + '%';
            progressBar.setAttribute('aria-valuenow', pct);
            progressText.textContent = t('fe_progress', pct);
        }
    }

    /* ---------- validation ---------- */

    /**
     * Check the form before submitting and list the problems.
     */
    function validate() {
        var problems = [];
        var secByKey = {};
        S.schema.sections.forEach(function(sec) {
            sec.fields.forEach(function(f) {
                secByKey[f.key] = sec;
            });
        });
        if (secByKey.improvement && secByKey.clo_results) {
            var have = {};
            (S.data.improvement || []).forEach(function(r) {
                (r.clos || []).forEach(function(c) {
                    have[c] = true;
                });
            });
            belowTarget().forEach(function(c) {
                if (!have[c]) {
                    problems.push({sec: secByKey.improvement, text: t('fe_val_improvement', c)});
                }
            });
        }
        if (secByKey.devplan && secByKey.plo_results) {
            var hv = {};
            (S.data.devplan || []).forEach(function(r) {
                (r.targets || []).forEach(function(c) {
                    hv[c] = true;
                });
            });
            (S.data.plo_results || []).forEach(function(r) {
                if (r.code && !hv[r.code] && r.actual !== '' && r.actual !== undefined && r.actual !== null &&
                        num(r.actual) < num(r.target === '' || r.target === undefined ? S.ctx.target : r.target)) {
                    problems.push({sec: secByKey.devplan, text: t('fe_val_devplan', r.code)});
                }
            });
        }
        if (secByKey.apr_followup) {
            (S.data.apr_followup || []).forEach(function(r, i) {
                if (!r.status) {
                    problems.push({sec: secByKey.apr_followup, text: t('fe_val_aprfollowup', i + 1)});
                }
            });
        }
        if (secByKey.followup) {
            (S.data.followup || []).forEach(function(r, i) {
                if (!r.status) {
                    problems.push({sec: secByKey.followup, text: t('fe_val_followup', i + 1)});
                }
            });
        }
        S.schema.sections.forEach(function(sec) {
            sec.fields.forEach(function(f) {
                if (f.required && fieldVisible(f) && !fieldFilled(f)) {
                    problems.push({sec: sec, text: sec.title + ': ' + (f.label || t('fe_val_table'))});
                }
                if (f.type === 'table' && f.musttotal && fieldVisible(f) && tableFilled(f, S.data[f.key])) {
                    Object.keys(f.musttotal).forEach(function(k) {
                        var sum = round((S.data[f.key] || []).reduce(function(a, r) {
                            return a + num(r[k]);
                        }, 0), 2);
                        if (sum !== f.musttotal[k]) {
                            problems.push({sec: sec,
                                text: sec.title + ': ' + t('fe_val_total', {total: f.musttotal[k], now: sum})});
                        }
                    });
                }
            });
        });
        return problems;
    }

    /* ---------- init ---------- */

    /**
     * Fill the fields that come from Moodle.
     */
    function applyAuto() {
        S.schema.sections.forEach(function(sec) {
            sec.fields.forEach(function(f) {
                var cur = S.data[f.key];
                if (f.source && !isAuto(f.source)) {
                    if (f.default !== undefined && !isFilled(cur)) {
                        S.data[f.key] = f.default;
                    }
                    return;
                }
                if (f.auto && !isFilled(cur) && S.ctx.auto[f.auto] !== undefined && S.ctx.auto[f.auto] !== null &&
                        S.ctx.auto[f.auto] !== '') {
                    S.data[f.key] = S.ctx.auto[f.auto];
                } else if (f.default !== undefined && !isFilled(cur)) {
                    S.data[f.key] = f.default;
                }
                if (f.autoimport && !hasRows(S.data[f.key])) {
                    runImport(f, f.autoimport, false);
                }
                if (f.type === 'gradedist' && !S.data[f.key] && S.ctx.gradedist) {
                    S.data[f.key] = clone(S.ctx.gradedist);
                }
            });
        });
    }

    /**
     * Fields filled from a data source group.
     *
     * @param {string} group Data source group
     */
    function fieldsWithSource(group) {
        var list = [];
        S.schema.sections.forEach(function(sec) {
            sec.fields.forEach(function(f) {
                if (f.source === group) {
                    list.push(f);
                }
            });
        });
        return list;
    }

    /**
     * Whether two values are equal.
     *
     * @param {*} a First value
     * @param {*} b Second value
     */
    function same(a, b) {
        return JSON.stringify(a) === JSON.stringify(b);
    }

    /**
     * Switch a group to manual: clear values that are still exactly what Moodle filled in.
     *
     * @param {string} group Data source group
     */
    function toManual(group) {
        fieldsWithSource(group).forEach(function(f) {
            var cur = S.data[f.key];
            if (f.auto && S.ctx.auto[f.auto] !== undefined && same(cur, S.ctx.auto[f.auto])) {
                S.data[f.key] = '';
            }
            if (f.autoimport && importers[f.autoimport]) {
                var imported = importers[f.autoimport]();
                if (imported && same(cur, imported)) {
                    S.data[f.key] = Array.isArray(imported) ? [] : {};
                }
            }
            if (f.type === 'gradedist' && S.ctx.gradedist && same(cur, S.ctx.gradedist)) {
                S.data[f.key] = {counts: {}};
            }
        });
        if (group === 'outcomes') {
            ['clos', 'clo_results'].forEach(function(key) {
                var g = S.data[key];
                if (!g || typeof g !== 'object') {
                    return;
                }
                Object.keys(g).forEach(function(k) {
                    (g[k] || []).forEach(function(r) {
                        if (key === 'clo_results' && attFor(r) !== undefined && String(r.actual) === String(attFor(r))) {
                            r.actual = '';
                        }
                        if (key === 'clos') {
                            r.outcomeid = null;
                        }
                    });
                });
            });
        }
    }

    /**
     * Switch a group to Moodle: fill whatever is still empty.
     *
     * @param {string} group Data source group
     */
    function toAuto(group) {
        fieldsWithSource(group).forEach(function(f) {
            var cur = S.data[f.key];
            if (f.auto && !isFilled(cur) && S.ctx.auto[f.auto] !== undefined && S.ctx.auto[f.auto] !== '') {
                S.data[f.key] = S.ctx.auto[f.auto];
            }
            if (f.autoimport && !hasRows(cur)) {
                runImport(f, f.autoimport, false);
            }
            if (f.type === 'gradedist' && S.ctx.gradedist && !(cur && cur.counts && Object.keys(cur.counts).some(function(k) {
                return cur.counts[k] !== '' && cur.counts[k] !== undefined;
            }))) {
                S.data[f.key] = clone(S.ctx.gradedist);
            }
        });
        if (group === 'outcomes' && S.data.clo_results) {
            Object.keys(S.data.clo_results).forEach(function(k) {
                (S.data.clo_results[k] || []).forEach(function(r) {
                    if ((r.actual === '' || r.actual === undefined) && attFor(r) !== undefined) {
                        r.actual = attFor(r);
                    }
                });
            });
        }
    }

    /**
     * Render the panel that chooses Moodle or manual entry per data source.
     */
    function renderSourcePanel() {
        var av = S.ctx.available || {};
        var card = el('div', {'class': 'card ncf-sourcecard mb-3'});
        card.appendChild(el('div', {'class': 'card-header ncf-sourcehead'}, [
            el('strong', {text: t('fe_srchead')}),
            el('span', {'class': 'small ml-2', text: t('fe_srchelp')})
        ]));
        var body = el('div', {'class': 'card-body py-2'});
        SOURCES.filter(function(src) {
            return (S.schema.sources || []).indexOf(src.key) >= 0;
        }).forEach(function(src) {
            var row = el('div', {'class': 'ncf-sourcerow'});
            var info = el('div', {'class': 'ncf-sourceinfo'}, [el('div', {'class': 'font-weight-bold', text: t(src.label)}),
                el('div', {'class': 'small text-muted', text: t(src.help)})]);
            if (av[src.key] === false) {
                info.appendChild(el('div', {'class': 'small text-warning',
                    text: t(src.key === 'grades' ? 'fe_nogradeitems' : 'fe_nooutcomes')}));
            }
            if (src.key === 'outcomes' && S.ctx.setupurl) {
                info.appendChild(el('a', {'class': 'small', href: S.ctx.setupurl, target: '_blank'},
                    [el('i', {'class': 'fa fa-magic', 'aria-hidden': 'true'}),
                    ' ' + t(av.outcomes === false ? 'fe_setupoutcomes' : 'fe_checkactivities')]));
            }
            var group = el('div', {'class': 'btn-group btn-group-sm ncf-sourcetoggle', role: 'group',
                'aria-label': t(src.label)});
            [['auto', t('fe_frommoodle')], ['manual', t('fe_manual')]].forEach(function(opt) {
                var active = (isAuto(src.key) ? 'auto' : 'manual') === opt[0];
                group.appendChild(el('button', {type: 'button', 'class': 'btn ' + (active ? 'btn-primary'
                    : 'btn-outline-secondary'),
                    'aria-pressed': active ? 'true' : 'false', text: opt[1],
                    onclick: function() {
                        if (active) {
                            return;
                        }
                        S.data._source = S.data._source || {};
                        S.data._source[src.key] = opt[0];
                        if (opt[0] === 'manual') {
                            toManual(src.key);
                        } else {
                            toAuto(src.key);
                        }
                        markDirty();
                        var panel = renderSourcePanel();
                        card.parentNode.replaceChild(panel, card);
                        Object.keys(S.sectionEls).forEach(function(k) {
                            rerenderSection(k);
                        });
                    }}));
            });
            row.appendChild(info);
            row.appendChild(group);
            body.appendChild(row);
        });
        card.appendChild(body);
        return card;
    }

    /**
     * Start the form engine: load its language strings, then build the form.
     */
    function init() {
        if (!document.getElementById('ncf-config')) {
            return;
        }
        Str.get_strings(STRINGS.map(function(k) {
            return {key: k, component: 'local_ncaaaforms'};
        })).then(function(values) {
            STRINGS.forEach(function(k, i) {
                STR[k] = values[i];
            });
            start();
            return true;
        }).catch(Notification.exception);
    }

    /**
     * Build the form.
     */
    function start() {
        var cfgEl = document.getElementById('ncf-config');
        var root = document.getElementById('ncf-root');
        var form = document.getElementById('ncf-form');
        if (!cfgEl || !root || !form) {
            return;
        }
        var cfg = JSON.parse(cfgEl.textContent);
        S.schema = cfg.schema;
        S.data = cfg.data && !Array.isArray(cfg.data) ? cfg.data : {};
        S.ctx = cfg.ctx;
        S.isnew = cfg.isnew;
        S.notes = cfg.notes || {};
        S.basis = cfg.basis || null;
        S.freshurl = cfg.freshurl || '';
        if (S.schema.sources && !S.data._source) {
            S.data._source = defaultSources();
        }
        if (S.isnew) {
            applyAuto();
        }

        // Which sections depend on which keys.
        var deps = {};
        S.schema.sections.forEach(function(sec) {
            var keys = (sec.dependson || []).slice();
            sec.fields.forEach(function(f) {
                if (f.showif) {
                    keys.push(f.showif.field);
                }
            });
            keys.forEach(function(k) {
                deps[k] = deps[k] || [];
                if (deps[k].indexOf(sec.key) < 0) {
                    deps[k].push(sec.key);
                }
            });
        });
        S.dependents = function(key) {
            (deps[key] || []).forEach(function(sk) {
                // Do not rebuild the section the user is typing in.
                var item = S.sectionEls[sk];
                if (item && !item.card.contains(document.activeElement)) {
                    rerenderSection(sk);
                } else if (item) {
                    item.card.addEventListener('focusout', function once() {
                        item.card.removeEventListener('focusout', once);
                        setTimeout(function() {
                            if (!item.card.contains(document.activeElement)) {
                                rerenderSection(sk);
                            }
                        }, 0);
                    });
                }
            });
        };

        // Layout.
        var layout = el('div', {'class': 'row'});
        var side = el('nav', {'class': 'col-lg-3 ncf-side', 'aria-label': t('fe_sections')});
        var main = el('div', {'class': 'col-lg-9'});
        layout.appendChild(side);
        layout.appendChild(main);

        progressBar = el('div', {'class': 'progress-bar', role: 'progressbar', 'aria-valuemin': 0, 'aria-valuemax': 100,
            style: 'width:0%'});
        progressText = el('div', {'class': 'small text-muted mt-1'});
        var toc = el('ul', {'class': 'ncf-toc list-unstyled'});
        var sideInner = el('div', {'class': 'ncf-sideinner'}, [
            el('div', {'class': 'progress'}, [progressBar]), progressText, toc]);
        side.appendChild(sideInner);

        S.schema.sections.forEach(function(sec) {
            var body = el('div', {'class': 'card-body'});
            var card = el('section', {'class': 'card ncf-card mb-3', id: 'ncf-sec-' + sec.key}, [
                el('h3', {'class': 'card-header ncf-cardhead', text: sec.title}), body]);
            main.appendChild(card);
            var item = {sec: sec, body: body, card: card};
            S.sectionEls[sec.key] = item;
            renderSectionBody(sec, body);

            var link = el('a', {href: '#ncf-sec-' + sec.key, text: sec.title.replace(/\s*\(cover page\)/, ''),
                onclick: function(e) {
                    e.preventDefault();
                    card.scrollIntoView({behavior: 'smooth', block: 'start'});
                }});
            var li = el('li', {}, [el('span', {'class': 'ncf-tocstate'}), link,
                el('span', {'class': 'badge badge-warning ml-1 ncf-tocpill', style: 'display:none'})]);
            if (S.notes[sec.key]) {
                li.appendChild(el('i', {'class': 'fa fa-comment text-warning ml-1', title: t('fe_reviewernote')}));
            }
            tocItems[sec.key] = li;
            toc.appendChild(li);
        });
        root.innerHTML = '';
        if (S.basis) {
            root.appendChild(renderBasisBanner());
        }
        if (S.schema.sources) {
            root.appendChild(renderSourcePanel());
        }
        root.appendChild(layout);
        pushUpdater(refreshCarry);
        runUpdaters();
        refreshToc();
        refreshCarry();
        root.addEventListener('click', function() {
            setTimeout(refreshCarry, 0);
        });

        root.addEventListener('input', function() {
            refreshToc();
        });
        root.addEventListener('change', function() {
            refreshToc();
        });

        var hidden = document.getElementById('ncf-data');
        var clicked = null;
        form.querySelectorAll('button[name="action"]').forEach(function(b) {
            b.addEventListener('click', function() {
                clicked = b.value;
            });
        });
        form.addEventListener('submit', function(e) {
            runUpdaters();
            if (clicked === 'submit') {
                var problems = validate();
                var box = document.getElementById('ncf-errors');
                if (problems.length) {
                    e.preventDefault();
                    box.innerHTML = '';
                    box.appendChild(el('strong', {text: t('fe_fixitems')}));
                    box.appendChild(el('ul', {'class': 'mb-0'}, problems.map(function(p) {
                        return el('li', {}, [el('a', {href: '#ncf-sec-' + p.sec.key, text: p.text})]);
                    })));
                    box.style.display = 'block';
                    box.scrollIntoView({behavior: 'smooth'});
                    return;
                }
                if (!S.confirmed) {
                    e.preventDefault();
                    var cc = S.basis ? carryCounts() : null;
                    var extra = cc && cc.carried ? t('fe_unchecked', cc.carried) + ' ' : '';
                    Notification.saveCancelPromise(t('fe_submittitle'), extra + t('fe_submitconfirm'), t('fe_submit'))
                        .then(function() {
                            S.confirmed = true;
                            var act = el('input', {type: 'hidden', name: 'action', value: 'submit'});
                            form.appendChild(act);
                            hidden.value = JSON.stringify(S.data);
                            S.dirty = false;
                            form.submit();
                            return true;
                        })
                        .catch(function() {
                            return false;
                        });
                    return;
                }
            }
            hidden.value = JSON.stringify(S.data);
            S.dirty = false;
        });
        window.addEventListener('beforeunload', function(e) {
            if (S.dirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        // New documents have pre-filled values that are not yet saved.
        S.dirty = !!S.isnew;
    }

    return {init: init};
});
