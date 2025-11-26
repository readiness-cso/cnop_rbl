const tabButtons = document.querySelectorAll('.sheet-tab');
const panels = document.querySelectorAll('.sheet-panel');
const UPDATE_ENDPOINT = '/api/update-row';
const FROZEN_COLUMNS = 4;
const scrollSyncUpdaters = new Map();
const CAN_EDIT = document.body?.dataset?.canEdit === '1';
const editModal = CAN_EDIT ? document.querySelector('[data-edit-modal]') : null;
const editFieldsContainer = CAN_EDIT ? document.querySelector('[data-edit-fields]') : null;
const editStatus = CAN_EDIT ? document.querySelector('[data-edit-status]') : null;
const editForm = CAN_EDIT ? document.querySelector('[data-edit-form]') : null;
const editCloseButtons = CAN_EDIT ? document.querySelectorAll('[data-edit-close], [data-edit-cancel]') : [];
const tableStates = new Map();
const VIRTUAL_BATCH_SIZE = 200;
const normalizeMilestone = (value) => (value ?? '')
    .toString()
    .toLowerCase()
    .replace(/^\s*\d+\s*\.?\s*/, '')
    .replace(/\s+/g, ' ')
    .trim();
const USER_DIVISION = (document.body?.dataset?.division || '').toLowerCase();

const determineDivisionGroup = (division) => {
    if (!division) {
        return 'default';
    }
    if (division.includes('did')) {
        return 'did';
    }
    if (division.includes('ed')) {
        return 'ed';
    }
    if (division.includes('dws')) {
        return 'dws';
    }
    if (division.includes('rws')) {
        return 'rws';
    }
    if (division.includes('cso')) {
        return 'cso';
    }
    if (division.includes('mso')) {
        return 'mso';
    }
    return 'default';
};

const ISSUE_STATUS_SET = new Set([
    '09. L0 - Ready Terkendala',
    '0. Issue',
    '0. Hold',
    '0. Drop',
].map(normalizeMilestone));

const OA_STATUS_SET = new Set(['14. On Air'].map(normalizeMilestone));
const OFFICIAL_MILESTONE_SET = new Set([
    'L0-Assessment',
    'L0-Procurement',
    'L0-Wait Inhand',
    'L0-Survey',
    'L0-DRM',
    'L0-Perizinan',
    'L0-Material Preparation',
    'L0-Material Delivery',
    'L0-Progress FO',
    'L0-Progress Radio',
    'L0-Ready Terkendala',
    'L0-Ready',
    'L1-Ready',
    'L2-Ready',
    'L3-OA Confirmation',
    'On Air',
    'Issue',
    'Hold',
    'Drop',
].map(normalizeMilestone));

const ONGOING_RULES = {
    did: [
        '01. L0 - Assessment',
        '02. L0 - Procurement',
        '02. L0 - Wait Inhand',
        '03. L0 - Survey',
        '04. L0 - DRM',
        '05. L0 - Perizinan',
        '06. L0 - Material Preparation',
        '07. L0 - Material Delivery',
        '08. L0 - Progress FO',
        '08. L0 - Progress Radio',
    ],
    ed: [
        '01. L0 - Assessment',
        '02. L0 - Procurement',
        '02. L0 - Wait Inhand',
        '03. L0 - Survey',
        '04. L0 - DRM',
        '05. L0 - Perizinan',
        '06. L0 - Material Preparation',
        '07. L0 - Material Delivery',
        '08. L0 - Progress FO',
        '08. L0 - Progress Radio',
    ],
    dws: [
        '01. L0 - Assessment',
        '02. L0 - Procurement',
        '02. L0 - Wait Inhand',
        '03. L0 - Survey',
        '04. L0 - DRM',
        '05. L0 - Perizinan',
        '06. L0 - Material Preparation',
        '07. L0 - Material Delivery',
        '08. L0 - Progress FO',
        '08. L0 - Progress Radio',
        '09. L0 - Ready Terkendala',
        '13. L3 - OA Confirmation',
        '14. On Air',
        '0. Issue',
        '0. Hold',
        '0. Drop',
    ],
    rws: [
        '01. L0 - Assessment',
        '02. L0 - Procurement',
        '02. L0 - Wait Inhand',
        '03. L0 - Survey',
        '04. L0 - DRM',
        '05. L0 - Perizinan',
        '06. L0 - Material Preparation',
        '07. L0 - Material Delivery',
        '08. L0 - Progress FO',
        '08. L0 - Progress Radio',
        '09. L0 - Ready Terkendala',
        '13. L3 - OA Confirmation',
        '14. On Air',
        '0. Issue',
        '0. Hold',
        '0. Drop',
    ],
    cso: [
        '10. L0 - Ready',
        '11. L1 - Ready',
        '12. L2 - Ready',
    ],
    mso: [
        '10. L0 - Ready',
        '11. L1 - Ready',
        '12. L2 - Ready',
    ],
};

const ONGOING_RULE_SETS = Object.fromEntries(
    Object.entries(ONGOING_RULES).map(([key, values]) => [key, new Set(values.map(normalizeMilestone))])
);
const USER_DIVISION_GROUP = determineDivisionGroup(USER_DIVISION);
const DEFAULT_ONGOING_SET = (() => {
    const combined = new Set();
    Object.values(ONGOING_RULE_SETS).forEach((set) => {
        set.forEach((value) => combined.add(value));
    });
    return combined;
})();

const normalizeColumnKey = (value) => (value ?? '')
    .toString()
    .replace(/_/g, ' ')
    .replace(/\s+/g, ' ')
    .toLowerCase()
    .trim();

