(() => {
    const wrapper = document.querySelector('#variants-wrapper');
    const template = document.querySelector('#variant-row-template');
    const bulk = document.querySelector('#variant-bulk');
    const status = bulk.querySelector('[data-result]');
    const form = wrapper.closest('form');
    const maxRows = 80;
    const field = (row, key) => row.querySelector('input[name$="[' + key + ']"]');
    const normalize = (value) => value.trim().toLocaleLowerCase('vi');
    const values = (value) => Array.from(new Map(value.split(/[,;\n]+/).map(item => item.trim()).filter(Boolean)
        .map(item => [normalize(item), item])).values());
    const rows = () => Array.from(wrapper.querySelectorAll('.variant-row'));
    const saveDraft = () => {
        if (form.id === 'product-form' && window.AdminFormDraft) AdminFormDraft.save(form, 'product');
    };
    const colorKey = (value) => normalize(value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd')).replace(/\s+/g, ' ');
    const colorsByName = new Map(JSON.parse(document.querySelector('#variant-color-palette').textContent)
        .flatMap(([hex, labels]) => labels.map(label => [colorKey(label), hex])));
    const colorInput = (row) => row.querySelector('[data-color-picker]');
    function renderColor(row) {
        const code = field(row, 'color_code').value;
        const picker = colorInput(row);
        const set = /^#[0-9a-f]{6}$/i.test(code);
        const display = set ? code.toLowerCase() : '#d1d5db';
        if (picker.value !== display) picker.value = display;
        picker.style.opacity = set ? '1' : '.65';
        row.querySelector('[data-color-status]').textContent = set ? 'Đã chọn màu' : 'Chưa chọn màu';
        row.querySelector('[data-color-clear]').hidden = !set;
    }
    function initColor(row) {
        row.dataset.previousColorName = colorKey(field(row, 'color_name').value);
        renderColor(row);
    }
    function useNamedColor(row) {
        const name = colorKey(field(row, 'color_name').value);
        const previous = row.dataset.previousColorName;
        if (name === previous) return;
        const code = field(row, 'color_code');
        const proposed = colorsByName.get(name);
        if (proposed) {
            code.value = proposed;
        } else if (!name || code.value.toUpperCase() === colorsByName.get(previous)) {
            code.value = '';
        }
        row.dataset.previousColorName = name;
        renderColor(row);
    }
    window.refreshProductVariantColors = () => rows().forEach(initColor);
    window.refreshProductVariantColors();
    form.addEventListener('reset', () => setTimeout(window.refreshProductVariantColors, 0));
    wrapper.addEventListener('input', (event) => {
        if (event.target.matches('input[name$="[color_name]"]')) {
            useNamedColor(event.target.closest('.variant-row'));
            saveDraft();
        }
    });
    function pickColor(event) {
        if (!event.target.matches('[data-color-picker]')) return;
        const row = event.target.closest('.variant-row');
        field(row, 'color_code').value = event.target.value.toUpperCase();
        renderColor(row);
    }
    wrapper.addEventListener('input', pickColor);
    wrapper.addEventListener('change', pickColor);
    wrapper.addEventListener('click', (event) => {
        if (!event.target.matches('[data-color-clear]')) return;
        const row = event.target.closest('.variant-row');
        field(row, 'color_code').value = '';
        colorInput(row).focus();
        renderColor(row);
        saveDraft();
    });
    let next = Math.max(-1, ...rows().map(row => Number(row.dataset.index))) + 1;
    const makeRow = (index = next++) => {
        const nodes = document.createElement('template');
        nodes.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index));
        const row = nodes.content.firstElementChild;
        wrapper.append(row);
        initColor(row);
        next = Math.max(next, index + 1);
        return row;
    };
    window.makeProductVariantRow = makeRow;
    window.addVariant = () => {
        if (rows().length >= maxRows) { status.textContent = 'Tối đa 80 dòng cho mỗi lần lưu.'; return; }
        field(makeRow(), 'size').focus();
    };
    window.removeVariant = (button) => { button.closest('.variant-row').remove(); saveDraft(); };
    bulk.querySelector('[data-generate]').addEventListener('click', () => {
        const sizes = values(bulk.querySelector('[data-sizes]').value);
        const colors = values(bulk.querySelector('[data-colors]').value);
        if (!sizes.length && !colors.length) { status.textContent = 'Nhập ít nhất một size hoặc màu.'; return; }
        const combinations = (sizes.length || 1) * (colors.length || 1);
        if (combinations > maxRows) { status.textContent = 'Tối đa 80 tổ hợp cho mỗi lần lưu.'; return; }
        const price = bulk.querySelector('[data-price]').value || form.querySelector('input[name="price"]')?.value || '';
        const key = (size, color) => JSON.stringify([normalize(size), normalize(color)]);
        let existing = rows();
        const empty = existing.filter(row => !field(row, 'id') && !Array.from(row.querySelectorAll('input[name]')).some(input => input.value !== ''));
        const used = new Set(existing.map(row => key(field(row, 'size').value, field(row, 'color_name').value)));
        const toAdd = [];
        for (const color of colors.length ? colors : ['']) {
            for (const size of sizes.length ? sizes : ['']) {
                if (used.has(key(size, color))) continue;
                toAdd.push([size, color]);
                used.add(key(size, color));
            }
        }
        if (existing.length + toAdd.length - Math.min(toAdd.length, empty.length) > maxRows) {
            status.textContent = 'Tổng số dòng vượt 80. Bỏ bớt tổ hợp trước khi tạo.';
            return;
        }
        for (const [size, color] of toAdd) {
            const row = empty.shift() || makeRow();
            field(row, 'size').value = size;
            field(row, 'color_name').value = color;
            useNamedColor(row);
            field(row, 'stock').value = '0';
            field(row, 'price').value = price;
        }
        status.textContent = 'Đã thêm ' + toAdd.length + ' tổ hợp mới; bỏ qua ' + (combinations - toAdd.length) + ' tổ hợp đã có.';
        saveDraft();
    });
})();
