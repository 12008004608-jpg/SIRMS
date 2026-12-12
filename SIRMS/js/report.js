const message = document.getElementById('message');
const refreshButton = document.getElementById('refresh');

function drawBars(boxId, items) {
    const box = document.getElementById(boxId);
    box.replaceChildren();

    if (items.length === 0) {
        box.textContent = 'No data yet.';
        return;
    }

    const biggest = items.reduce((largest, item) => Math.max(largest, item.count), 0);
    items.forEach((item) => {
        const row = document.createElement('div');
        const label = document.createElement('span');
        const bar = document.createElement('div');
        const value = document.createElement('span');

        row.className = 'bar-row';
        label.className = 'bar-label';
        bar.className = 'bar';
        value.className = 'bar-value';
        label.textContent = item.label;
        bar.style.width = biggest > 0 ? (item.count / biggest * 60) + '%' : '0%';
        bar.setAttribute('aria-hidden', 'true');
        value.textContent = String(item.count);
        row.append(label, bar, value);
        box.append(row);
    });
}

async function loadReport() {
    message.textContent = 'Loading…';
    refreshButton.disabled = true;

    try {
        const response = await fetch('api/report.php', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const answer = await response.json();
        if (
            !response.ok ||
            answer.ok !== true ||
            !answer.data ||
            !Number.isInteger(answer.data.total_students) ||
            !Array.isArray(answer.data.students_by_programme) ||
            !Array.isArray(answer.data.students_by_cohort) ||
            !Array.isArray(answer.data.corrections_by_status)
        ) {
            throw new Error(answer.error || 'Could not load the report.');
        }

        document.getElementById('total').textContent = String(answer.data.total_students);
        drawBars('by-programme', answer.data.students_by_programme);
        drawBars('by-cohort', answer.data.students_by_cohort);
        drawBars('by-status', answer.data.corrections_by_status);
        message.textContent = 'Updated ' + new Date().toLocaleTimeString();
    } catch (error) {
        message.textContent = 'Could not load the report. Please try again.';
    } finally {
        refreshButton.disabled = false;
    }
}

loadReport();
refreshButton.addEventListener('click', loadReport);
