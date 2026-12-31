{{-- CR-002: start from what the Embassy entered and what was saved on an earlier visit --}}
<script>
    (function () {
        const saved = @json($saved);
        const company = saved.organization;
        organizationId = company.id;

        const fill = (form, name, value) => {
            const field = document.querySelector(`#${form} [name="${name}"]`);
            if (field && field.type !== 'file' && value !== null && value !== undefined) field.value = value;
        };
        ['companyIdentityForm', 'companyInfoForm', 'serviceInfoForm'].forEach((form) => {
            Object.entries(company).forEach(([name, value]) => fill(form, name, typeof value === 'boolean' ? Number(value) : value));
        });
        document.getElementById('organization_id').value = company.id;
        document.getElementById('organization_type_select').value = company.organization_type;
        fill('companyInfoForm', 'industry_area', saved.industryArea[0]?.id);

        // After script.js has set the page up
        document.addEventListener('DOMContentLoaded', function () {
            company.products.forEach((product, index) => {
                if (index > 0) document.querySelector('#productInfoForm .add-p-btn').click();
                const names = document.querySelectorAll('#productInfoForm [name="name[]"]');
                const capabilities = document.querySelectorAll('#productInfoForm [name="capabilities[]"]');
                names[names.length - 1].value = product.name ?? '';
                capabilities[capabilities.length - 1].value = product.capabilities ?? '';
            });

            const tick = (name, items) => items.forEach((item) => {
                const box = document.querySelector(`#serviceInfoForm [name="${name}"][value="${item.id}"]`);
                if (!box) return;
                box.checked = true;
                box.dispatchEvent(new Event('change', { bubbles: true }));
            });
            tick('service_domains[]', saved.serviceDomains);
            tick('skills[]', saved.skills);
        });
    })();
</script>
