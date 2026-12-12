const box = document.getElementById('q');
const results = document.getElementById('results');
const message = document.getElementById('message');
let latestRequest = 0;

box.addEventListener('input', async () => {
    const query = box.value.trim();
    const requestId = ++latestRequest;
    results.replaceChildren();

    if (query === '') {
        message.textContent = 'Start typing to search.';
        return;
    }

    message.textContent = 'Searching…';

    try {
        const response = await fetch('api/students.php?q=' + encodeURIComponent(query), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const answer = await response.json();

        if (requestId !== latestRequest || query !== box.value.trim()) {
            return;
        }
        if (!response.ok || answer.ok !== true || !Array.isArray(answer.data)) {
            throw new Error(answer.error || 'Search failed.');
        }

        if (answer.data.length === 0) {
            message.textContent = 'No students found.';
            return;
        }

        answer.data.forEach((student) => {
            const row = document.createElement('tr');
            const numberCell = document.createElement('td');
            const nameCell = document.createElement('td');
            numberCell.textContent = student.student_number;
            nameCell.textContent = student.full_name;
            row.append(numberCell, nameCell);
            results.append(row);
        });
        message.textContent = answer.data.length + ' student(s) found.';
    } catch (error) {
        if (requestId === latestRequest) {
            results.replaceChildren();
            message.textContent = 'Could not reach SIRMS. Please try again.';
        }
    }
});