const isMilestoneColumn = (column) => {
    const header = (column.header || '').toLowerCase();
    const slug = (column.column || '').toLowerCase();
    return header.includes('milestone') || slug.includes('milestone');
};
const columnMatches = (column, needles) => {
    const header = (column.header || '').toLowerCase();
    const slug = (column.column || '').toLowerCase();
    return needles.some((needle) => header.includes(needle) || slug.includes(needle));
};
const isSowOrderColumn = (column) => columnMatches(column, ['sow order']);
const isRegTselColumn = (column) => columnMatches(column, ['reg tsel']);
const isRegTelkomColumn = (column) => columnMatches(column, ['reg telkom']);
const isKeteranganSlaColumn = (column) => columnMatches(column, ['keterangan sla']);
const isStatusSlaColumn = (column) => columnMatches(column, ['status sla']) && !columnMatches(column, ['comply']);
const isStatusComplyColumn = (column) => columnMatches(column, ['status comply sla tif']);
const isDateColumn = (column) => columnMatches(column, [
    'order date',
    'inhand date',
    'l0-ready date',
    'oa date',
    'l0-ready date data mso',
    'l2-ready date',
    'l0-ready final',
    'l2-ready final',
    'target tif',
]);

const setupRowInteractions = (row, panel) => {
    if (!CAN_EDIT) {
        return;
    }
    row.querySelectorAll('.editable-cell').forEach((cell) => {
        cell.addEventListener('click', () => activateCell(cell));
        const button = cell.querySelector('.cell-edit-btn');
        if (button) {
            button.addEventListener('click', (event) => {
                event.stopPropagation();
                openEditModal(panel, cell.closest('tr'));
            });
        }
    });
};

const setSelectValue = (select, value) => {
    const normalized = normalizeMilestone(value);
    let matched = false;
    Array.from(select.options).forEach((option) => {
        const optionNormalized = normalizeMilestone(option.value);
        if (!matched && optionNormalized === normalized) {
            option.selected = true;
            matched = true;
        }
    });
    if (!matched && value) {
        const opt = document.createElement('option');
        opt.value = value;
        opt.textContent = value;
        opt.selected = true;
        select.appendChild(opt);
    }
};

const MONTHS_MAP = {
    jan: 1, january: 1, januari: 1,
    feb: 2, february: 2, februari: 2,
    mar: 3, march: 3, maret: 3,
    apr: 4, april: 4,
    may: 5, mei: 5,
    jun: 6, june: 6, juni: 6,
    jul: 7, july: 7, juli: 7,
    aug: 8, august: 8, agustus: 8,
    sep: 9, sept: 9, september: 9,
    oct: 10, oktober: 10, october: 10,
    nov: 11, november: 11,
    dec: 12, desember: 12, december: 12,
};

const toIsoDate = (value) => {
    if (!value) {
        return '';
    }
    const trimmed = value.trim();
    const direct = Date.parse(trimmed);
    if (!Number.isNaN(direct)) {
        const d = new Date(direct);
        const iso = d.toISOString().slice(0, 10);
        if (iso !== 'Invalid Date') {
            return iso;
        }
    }
    const match = trimmed.match(/^(\d{1,2})[\\/-]?\\s*([A-Za-z]+)\\s*[\\/-]?\\s*(\\d{2,4})$/);
    if (match) {
        const day = Number(match[1]);
        const monthName = match[2].toLowerCase();
        const yearRaw = match[3];
        const month = MONTHS_MAP[monthName];
        let year = Number(yearRaw);
        if (year < 100) {
            year += year >= 70 ? 1900 : 2000;
        }
        if (month && day >= 1 && day <= 31 && year > 1900) {
            const mm = String(month).padStart(2, '0');
            const dd = String(day).padStart(2, '0');
            return `${year}-${mm}-${dd}`;
        }
    }
    return '';
};

const createRowElement = (rowData, columnsMeta, panel, displayNumber = null) => {
    const tr = document.createElement('tr');
    tr.dataset.rowId = rowData.id;
    tr.dataset.rowValues = JSON.stringify(rowData.row_map || {});
    tr.dataset.searchText = rowData.search || '';

    const getValueByColumn = (needles) => {
        const idx = columnsMeta.findIndex((col) => {
            const key = normalizeColumnKey(col.column || col.header);
            return needles.some((n) => key === n || key.includes(n));
        });
        if (idx >= 0 && Array.isArray(rowData.values)) {
            return rowData.values[idx] ?? '';
        }
        const map = rowData.row_map || {};
        const foundKey = Object.keys(map).find((k) => {
            const nk = normalizeColumnKey(k);
            return needles.some((n) => nk === n || nk.includes(n));
        });
        return foundKey ? map[foundKey] : '';
    };

    const siteIdForNo = getValueByColumn(['site name', 'sitename', 'site']);
    const nimOrderForNo = getValueByColumn(['nim order', 'nim_order']);
    const combinedNo = `${siteIdForNo || ''}${nimOrderForNo || ''}`.trim();

    columnsMeta.forEach((column, index) => {
        let displayValue = rowData.values[index] ?? '';
        if (index === 0 && combinedNo !== '') {
            displayValue = combinedNo;
        }
        const value = displayValue;
        const td = document.createElement('td');
        td.className = CAN_EDIT ? 'editable-cell' : 'read-only-cell';

        if (value === '' || value === null) {
            const span = document.createElement('span');
            span.className = 'muted';
            span.textContent = '-';
            td.appendChild(span);
        } else {
            const span = document.createElement('span');
            span.textContent = value;
            td.appendChild(span);
        }

        if (CAN_EDIT) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'cell-edit-btn';
            button.setAttribute('aria-label', 'Edit');
            button.innerHTML = '<svg viewBox="0 0 24 24" fill="none"><path d="M4 15.5V19h3.5L17.8 8.7l-3.5-3.5L4 15.5zM20.7 5.8a1 1 0 000-1.4L18.6 2.3a1 1 0 00-1.4 0L15.1 4.4l3.5 3.5 2.1-2.1z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            td.appendChild(button);
        }

        tr.appendChild(td);
    });

    setupRowInteractions(tr, panel);
    return tr;
};

