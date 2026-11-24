<script>
    (() => {
        const scope = document.querySelector('.promotion-main');
        const pending = scope.querySelector('[data-promotion-pending]');

        scope.addEventListener('submit', (event) => {
            const form = event.target;
            if (event.defaultPrevented || !form.matches('[data-promotion-submit]')) return;

            if (form.hasAttribute('aria-busy')) {
                event.preventDefault();
                return;
            }

            const button = form.querySelector('[data-pending-label]');
            button.dataset.originalLabel = button.textContent.trim();
            button.textContent = button.dataset.pendingLabel;
            button.disabled = true;
            form.setAttribute('aria-busy', 'true');
            pending.textContent = button.dataset.pendingLabel;
        });

        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) return;

            scope.querySelectorAll('[data-promotion-submit][aria-busy]').forEach((form) => {
                const button = form.querySelector('[data-pending-label]');
                form.removeAttribute('aria-busy');
                button.textContent = button.dataset.originalLabel;
                button.disabled = false;
            });
            pending.textContent = '';
        });

        const form = scope.querySelector('[data-promotion-editor]');
        if (!form) return;

        const get = (id) => form.querySelector('#' + id);
        const name = get('promotion-name');
        const types = Array.from(form.querySelectorAll('[name="discount_type"]'));
        const discount = get('discount-value');
        const minimum = get('minimum-subtotal');
        const start = get('starts-at');
        const end = get('ends-at');
        const summary = form.querySelector('[data-promotion-errors]');
        const list = summary.querySelector('ul');
        const unit = form.querySelector('[data-promotion-unit]');
        const discountHint = get('discount-value-hint');
        const fields = new Map([
            [name, get('error-name')],
            [types[0], get('error-discount-type')],
            [discount, get('error-discount-value')],
            [minimum, get('error-minimum-subtotal')],
            [start, get('error-starts-at')],
            [end, get('error-ends-at')],
        ]);
        const selectedType = () => types.find((type) => type.checked)?.value;
        const decimal = /^[0-9]{1,9}(?:\.[0-9]{1,2})?$/;

        function updateDiscountHint() {
            const percent = selectedType() === 'percent';
            unit.textContent = percent ? '%' : 'บาท';
            unit.hidden = !selectedType();
            discountHint.textContent = percent
                ? 'กรอก 0.01–100% ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง'
                : 'กรอกจำนวนบาทมากกว่า 0 ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง';
        }

        function getError(field) {
            const value = field.value.trim();

            if (field === name && !value) return 'กรอกชื่อโปรโมชัน';
            if (field === name && value.length > 120) return 'กรอกชื่อโปรโมชันไม่เกิน 120 ตัวอักษร';
            if (field === types[0] && !selectedType()) return 'เลือกประเภทส่วนลด';
            if (field === discount) {
                if (!decimal.test(value) || Number(value) <= 0) return 'กรอกส่วนลดมากกว่า 0 ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง';
                if (selectedType() === 'percent' && Number(value) > 100) return 'กรอกส่วนลดไม่เกิน 100%';
            }
            if (field === minimum && !decimal.test(value)) return 'กรอกยอดซื้อขั้นต่ำตั้งแต่ 0 ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง';
            if (field === start && !value) return 'ระบุวันและเวลาเริ่มใช้';
            if (field === end) {
                if (!value) return 'ระบุวันและเวลาสิ้นสุด';
                if (start.value && end.valueAsNumber <= start.valueAsNumber) return 'เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่มต้น';
            }

            return '';
        }

        function updateError(field) {
            const message = fields.get(field);
            message.textContent = getError(field);
            message.hidden = !message.textContent;
            for (const input of field === types[0] ? types : [field]) {
                if (message.hidden) input.removeAttribute('aria-invalid');
                else input.setAttribute('aria-invalid', 'true');
            }
        }

        function updateSummary() {
            const items = [];
            for (const [field, message] of fields) {
                if (message.hidden) continue;

                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = '#' + field.id;
                link.textContent = message.textContent;
                item.append(link);
                items.push(item);
            }

            list.replaceChildren(...items);
            summary.hidden = items.length === 0;
        }

        updateDiscountHint();
        if (!summary.hidden) summary.focus();

        summary.addEventListener('click', (event) => {
            const link = event.target.closest('a');
            if (!link) return;
            event.preventDefault();
            get(link.hash.slice(1)).focus();
        });

        form.addEventListener('change', (event) => {
            const field = event.target.name === 'discount_type' ? types[0] : event.target;
            if (field === types[0]) {
                updateDiscountHint();
                if (discount.value || !fields.get(discount).hidden) updateError(discount);
            }

            if (fields.has(field) && !fields.get(field).hidden) updateError(field);
            if ((field === start || field === end) && start.value && end.value) updateError(end);
            updateSummary();
        });

        form.noValidate = true;
        form.addEventListener('submit', (event) => {
            fields.forEach((message, field) => updateError(field));
            updateSummary();

            if (!summary.hidden) {
                event.preventDefault();
                summary.focus();
            }
        }, { capture: true });
    })();
</script>
