{{-- CR-002: start from what the Embassy entered and what was saved on an earlier visit --}}
<script>
    (function () {
        const saved = @json($saved);
        const fill = (form, name, value) => {
            if (value) document.querySelector(`#${form} [name="${name}"]`).value = value;
        };
        fill('form-step1', 'name', saved.name);
        fill('form-step1', 'phone', saved.phone);
        fill('form-step1', 'email', saved.email);
        fill('form-step1', 'linkedin_url', saved.individual_profile?.linkedin_url);
        fill('form-step2', 'level_id', saved.level[0]?.id);
        fill('form-step2', 'influence_ability_id', saved.influence_ability[0]?.id);
        fill('form-step3', 'industry_area_id', saved.industry_area[0]?.id);
        fill('form-step3', 'work_domain_id', saved.work_domain[0]?.id);
        fillStep3Form(saved); // skills

        // After diaspora-signup.js has set the page up
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('additional_skills');
            JSON.parse(saved.individual_profile?.additional_skills || '[]').forEach((skill) => {
                input.value = skill;
                input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }));
            });
        });
    })();
</script>