const reorderColumnsAndRows = (columns, rows) => {
    const clone = columns.map((col, idx) => ({ ...col, _orig_idx: idx }));

    const normalizeKey = (col) => normalizeColumnKey(col.column || col.header);

    const findCategoryIdx = () => clone.findIndex((col) => {
        const key = normalizeKey(col);
        const isCategory = ['category', 'kategori', 'cat'].some((k) => key === k || key.includes(k));
        const isAlpro = key.includes('alpro');
        return isCategory && !isAlpro;
    });

    const findIndexByKeys = (keys) => clone.findIndex((col) => {
        const key = normalizeKey(col);
        return keys.some((k) => key === k || key.includes(k));
    });

    const moveBefore = (fromIdx, toIdx) => {
        if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) {
            return;
        }
        const [item] = clone.splice(fromIdx, 1);
        const insertAt = fromIdx < toIdx ? toIdx - 1 : toIdx;
        clone.splice(insertAt, 0, item);
    };

    // 1) Category (NL) just to the left of Site ID (ignore Category Alpro)
    const categoryIdx = findCategoryIdx();
    const siteIdx = findIndexByKeys(['site id', 'siteid', 'site_id', 'site']);
    if (categoryIdx >= 0 && siteIdx >= 0) {
        moveBefore(categoryIdx, siteIdx);
    }

    // 2) SOW ORDER just to the left of LAT
    const sowIdx = findIndexByKeys(['sow order', 'sow']);
    const latIdx = findIndexByKeys(['lat', 'latitude']);
    if (sowIdx >= 0 && latIdx >= 0) {
        moveBefore(sowIdx, latIdx);
    }

    const sortedColumns = clone.map(({ _orig_idx, ...rest }) => rest);

    const originalIndexByKey = new Map(
        columns.map((col, idx) => [normalizeColumnKey(col.column || col.header), idx]),
    );

    const remappedRows = rows.map((row) => {
        const map = row.row_map || {};
        const normalizedMap = new Map(
            Object.entries(map).map(([k, v]) => [normalizeColumnKey(k), v]),
        );
        const values = sortedColumns.map((col) => {
            const keyExact = col.column;
            const keyNorm = normalizeColumnKey(col.column || col.header);
            if (Object.prototype.hasOwnProperty.call(map, keyExact)) {
                return map[keyExact];
            }
            if (normalizedMap.has(keyNorm)) {
                return normalizedMap.get(keyNorm);
            }
            const origIdx = originalIndexByKey.get(keyNorm);
            if (Array.isArray(row.values) && typeof origIdx === 'number' && origIdx < row.values.length) {
                return row.values[origIdx];
            }
            return '';
        });
        return { ...row, values };
    });

    return { columns: sortedColumns, rows: remappedRows, indexByKey: originalIndexByKey };
};


const renderVirtualRows = (state, append) => {
    if (!append) {
        state.renderedCount = 0;
        state.tbody.innerHTML = '';
        if (state.wrapper) {
            state.wrapper.scrollTop = 0;
        }
    }

    if (state.filteredIndices.length === 0) {
        const emptyRow = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = Math.max(state.columns.length, 1);
        td.className = 'muted';
        td.textContent = 'Belum ada data.';
        emptyRow.appendChild(td);
        state.tbody.appendChild(emptyRow);
        updateMatchCount(state.panel, 0);
        if (state.table) {
            scheduleFrozenColumns(state.table);
        }
        return;
    }

    const start = state.renderedCount;
    const end = Math.min(start + VIRTUAL_BATCH_SIZE, state.filteredIndices.length);
    for (let i = start; i < end; i++) {
        const rowIndex = state.filteredIndices[i];
        const rowData = state.rows[rowIndex];
        const displayNumber = i + 1;
        const tr = createRowElement(rowData, state.columns, state.panel, displayNumber);
        state.tbody.appendChild(tr);
    }
    state.renderedCount = end;
    updateMatchCount(state.panel, state.filteredIndices.length);
    updateSummaryCount(state.panel, state.filteredIndices.length);
    if (state.table) {
        scheduleFrozenColumns(state.table);
    }
};

const matchesFilterForRow = (state, row) => {
    const normalizedMilestone = row.normalizedMilestone ?? normalizeMilestone(row.milestone);
    const milestoneEmpty = !normalizedMilestone;
    switch (state.filterType) {
        case 'issue':
            return ISSUE_STATUS_SET.has(normalizedMilestone);
        case 'oa':
            return OA_STATUS_SET.has(normalizedMilestone);
        case 'fallout':
            return milestoneEmpty || !OFFICIAL_MILESTONE_SET.has(normalizedMilestone);
        case 'ongoing': {
            const set = state.ongoingSet;
            if (!set || set.size === 0) {
                return milestoneEmpty ? true : false;
            }
            return milestoneEmpty ? true : set.has(normalizedMilestone);
        }
        default:
            return true;
    }
};

const applyFiltersToState = (state) => {
    const normalizedTerm = (state.searchTerm || '').toLowerCase();
    state.filteredIndices = [];
    state.rows.forEach((row, index) => {
        const searchValue = row.search ?? '';
        if (normalizedTerm && !searchValue.includes(normalizedTerm)) {
            return;
        }
        if (!matchesFilterForRow(state, row)) {
            return;
        }
        state.filteredIndices.push(index);
    });
    state.renderedCount = 0;
    state.tbody.innerHTML = '';
    renderVirtualRows(state, false);
};

