window.renderDataDistributionAllocation = function (target, result, title) {
    target.replaceChildren();

    const section = document.createElement('section');
    section.className = 'crm-card p-3 mt-4';
    const heading = document.createElement('h4');
    heading.className = 'h6 mb-1';
    heading.textContent = title;
    const summary = document.createElement('p');
    summary.className = 'small text-secondary mb-3';
    summary.textContent = result.message;
    section.append(heading, summary);

    result.allocations.forEach((allocation) => {
        const card = document.createElement('div');
        card.className = 'border rounded p-3 mb-3';

        const recipient = document.createElement('div');
        recipient.className = 'd-flex justify-content-between align-items-center gap-2 mb-2';
        const name = document.createElement('strong');
        name.textContent = allocation.recipient_name;
        const count = document.createElement('span');
        count.className = 'badge text-bg-primary';
        count.textContent = `${allocation.count} ${allocation.count === 1 ? 'record' : 'records'}`;
        recipient.append(name, count);
        card.append(recipient);

        const tableContainer = document.createElement('div');
        tableContainer.className = 'table-responsive';
        const table = document.createElement('table');
        table.className = 'table table-sm align-middle mb-0';
        const header = document.createElement('thead');
        const headerRow = document.createElement('tr');
        ['Serial No.', 'Unique Code', 'Business name'].forEach((label) => {
            const cell = document.createElement('th');
            cell.scope = 'col';
            cell.textContent = label;
            headerRow.append(cell);
        });
        header.append(headerRow);

        const body = document.createElement('tbody');
        allocation.data.forEach((dataRecord) => {
            const row = document.createElement('tr');
            const idCell = document.createElement('td');
            idCell.textContent = dataRecord.id;
            const codeCell = document.createElement('td');
            codeCell.textContent = dataRecord.business_code || '';
            const nameCell = document.createElement('td');
            nameCell.textContent = dataRecord.business_name || 'Unnamed record';
            row.append(idCell, codeCell, nameCell);
            body.append(row);
        });
        table.append(header, body);
        tableContainer.append(table);
        card.append(tableContainer);
        section.append(card);
    });

    target.append(section);
};

document.addEventListener('DOMContentLoaded', () => {
    const configureForm = (form) => {
        const updateFields = () => {
            const useTeam = form.querySelector('[name="target_type"]')?.value === 'team';
            const teamField = form.querySelector('[data-distribution-team-field]');
            const teamSelect = form.querySelector('[name="team_id"]');
            const employeesField = form.querySelector('[data-distribution-employees-field]');
            const employeeSelect = form.querySelector('[name="employee_ids[]"]');
            if (teamField) {
                teamField.hidden = !useTeam;
            }
            if (teamSelect) {
                teamSelect.disabled = !useTeam;
            }
            if (employeesField) {
                employeesField.hidden = useTeam;
            }
            if (employeeSelect) {
                employeeSelect.disabled = useTeam;
            }

            const allocationMode = form.querySelector('[name="allocation_mode"]');
            const countField = form.querySelector('[data-distribution-count-field]');
            const countInput = form.querySelector('[name="count"]');
            if (allocationMode && countField && countInput) {
                const useCount = allocationMode.value === 'count';
                countField.hidden = !useCount;
                countInput.disabled = !useCount;
            }
        };

        form.addEventListener('change', () => {
            updateFields();
            form.parentElement.querySelector('[data-allocation-preview]')?.replaceChildren();
        });
        updateFields();
    };

    document.querySelectorAll('.data-distribution-form').forEach((form) => {
        if (!form.closest('#data-distribution-modal')) {
            configureForm(form);
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('.data-distribution-form');
        if (!form || form.closest('#data-distribution-modal')) {
            return;
        }

        event.preventDefault();
        const submitButton = event.submitter || form.querySelector('button[type="submit"]:last-of-type');
        const isPreview = submitButton?.hasAttribute('data-distribution-preview') ?? false;
        const submitUrl = isPreview ? submitButton.formAction : form.action;
        const previewTarget = form.parentElement.querySelector('[data-allocation-preview]');
        submitButton.disabled = true;

        try {
            const response = await fetch(submitUrl, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Unable to distribute data.');
            }

            if (!isPreview) {
                form.hidden = true;
            }
            window.renderDataDistributionAllocation(
                previewTarget,
                result,
                isPreview ? 'Allocation preview' : 'Distribution complete',
            );
        } catch (error) {
            let alert = form.querySelector('[data-distribution-errors]');
            if (!alert) {
                alert = document.createElement('div');
                alert.dataset.distributionErrors = '';
                alert.className = 'alert alert-danger';
                form.prepend(alert);
            }
            alert.textContent = error.message || 'Unable to distribute data. Please try again.';
            submitButton.disabled = false;
        }
    });
});
