const menuToggle = document.querySelector('[data-menu-toggle]');
const navigation = document.getElementById('workspace-navigation');

if (menuToggle && navigation) {
    const sidebar = menuToggle.closest('[data-sidebar]');
    const mobileMenu = window.matchMedia('(max-width: 760px)');

    function setMenu(open, restoreFocus = false) {
        sidebar.classList.toggle('is-open', open);
        menuToggle.setAttribute('aria-expanded', String(open));

        if (open) {
            (navigation.querySelector('[aria-current="page"]') ?? navigation.querySelector('a'))?.focus();
        } else if (restoreFocus) {
            menuToggle.focus();
        }
    }

    menuToggle.hidden = false;
    menuToggle.addEventListener('click', () => setMenu(menuToggle.getAttribute('aria-expanded') === 'false'));
    navigation.addEventListener('click', (event) => {
        if (event.target.closest('a') && mobileMenu.matches) {
            setMenu(false, true);
        }
    });
    sidebar.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            setMenu(false, true);
        }
    });
    sidebar.addEventListener('focusout', (event) => {
        if (!sidebar.contains(event.relatedTarget)) setMenu(false);
    });
    document.addEventListener('click', (event) => {
        if (!sidebar.contains(event.target)) setMenu(false);
    });
    mobileMenu.addEventListener('change', () => setMenu(false));
}

const disclosures = document.querySelectorAll('.workspace-disclosure');

for (const disclosure of disclosures) {
    disclosure.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && disclosure.open) {
            disclosure.open = false;
            disclosure.querySelector('summary').focus();
        }
    });
}

document.addEventListener('click', (event) => {
    for (const disclosure of disclosures) {
        if (!disclosure.contains(event.target)) disclosure.open = false;
    }
});

const alertStatus = document.querySelector('.overview [data-latest-error]');
if (alertStatus) alertStatus.textContent = 'กำลังโหลดรายการแจ้งเตือน…';

const tablePanel = document.querySelector('[data-table-panel]');

const shiftSearch = document.querySelector('[data-shift-search]');
if (shiftSearch) {
    const input = shiftSearch.querySelector('input');
    const rows = document.querySelectorAll('#shift-rounds [data-table-name]');
    const empty = document.querySelector('[data-shift-empty]');
    const normalize = value => value.trim().normalize('NFC').toLocaleLowerCase('th');
    function filterRounds() {
        const query = normalize(input.value);
        let matches = 0;
        for (const row of rows) {
            row.hidden = !normalize(row.dataset.tableName).includes(query);
            if (!row.hidden) matches++;
        }
        empty.hidden = matches > 0;
    }
    input.addEventListener('input', filterRounds);
    shiftSearch.hidden = false;
    filterRounds();
}

if (tablePanel) {
    const filters = tablePanel.querySelector('[data-table-filters]');
    const buttons = [...filters.querySelectorAll('[data-status]')];
    const tables = [...tablePanel.querySelectorAll('[data-table-status]')];
    const expand = tablePanel.querySelector('[data-table-expand]');
    const result = tablePanel.querySelector('[data-table-result]');
    const empty = tablePanel.querySelector('[data-table-empty]');
    const compactLimit = 10;
    let status = 'all';
    let expanded = false;

    function showTables(announce = true) {
        const matches = tables.filter(table => status === 'all' || table.dataset.tableStatus === status);
        const visible = status === 'all' && !expanded ? matches.slice(0, compactLimit) : matches;

        tables.forEach(table => { table.hidden = !visible.includes(table); });
        buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.status === status)));
        expand.hidden = status !== 'all' || tables.length <= compactLimit;
        expand.setAttribute('aria-expanded', String(expanded));
        expand.textContent = expanded ? 'ย่อรายการโต๊ะ' : `ดูครบ ${tables.length} โต๊ะ`;
        if (empty) empty.hidden = visible.length > 0;
        if (announce) result.textContent = `แสดง ${visible.length} โต๊ะ`;
    }

    filters.hidden = tables.length === 0;
    buttons.forEach(button => button.addEventListener('click', () => {
        status = button.dataset.status;
        showTables();
    }));
    expand.addEventListener('click', () => {
        expanded = !expanded;
        showTables();
    });
    showTables(false);
}