const initVirtualTable = (panel) => {
    const table = panel.querySelector('table');
    if (!table) {
        return null;
    }
    let rowsData = [];
    const tableId = table.id;
    const potentialScripts = Array.from(panel.querySelectorAll('script[data-table-rows]'));
    let rowsScript = potentialScripts.find((script) => script.dataset.tableRows === tableId)
        || potentialScripts[0]
        || null;
    if (rowsScript) {
        try {
            rowsData = JSON.parse(rowsScript.textContent || '[]');
        } catch (error) {
            console.error('Failed to parse rows data for', table.id, error);
        }
        rowsScript.remove();
    }
    const originalColumns = JSON.parse(table.dataset.columnsMeta || '[]');
    const reorderResult = reorderColumnsAndRows(originalColumns, rowsData);
    const columnsMeta = reorderResult.columns;
    const indexByKey = reorderResult.indexByKey;
    rowsData = reorderResult.rows;

    const headerRow = table.querySelector('thead tr');
    if (headerRow) {
        headerRow.innerHTML = '';
        columnsMeta.forEach((column) => {
            const th = document.createElement('th');
            th.textContent = column.header || column.column;
            headerRow.appendChild(th);
        });
    }
    table.dataset.columnsMeta = JSON.stringify(columnsMeta);

    const milestoneColumnMeta = columnsMeta.find((column) => isMilestoneColumn(column));
    const milestoneColumnKey = milestoneColumnMeta ? milestoneColumnMeta.column : null;
    const normalizedRows = rowsData.map((row) => {
        const map = row.row_map || {};
        const milestoneValue = row.milestone ?? (milestoneColumnKey ? map[milestoneColumnKey] : '');
        const searchText = typeof row.search === 'string' ? row.search : '';
        return {
            id: Number(row.id),
            row_number: typeof row.row_number === 'number' ? row.row_number : null,
            values: Array.isArray(row.values) ? row.values : [],
            row_map: map,
            milestone: milestoneValue,
            normalizedMilestone: normalizeMilestone(milestoneValue),
            search: searchText.toLowerCase(),
        };
    });
    const state = {
        table,
        panel,
        rows: normalizedRows,
        columns: columnsMeta,
        filteredIndices: [],
        renderedCount: 0,
        tbody: table.querySelector('tbody'),
        wrapper: panel.querySelector('.table-wrapper'),
        idToIndex: new Map(normalizedRows.map((row, idx) => [Number(row.id), idx])),
        milestoneKey: milestoneColumnKey || null,
        searchTerm: '',
        filterType: 'ongoing',
        ongoingSet: ONGOING_RULE_SETS[USER_DIVISION_GROUP] || DEFAULT_ONGOING_SET,
        originalIndexByKey: indexByKey,
        originalColumns,
    };
    state.tbody.innerHTML = '';
    tableStates.set(table.id, state);
    applyFiltersToState(state);

    if (state.wrapper) {
        state.wrapper.addEventListener('scroll', () => {
            if (state.renderedCount >= state.filteredIndices.length) {
                return;
            }
            const threshold = state.wrapper.scrollHeight - state.wrapper.clientHeight - 200;
            if (state.wrapper.scrollTop >= threshold) {
                renderVirtualRows(state, true);
            }
        });
    }

    // AJAX Fetch for Laravel Migration
    if (state.rows.length === 0 && panel.dataset.sheetName) {
        const sheetName = panel.dataset.sheetName;
        const loadingRow = document.createElement('tr');
        const loadingCell = document.createElement('td');
        loadingCell.colSpan = Math.max(1, state.columns.length);
        loadingCell.textContent = 'Memuat data...';
        loadingCell.style.textAlign = 'center';
        loadingCell.style.padding = '20px';
        loadingCell.style.color = '#64748b';
        loadingRow.appendChild(loadingCell);
        state.tbody.appendChild(loadingRow);

        fetch(`/api/dashboard/data?sheet=${encodeURIComponent(sheetName)}`)
            .then(res => res.json())
            .then(data => {
                loadingRow.remove();
                if (!Array.isArray(data)) return;

                const { rows: reordered } = reorderColumnsAndRows(
                    state.originalColumns || state.columns,
                    data,
                );
                const newRows = reordered.map((row) => {
                    const map = row.row_map || {};
                    const milestoneValue = row.milestone ?? (state.milestoneKey ? map[state.milestoneKey] : '');
                    const searchText = typeof row.search === 'string' ? row.search : '';
                    return {
                        id: Number(row.id),
                        row_number: typeof row.row_number === 'number' ? row.row_number : null,
                        values: Array.isArray(row.values) ? row.values : [],
                        row_map: map,
                        milestone: milestoneValue,
                        normalizedMilestone: normalizeMilestone(milestoneValue),
                        search: searchText.toLowerCase(),
                    };
                });

                state.rows = newRows;
                state.idToIndex = new Map(newRows.map((row, idx) => [Number(row.id), idx]));
                applyFiltersToState(state);
            })
            .catch(err => {
                loadingCell.textContent = 'Gagal memuat data.';
                console.error(err);
            });
    }

    return state;
};

const updateVirtualRowState = (table, rowId, payload) => {
    const state = tableStates.get(table.id);
    if (!state) {
        return;
    }
    const index = state.idToIndex.get(Number(rowId));
    if (index === undefined) {
        return;
    }
    const rowState = state.rows[index];
    rowState.values = payload.values;
    rowState.row_map = payload.row_map;
    rowState.search = (payload.search || '').toLowerCase();
    if (state.milestoneKey) {
        rowState.milestone = payload.row_map[state.milestoneKey] ?? rowState.milestone;
        rowState.normalizedMilestone = normalizeMilestone(rowState.milestone);
    }
    applyFiltersToState(state);
};

const applyFilterType = (table, filterType) => {
    const state = tableStates.get(table.id);
    if (!state) {
        return null;
    }
    state.filterType = (filterType || 'all').toLowerCase();
    applyFiltersToState(state);
    return state.filteredIndices.length;
};

const filterVirtualTable = (table, term) => {
    const state = tableStates.get(table.id);
    if (!state) {
        return null;
    }
    state.searchTerm = (term || '').toLowerCase();
    applyFiltersToState(state);
    return state.filteredIndices.length;
};

