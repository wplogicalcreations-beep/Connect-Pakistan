// Excel / PDF / Print / CSV export for every listing table (see the export-buttons component).
// Exports all records matching the current search, not just the page shown on screen.
(function () {
    const PAGE_SIZE = 500;
    const MAX_CELL_LENGTH = 32767; // Excel refuses longer text

    const cleanText = (node) => node.textContent.replace(/\s+/g, ' ').trim();

    function cellText(cell) {
        const toggle = cell.querySelector('.toggle-switch');
        if (toggle) return toggle.hasAttribute('checked') ? 'Active' : 'Inactive';
        return cleanText(cell);
    }

    function readRows(tbody) {
        return Array.from(tbody.rows)
            .filter((row) => !row.querySelector(':scope > td[colspan]')) // "No record found" row
            .map((row) => Array.from(row.cells, cellText));
    }

    // Reads the rows out of the server-rendered <tr> markup without inserting it in the page.
    function parseRows(html) {
        const doc = new DOMParser().parseFromString(`<table><tbody>${html}</tbody></table>`, 'text/html');
        return readRows(doc.querySelector('tbody'));
    }

    // Listing URL with the filters currently applied on the page.
    function buildUrl(options) {
        const url = new URL(options.url || window.location.pathname, window.location.href);
        const query = new URLSearchParams(window.location.search);
        new URLSearchParams(options.params).forEach((value, key) => query.set(key, value));

        const search = document.getElementById('searchInput')?.value.trim();
        if (search) {
            const filter = document.getElementById('filter-name')?.dataset.filter;
            query.set(filter && filter !== 'all' ? filter : 'name', search);
        }
        options.inputs.split(',').filter(Boolean).forEach((id) => {
            const value = document.getElementById(id)?.value;
            if (value) query.set(id, value);
        });

        url.search = query;
        url.searchParams.set('per_page', PAGE_SIZE);
        return url;
    }

    async function fetchPage(url, page) {
        url.searchParams.set('page', page);
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
        });
        if (!response.ok) throw new Error(`Export request failed (${response.status})`);

        const data = await response.json();
        if (!data.success) throw new Error(data.message || 'Export request failed');
        const total = /of\s+(\d+)\s+entries/.exec(data.pagination || '');
        return { rows: parseRows(data.html), total: total ? Number(total[1]) : 0 };
    }

    async function fetchAllRows(options) {
        const url = buildUrl(options);
        const rows = [];
        let page = 1;
        let result;
        do {
            result = await fetchPage(url, page++);
            rows.push(...result.rows);
        } while (result.rows.length > 0 && rows.length < result.total);
        return rows;
    }

    // Drops the row-action column and any column marked data-no-export, and renumbers "Sr".
    // With an explicit column list, those are the headers and any further cells are dropped.
    function selectColumns(table, rows, columns) {
        if (columns) {
            return { headers: columns, rows: rows.map((row) => columns.map((_, index) => row[index] ?? '')) };
        }
        const cells = Array.from(table.tHead.rows[0].cells);
        const names = cells.map((th) => cleanText(th).replace(/:$/, ''));
        const keep = cells.map((th, index) => index).filter((index) => {
            const isRowActions = index === cells.length - 1 && /^actions?$/i.test(names[index]);
            return !isRowActions && !('noExport' in cells[index].dataset);
        });
        const numbered = /^sr\b/i.test(names[0]);
        return {
            headers: keep.map((index) => names[index]),
            rows: rows.map((row, rowIndex) => keep.map((index) => (
                numbered && index === 0 ? rowIndex + 1 : row[index] ?? ''
            )))
        };
    }

    function notify(message) {
        if (typeof showToast === 'function') showToast(message, 'error');
        else alert(message);
    }

    function saveWorkbook({ title, filename, headers, rows }, extension) {
        const workbook = XLSX.utils.book_new();
        const sheet = XLSX.utils.aoa_to_sheet([
            headers,
            ...rows.map((row) => row.map((value) => (typeof value === 'string' ? value.slice(0, MAX_CELL_LENGTH) : value)))
        ]);
        const sheetName = title.replace(/[\\/?*[\]:]/g, ' ').slice(0, 31); // Excel's sheet name rules
        XLSX.utils.book_append_sheet(workbook, sheet, sheetName);
        XLSX.writeFile(workbook, `${filename}.${extension}`);
    }

    function exportPdf({ title, filename, headers, rows }) {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'landscape' });
        doc.text(title, 14, 15);
        doc.autoTable({ head: [headers], body: rows, startY: 20, styles: { fontSize: 9 } });
        doc.save(`${filename}.pdf`);
    }

    function printReport({ title, headers, rows }) {
        document.getElementById('exportPrintFrame')?.remove();
        const frame = document.createElement('iframe');
        frame.id = 'exportPrintFrame';
        frame.title = title;
        frame.style.cssText = 'position:fixed;width:0;height:0;border:0;';
        document.body.appendChild(frame);

        const doc = frame.contentDocument;
        doc.title = title;

        const style = doc.createElement('style');
        style.textContent = 'body{font-family:Arial,sans-serif;font-size:12px}'
            + 'table{width:100%;border-collapse:collapse}'
            + 'th,td{border:1px solid #999;padding:4px 6px;text-align:left}';
        doc.head.appendChild(style);

        const heading = doc.createElement('h2');
        heading.textContent = title;

        const table = doc.createElement('table');
        const headerRow = table.createTHead().insertRow();
        headers.forEach((header) => {
            const th = doc.createElement('th');
            th.textContent = header;
            headerRow.appendChild(th);
        });
        const body = table.createTBody();
        rows.forEach((row) => {
            const tr = body.insertRow();
            row.forEach((value) => { tr.insertCell().textContent = value; });
        });
        doc.body.append(heading, table);

        frame.contentWindow.focus();
        frame.contentWindow.print();
    }

    const exporters = {
        excel: (report) => saveWorkbook(report, 'xlsx'),
        csv: (report) => saveWorkbook(report, 'csv'),
        pdf: exportPdf,
        print: printReport
    };

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.table-export [data-export]');
        if (!button) return;

        const group = button.closest('.table-export');
        const options = group.dataset;
        const buttons = group.querySelectorAll('[data-export]');
        const table = document.querySelector('.view-table table');

        buttons.forEach((btn) => { btn.disabled = true; });
        try {
            const rows = options.onPage === '1' ? readRows(table.tBodies[0]) : await fetchAllRows(options);
            if (rows.length === 0) {
                notify('There are no records to export.');
                return;
            }
            exporters[button.dataset.export]({
                title: options.title,
                filename: options.filename,
                ...selectColumns(table, rows, options.columns ? JSON.parse(options.columns) : null)
            });
        } catch (error) {
            console.error(error);
            notify('The export failed. Please try again.');
        } finally {
            buttons.forEach((btn) => { btn.disabled = false; });
        }
    });
})();
