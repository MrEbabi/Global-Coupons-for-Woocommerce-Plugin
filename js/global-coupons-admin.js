(() => {
    'use strict';
    const form = document.querySelector('.gc-editor');
    if (!form) return;
    const field = (name) => form.elements.namedItem(name);
    const refresh = () => {
        const type = field('rule_type').value;
        form.querySelectorAll('[data-gc-rules]').forEach((group) => {
            group.hidden = !group.dataset.gcRules.split(' ').includes(type);
            group.querySelectorAll('input').forEach((input) => {
                input.disabled = group.hidden;
                input.required = !group.hidden;
            });
        });
        const value = field('rule_value');
        value.step = type === 'spend' ? '0.01' : '1';
        value.min = type === 'spend' ? '0.01' : '1';
        field('amount').max = field('discount_type').value === 'percent' ? '100' : '';
    };
    field('template').addEventListener('change', () => {
        const templates = {
            welcome: { rule: 'first_order', value: '1', code: 'gc_welcome' },
            loyalty: { rule: 'orders', value: '3', code: 'gc_loyalty' },
            spend: { rule: 'spend', value: '500', code: 'gc_thankyou' }
        };
        const template = templates[field('template').value];
        if (!template) return;
        field('rule_type').value = template.rule;
        field('rule_value').value = template.value;
        field('discount_type').value = 'percent';
        field('amount').value = '10';
        if (!field('coupon_id').value && !field('code').value) field('code').value = template.code;
        refresh();
    });
    field('rule_type').addEventListener('change', refresh);
    field('discount_type').addEventListener('change', refresh);
    document.querySelectorAll('[data-gc-confirm]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!window.confirm(button.dataset.gcConfirm)) event.preventDefault();
        });
    });
    refresh();
})();