const setupFilterButtons = (panel) => {
    const container = panel.querySelector('.table-filters');
    if (!container) {
        return;
    }
    const tableId = container.dataset.filterTarget;
    const table = document.getElementById(tableId);
    if (!table) {
        return;
    }
    const buttons = container.querySelectorAll('button');
    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            buttons.forEach((btn) => btn.classList.remove('active'));
            button.classList.add('active');
            applyFilterType(table, button.dataset.filter || 'all');
        });
    });
    const defaultButton = container.querySelector('button[data-filter=\"ongoing\"]') || buttons[0];
    if (defaultButton) {
        defaultButton.classList.add('active');
        applyFilterType(table, defaultButton.dataset.filter || 'ongoing');
    }
};
const MILESTONE_OPTIONS = [
    '01. L0 - Assessment',
    '02. L0 - Procurement',
    '02. L0 - Wait Inhand',
    '03. L0 - Survey',
    '04. L0 - DRM',
    '05. L0 - Perizinan',
    '06. L0 - Material Preparation',
    '07. L0 - Material Delivery',
    '08. L0 - Progress FO',
    '08. L0 - Progress Radio',
    '09. L0 - Ready Terkendala',
    '10. L0 - Ready',
    '11. L1 - Ready',
    '12. L2 - Ready',
    '13. L3 - OA Confirmation',
    '14. On Air',
    '0. Issue',
    '0. Hold',
    '0. Drop',
];
const SOW_ORDER_OPTIONS = [
    'FIMO',
    'FIRO',
    'New Link',
    'New Site',
    'Relocation',
    'RIMO',
    'RIRO',
    'Rescoping',
    'Refinement',
    'Add VLAN 5G',
    'Add VLAN NMS',
    'Downgrade',
    'FONI',
    'Rebalancing',
    'Rebalancing Upgrade BW',
    'Release (Dismantle) Dual Homing',
    'Tagging VLAN',
    'Untagging VLAN',
    'Upgrade',
    'Upgrade BW',
    'Dual Homing',
    'New Dual Homing',
    'Site Premium - Dual Homing',
    'Combat',
    'Dismantle',
    'Dismantle Link',
];
const REG_TSEL_OPTIONS = [
    '01. Sumbagut',
    '02. Sumbagsel',
    '03. Jabotabek Inner',
    '04. Jawa Barat',
    '05. Jawa Tengah',
    '06. Jawa Timur',
    '07. Bali Nusra',
    '08. Kalimantan',
    '09. Sulawesi',
    '10. Sumbagteng',
    '11. PUMA',
    '12. Jabotabek Outer',
];
const REG_TELKOM_OPTIONS = [
    '1. Sumatera',
    '2. Jabotabek',
    '3. Jawa Barat',
    '4. Jawa Tengah',
    '5. Jatim Balnus',
    '6. Kalimantan',
    '7. KTI',
];
const KET_SLA_OPTIONS = [
    'License Only',
    'New Infra Regular',
    'New Link Express',
    'New Link Regular',
    'Downgrade',
    'FO HW Upgrade',
    'Upgrade Hardware',
];
const STATUS_SLA_OPTIONS = ['IN SLA', 'OUT SLA'];
const STATUS_COMPLY_OPTIONS = ['COMPLY', 'NOT COMPLY', 'OPEN', 'OPEN-IN', 'OPEN-OUT'];
const DATE_PLACEHOLDER = '15-Jan-2025';
let currentEditContext = null;

const formatNumber = (value) => Number(value || 0).toLocaleString('id-ID');

const updateSummaryCount = (panel, visibleRows) => {
    const sheetName = panel?.dataset?.sheetName;
    if (!sheetName) {
        return;
    }
    document.querySelectorAll(`[data-summary-sheet="${sheetName}"] strong`).forEach((el) => {
        el.textContent = formatNumber(visibleRows);
    });
};

const updateMatchCount = (panel, visibleRows) => {
    const counter = panel.querySelector('.match-count');
    if (counter) {
        counter.textContent = `${visibleRows.toLocaleString('id-ID')} baris ditampilkan`;
    }
};

const clearActiveCells = () => {
    if (!CAN_EDIT) {
        return;
    }
    document.querySelectorAll('.editable-cell.show-edit').forEach((cell) => cell.classList.remove('show-edit'));
};

const activateCell = (cell) => {
    if (!CAN_EDIT || !cell) {
        return;
    }
    clearActiveCells();
    cell.classList.add('show-edit');
};

const closeEditModal = () => {
    if (!CAN_EDIT || !editModal) {
        return;
    }
    editModal.classList.remove('visible');
    editModal.setAttribute('hidden', 'hidden');
    editStatus.textContent = '';
    currentEditContext = null;
    document.body.style.overflow = '';
};

const setEditStatus = (message, isError = false) => {
    if (!CAN_EDIT || !editStatus) {
        return;
    }
    editStatus.textContent = message ?? '';
    editStatus.style.color = isError ? '#dc2626' : 'var(--muted)';
};

const setupScrollSync = (panel) => {
    const mirror = panel.querySelector('[data-scroll-mirror]');
    const wrapper = panel.querySelector('.table-wrapper');
    const inner = mirror?.querySelector('.scroll-mirror-inner');

    if (!mirror || !wrapper || !inner) {
        return;
    }

    const updateSizes = () => {
        inner.style.width = `${wrapper.scrollWidth}px`;
        mirror.scrollLeft = wrapper.scrollLeft;
    };

    if (panel.dataset.scrollSync === 'ready') {
        updateSizes();
        scrollSyncUpdaters.set(panel.id, updateSizes);
        return;
    }

    let syncing = false;

    mirror.addEventListener('scroll', () => {
        if (syncing) {
            return;
        }
        syncing = true;
        wrapper.scrollLeft = mirror.scrollLeft;
        requestAnimationFrame(() => {
            syncing = false;
        });
    });

    wrapper.addEventListener('scroll', () => {
        if (syncing) {
            return;
        }
        syncing = true;
        mirror.scrollLeft = wrapper.scrollLeft;
        requestAnimationFrame(() => {
            syncing = false;
        });
    });

    updateSizes();
    scrollSyncUpdaters.set(panel.id, updateSizes);
    panel.dataset.scrollSync = 'ready';
};

const clearFrozenColumns = (table) => {
    table.querySelectorAll('.frozen-cell').forEach((cell) => {
        cell.style.left = '';
        cell.classList.remove('frozen-cell', 'frozen-header');
    });
};

const applyFrozenColumns = (table) => {
    const headerRow = table.querySelector('thead tr');
    if (!headerRow) {
        return;
    }

    const headerCells = Array.from(headerRow.children);
    const freezeCount = Math.min(FROZEN_COLUMNS, headerCells.length);
    if (freezeCount === 0) {
        return;
    }

    const offsets = [];
    let cumulative = 0;
    for (let i = 0; i < freezeCount; i++) {
        offsets[i] = cumulative;
        cumulative += headerCells[i]?.offsetWidth ?? 0;
    }

    for (let i = 0; i < freezeCount; i++) {
        const cell = headerCells[i];
        if (!cell) {
            continue;
        }
        cell.style.left = `${offsets[i]}px`;
        cell.classList.add('frozen-cell', 'frozen-header');
    }

    table.querySelectorAll('tbody tr').forEach((row) => {
        for (let i = 0; i < freezeCount; i++) {
            const cell = row.children[i];
            if (!cell) {
                break;
            }
            cell.style.left = `${offsets[i]}px`;
            cell.classList.add('frozen-cell');
        }
    });

    table.dataset.freeze = 'true';
};

const scheduleFrozenColumns = (table) => {
    clearFrozenColumns(table);
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            applyFrozenColumns(table);
        });
    });
};

const applyColumnWidth = (table, columnIndex, width) => {
    const targetWidth = `${width}px`;
    table.querySelectorAll('tr').forEach((row) => {
        const cell = row.children[columnIndex];
        if (cell) {
            cell.style.width = targetWidth;
            cell.style.minWidth = targetWidth;
            cell.style.maxWidth = targetWidth;
        }
    });
};

const initColumnResizer = (panel) => {
    const table = panel.querySelector('table');
    if (!table || panel.dataset.resizeReady === 'true') {
        return;
    }

    const headerCells = table.querySelectorAll('thead th');
    headerCells.forEach((cell, index) => {
        if (index >= FROZEN_COLUMNS) {
            return;
        }

        if (cell.querySelector('.column-resizer')) {
            return;
        }

        const resizer = document.createElement('span');
        resizer.className = 'column-resizer';
        cell.appendChild(resizer);
        resizer.addEventListener('mousedown', (event) => startColumnResize(event, table, index, resizer));
        resizer.addEventListener('dblclick', () => autoFitColumn(table, index));
    });

    panel.dataset.resizeReady = 'true';
};

const startColumnResize = (event, table, columnIndex, handle) => {
    event.preventDefault();
    const startX = event.clientX;
    const initialWidth = table.querySelector('thead tr').children[columnIndex]?.offsetWidth || 140;
    const minWidth = 90;
    const maxWidth = 400;
    handle.classList.add('active');
    document.body.style.cursor = 'col-resize';
    document.body.style.userSelect = 'none';

    const onMouseMove = (moveEvent) => {
        const delta = moveEvent.clientX - startX;
        const newWidth = Math.min(maxWidth, Math.max(minWidth, initialWidth + delta));
        applyColumnWidth(table, columnIndex, newWidth);
        scheduleFrozenColumns(table);
    };

    const stopResize = () => {
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', stopResize);
        document.body.style.cursor = '';
        document.body.style.userSelect = '';
        handle.classList.remove('active');
        scheduleFrozenColumns(table);
    };

    document.addEventListener('mousemove', onMouseMove);
    document.addEventListener('mouseup', stopResize);
};

const autoFitColumn = (table, columnIndex) => {
    const headerCell = table.querySelector('thead tr')?.children[columnIndex];
    if (!headerCell) {
        return;
    }
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    context.font = window.getComputedStyle(headerCell).font;
    let maxWidth = context.measureText(headerCell.innerText.trim()).width;
    rows.forEach((row) => {
        const cell = row.children[columnIndex];
        if (!cell) {
            return;
        }
        context.font = window.getComputedStyle(cell).font;
        const textWidth = context.measureText(cell.innerText.trim()).width;
        maxWidth = Math.max(maxWidth, textWidth);
    });
    const padding = 32;
    const finalWidth = Math.min(400, Math.max(110, Math.ceil(maxWidth + padding)));
    applyColumnWidth(table, columnIndex, finalWidth);
    scheduleFrozenColumns(table);
};

const applyDefaultFrozenAutoFit = (table, options = {}) => {
    const force = Boolean(options.force);
    if (!table || (table.dataset.frozenAutoFit === 'true' && !force)) {
        return;
    }
    requestAnimationFrame(() => {
        const headerCells = table.querySelectorAll('thead th');
        const targetCount = Math.min(FROZEN_COLUMNS, headerCells.length);
        for (let i = 0; i < targetCount; i++) {
            autoFitColumn(table, i);
        }
        table.dataset.frozenAutoFit = 'true';
    });
};

const ensureVisibleAutoFit = (panel) => {
    if (!panel || panel.dataset.autoFitVisible === 'true') {
        return;
    }
    const table = panel.querySelector('table');
    if (!table) {
        return;
    }
    applyDefaultFrozenAutoFit(table, { force: true });
    panel.dataset.autoFitVisible = 'true';
};

const createInputField = (column, value = '') => {
    const field = document.createElement('div');
    field.className = 'edit-field';
    const label = document.createElement('label');
    label.textContent = column.header;
    field.appendChild(label);

    const appendSelect = (options, placeholder) => {
        const select = document.createElement('select');
        select.name = column.column;
        select.style.width = '100%';
        select.style.padding = '12px 14px';
        select.style.border = '1px solid rgba(15, 23, 42, 0.15)';
        select.style.borderRadius = '14px';
        select.style.background = '#fff';

        if (placeholder) {
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = placeholder;
            select.appendChild(defaultOption);
        }

        options.forEach((optionLabel) => {
            const option = document.createElement('option');
            option.value = optionLabel;
            option.textContent = optionLabel;
            select.appendChild(option);
        });

        setSelectValue(select, value);
        field.appendChild(select);
    };

    if (isMilestoneColumn(column)) {
        appendSelect(MILESTONE_OPTIONS, '-- Pilih milestone --');
    } else if (isSowOrderColumn(column)) {
        appendSelect(SOW_ORDER_OPTIONS, '-- Pilih SoW Order --');
    } else if (isRegTselColumn(column)) {
        appendSelect(REG_TSEL_OPTIONS, '-- Pilih Reg Tsel --');
    } else if (isRegTelkomColumn(column)) {
        appendSelect(REG_TELKOM_OPTIONS, '-- Pilih Reg Telkom --');
    } else if (isKeteranganSlaColumn(column)) {
        appendSelect(KET_SLA_OPTIONS, '-- Pilih Keterangan SLA --');
    } else if (isStatusSlaColumn(column)) {
        appendSelect(STATUS_SLA_OPTIONS, '-- Pilih Status SLA --');
    } else if (isStatusComplyColumn(column)) {
        appendSelect(STATUS_COMPLY_OPTIONS, '-- Pilih Status Comply --');
    } else if (isDateColumn(column)) {
        const input = document.createElement('input');
        input.type = 'date';
        input.name = column.column;
        input.value = toIsoDate(value);
        input.placeholder = DATE_PLACEHOLDER;
        input.style.width = '100%';
        input.style.padding = '12px 14px';
        input.style.border = '1px solid rgba(15, 23, 42, 0.15)';
        input.style.borderRadius = '14px';
        input.style.background = '#fff';
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('title', 'Pilih tanggal atau ketik manual (contoh: 15-Jan-2025)');
        field.appendChild(input);
    } else {
        const textarea = document.createElement('textarea');
        textarea.name = column.column;
        textarea.value = value;
        field.appendChild(textarea);
    }

    return field;
};

const openEditModal = (panel, rowElement) => {
    if (!CAN_EDIT || !editModal || !panel || !rowElement) {
        return;
    }

    const sheetName = panel.dataset.sheetName;
    const table = panel.querySelector('table');
    const columnsMeta = table ? JSON.parse(table.dataset.columnsMeta || '[]') : [];
    const storedValues = JSON.parse(rowElement.dataset.rowValues || '{}');

    editFieldsContainer.innerHTML = '';

    columnsMeta.forEach((column) => {
        const value = storedValues[column.column] ?? '';
        const field = createInputField(column, value);
        editFieldsContainer.appendChild(field);
    });

    currentEditContext = {
        sheet: sheetName,
        rowElement,
        columns: columnsMeta,
    };

    editForm.dataset.sheet = sheetName;
    editForm.dataset.rowId = rowElement.dataset.rowId ?? '';
    editModal.removeAttribute('hidden');
    editModal.classList.add('visible');
    document.body.style.overflow = 'hidden';
    setEditStatus('Pastikan data yang diubah sesuai.');
};

editCloseButtons.forEach((button) => {
    button.addEventListener('click', (event) => {
        event.preventDefault();
        closeEditModal();
    });
});

const filterTable = (table, term) => {
    const virtualCount = filterVirtualTable(table, term);
    if (virtualCount !== null) {
        return virtualCount;
    }

    const rows = table.querySelectorAll('tbody tr');
    let visibleRows = 0;
    rows.forEach((row) => {
        const haystack = row.dataset.searchText ?? '';
        const isVisible = term === '' || haystack.includes(term);
        row.style.display = isVisible ? '' : 'none';
        if (isVisible) {
            visibleRows++;
        }
    });
    return visibleRows;
};

document.querySelectorAll('.table-search').forEach((input) => {
    input.addEventListener('input', (event) => {
        const panel = event.currentTarget.closest('.sheet-panel');
        if (!panel) {
            return;
        }

        const term = event.currentTarget.value.trim().toLowerCase();
        const tableId = event.currentTarget.dataset.targetTable;
        const table = document.getElementById(tableId);

        if (!table) {
            return;
        }

        const visibleRows = filterTable(table, term);
        updateMatchCount(panel, visibleRows);
    });
});

tabButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const targetId = button.dataset.target;

        tabButtons.forEach((btn) => btn.classList.remove('active'));
        panels.forEach((panel) => panel.classList.remove('active'));

        button.classList.add('active');
        const targetPanel = document.getElementById(targetId);
        if (targetPanel) {
            targetPanel.classList.add('active');
            const table = targetPanel.querySelector('table');
            if (table) {
                setupScrollSync(targetPanel);
                scheduleFrozenColumns(table);
                ensureVisibleAutoFit(targetPanel);
            }
        }
    });
});

panels.forEach((panel) => {
    const table = panel.querySelector('table');
    if (!table) {
        return;
    }
    const virtualState = initVirtualTable(panel);
    setupScrollSync(panel);
    scheduleFrozenColumns(table);
    if (panel.classList.contains('active')) {
        ensureVisibleAutoFit(panel);
    }
    const matchCount = virtualState ? virtualState.filteredIndices.length : table.querySelectorAll('tbody tr').length;
    updateMatchCount(panel, matchCount);

    initColumnResizer(panel);
    setupFilterButtons(panel);
});

if (CAN_EDIT) {
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.editable-cell')) {
            clearActiveCells();
        }
    });

    if (editModal) {
        editModal.addEventListener('click', (event) => {
            if (event.target === editModal) {
                closeEditModal();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeEditModal();
            clearActiveCells();
        }
    });
}

if (CAN_EDIT && editForm) {
    editForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!currentEditContext) {
            return;
        }

        const rowElement = currentEditContext.rowElement;
        const columns = currentEditContext.columns || [];
        const sheetName = editForm.dataset.sheet;
        const rowId = editForm.dataset.rowId;
        if (!sheetName || !rowId) {
            return;
        }

        const formData = new FormData(editForm);
        const payload = {
            sheet: sheetName,
            row_id: Number(rowId),
            values: {},
        };

        columns.forEach((column) => {
            payload.values[column.column] = formData.get(column.column) ?? '';
        });

        setEditStatus('Menyimpan perubahan...');

        try {
            const response = await fetch(UPDATE_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Gagal menyimpan perubahan.');
            }

            const rowMapFromServer = result.row?.row_map || {};
            const updatedValues = columns.map((column) => {
                const key = column.column;
                if (Object.prototype.hasOwnProperty.call(rowMapFromServer, key)) {
                    return rowMapFromServer[key];
                }
                const valuesArray = Array.isArray(result.row?.values) ? result.row.values : [];
                const idx = columns.findIndex((col) => col.column === key);
                return idx >= 0 ? valuesArray[idx] ?? '' : '';
            });
            const cells = rowElement.querySelectorAll('td');

            updatedValues.forEach((value, index) => {
                const cell = cells[index];
                if (!cell) {
                    return;
                }
                const span = cell.querySelector('span') || cell;
                if (value === null || value === '') {
                    span.textContent = '-';
                    span.classList.add('muted');
                } else {
                    span.textContent = value;
                    span.classList.remove('muted');
                }
            });

            const newRowMap = {};
            columns.forEach((column, index) => {
                if (Object.prototype.hasOwnProperty.call(rowMapFromServer, column.column)) {
                    newRowMap[column.column] = rowMapFromServer[column.column];
                    return;
                }
                newRowMap[column.column] = updatedValues[index] ?? '';
            });
            rowElement.dataset.rowValues = JSON.stringify(newRowMap);
            rowElement.dataset.searchText = result.searchText ?? '';
            const parentTable = rowElement.closest('table');
            if (parentTable) {
                updateVirtualRowState(parentTable, rowId, {
                    values: updatedValues,
                    row_map: newRowMap,
                    search: result.searchText ?? '',
                });
            }
            setEditStatus('Perubahan berhasil disimpan.');

            setTimeout(() => {
                closeEditModal();
                clearActiveCells();
            }, 800);
        } catch (error) {
            console.error(error);
            setEditStatus('Gagal menyimpan perubahan.', true);
        }
    });
}

window.addEventListener('resize', () => {
    scrollSyncUpdaters.forEach((update) => update());
    document.querySelectorAll('table[data-freeze="true"]').forEach((table) => {
        scheduleFrozenColumns(table);
    });
});

// Add Row Feature
const btnAddRow = document.getElementById('btnAddRow');
const addRowModal = document.getElementById('addRowModal');
const addRowFields = document.getElementById('addRowFields');
const btnSaveNewRow = document.getElementById('btnSaveNewRow');
const ADD_ROW_ENDPOINT = '/api/add-row';

if (btnAddRow && addRowModal) {
    btnAddRow.addEventListener('click', () => {
        const activePanel = document.querySelector('.sheet-panel.active');
        if (!activePanel) return;

        const table = activePanel.querySelector('table');
        if (!table) return;

        const columnsMeta = JSON.parse(table.dataset.columnsMeta || '[]');

        // Generate fields
        addRowFields.innerHTML = '';
        columnsMeta.forEach(col => {
            if (col.column === 'id') return;

            const field = createInputField(col, '');
            addRowFields.appendChild(field);
        });

        addRowModal.style.display = 'flex';
    });

    addRowModal.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            addRowModal.style.display = 'none';
        });
    });

    btnSaveNewRow.addEventListener('click', async () => {
        const activePanel = document.querySelector('.sheet-panel.active');
        if (!activePanel) return;

        const sheetName = activePanel.dataset.sheetName;
        const inputs = addRowFields.querySelectorAll('input, select, textarea');
        const data = {};

        inputs.forEach(input => {
            data[input.name] = input.value;
        });

        btnSaveNewRow.disabled = true;
        btnSaveNewRow.textContent = 'Menyimpan...';

        try {
            const response = await fetch(ADD_ROW_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content
                },
                body: JSON.stringify({
                    sheet_name: sheetName,
                    data: data
                })
            });

            const result = await response.json();

            if (result.success) {
                alert('Data berhasil ditambahkan!');
                addRowModal.style.display = 'none';
                window.location.reload();
            } else {
                alert('Gagal menambahkan data: ' + result.message);
            }
        } catch (error) {
            console.error('Error adding row:', error);
            alert('Terjadi kesalahan saat menyimpan data.');
        } finally {
            btnSaveNewRow.disabled = false;
            btnSaveNewRow.textContent = 'Simpan Data';
        }
    });
}


// Theme Toggle
function toggleTheme() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    updateThemeIcon(next);
}

function updateThemeIcon(theme) {
    const btn = document.getElementById('themeToggle');
    if (!btn) return;

    if (theme === 'dark') {
        // Sun icon for dark mode
        btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
    } else {
        // Moon icon for light mode
        btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    }
}

// Init Theme
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
document.addEventListener('DOMContentLoaded', () => {
    updateThemeIcon(savedTheme);
    const btn = document.getElementById('themeToggle');
    if (btn) btn.addEventListener('click', toggleTheme);

    // Generate Tabs
    const tabsContainer = document.querySelector('.sheet-tabs');
    const panels = document.querySelectorAll('.sheet-panel');

    if (tabsContainer && panels.length > 1) {
        tabsContainer.style.display = 'flex';
        panels.forEach((panel, index) => {
            const sheetName = panel.dataset.sheetName;
            const displayName = panel.dataset.displayName || sheetName;
            const tab = document.createElement('button');
            tab.className = `sheet-tab ${index === 0 ? 'active' : ''}`;
            tab.textContent = displayName;
            tab.dataset.target = panel.id;

            tab.addEventListener('click', () => {
                // Deactivate all
                document.querySelectorAll('.sheet-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.sheet-panel').forEach(p => p.classList.remove('active'));

                // Activate clicked
                tab.classList.add('active');
                panel.classList.add('active');

                // Refresh table layout
                const table = panel.querySelector('table');
                if (table) {
                    scheduleFrozenColumns(table);
                    ensureVisibleAutoFit(panel);
                }
            });

            tabsContainer.appendChild(tab);
        });
    } else if (tabsContainer) {
        tabsContainer.style.display = 'none';
    }
});
