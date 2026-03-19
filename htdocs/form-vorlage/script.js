const API_URL = '/include/api.php';
let projects = [];
let allUsers = [];
let selectedPersons = [];
let currentEditingProject = null;

function logout() {
    window.location.href = '/index.php?logout=1';
}

async function deleteProject(projectId) {
    if (!confirm('Projekt wirklich löschen?')) return;

    const params = new URLSearchParams({ id: projectId });

    try {
        const response = await fetch(`${API_URL}?action=project-delete`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        });

        const data = await response.json();

        if (data.success) {
            await loadProjects();
            renderDashboard();
        } else {
            alert('Fehler: ' + data.error);
        }
    } catch (error) {
        console.error('Fehler beim Löschen:', error);
        alert('Projekt konnte nicht gelöscht werden.');
    }
}

async function loadProjects() {
    try {
        const response = await fetch(`${API_URL}?action=projects`);
        const data = await response.json();
        projects = data.data || [];
    } catch (error) {
        console.error('Fehler beim Laden der Projekte:', error);
    }
}

async function loadUsers() {
    try {
        const response = await fetch(`${API_URL}?action=users`);
        const data = await response.json();
        allUsers = data.data || [];
        renderUserDropdown();
    } catch (error) {
        console.error('Fehler beim Laden der Benutzer:', error);
    }
}

function renderUserDropdown() {
    const dropdown = document.getElementById('personDropdown');
    if (!dropdown) return;

    dropdown.innerHTML = '';

    allUsers.forEach(user => {
        const item = document.createElement('div');
        item.className = 'person-item';
        item.textContent = user.name;

        item.addEventListener('click', (e) => {
            e.stopPropagation();
            selectPerson(user.name, user.id);
            dropdown.classList.remove('active');
        });

        dropdown.appendChild(item);
    });
}

function renderDashboard() {
    const grid = document.getElementById('projectsGrid');
    if (!grid) return;

    grid.innerHTML = '';

    projects.forEach(project => {
        const card = document.createElement('div');
        card.className = 'project-card';

        card.innerHTML = `
            <h3>${project.name}</h3>
            <p>${project.description}</p>
            <p><strong>Zugewiesen an:</strong> ${project.assigned_to || 'Niemand'}</p>
            <p><strong>Fällig am:</strong> ${formatDateForDisplay(project.due_date)}</p>
            <div class="delete-container">
                <button class="trash-btn" onclick="event.stopPropagation(); deleteProject(${project.id})" title="Projekt löschen">🗑</button>
            </div>
        `;

        card.onclick = () => openEditProjectOverlay(project);
        grid.appendChild(card);
    });
}

function formatDateForDisplay(dateString) {
    if (!dateString) return '-';
    const parts = String(dateString).split('-');
    if (parts.length !== 3) return dateString;
    const [year, month, day] = parts;
    return `${day}.${month}.${year}`;
}

async function openCreateProjectOverlay() {
    const overlay           = document.getElementById('createProjectOverlay');
    const form              = document.getElementById('createProjectForm');
    const selectedContainer = document.getElementById('selectedPersons');
    const dropdown          = document.getElementById('personDropdown');
    const dueInput          = document.getElementById('projectDueDate');

    overlay.classList.add('overlay-active');
    form.reset();

    selectedPersons = [];
    if (selectedContainer) selectedContainer.innerHTML = '';

    await loadUsers();

    if (dropdown) {
        dropdown.classList.remove('active');
    }

    if (dueInput) {
        const today = new Date().toISOString().split('T')[0];
        dueInput.min = today;
        dueInput.value = '';
    }

    if (typeof LOGGED_IN_USER !== 'undefined' && LOGGED_IN_USER) {
        const me = allUsers.find(u => u.name === LOGGED_IN_USER);
        if (me) selectPerson(me.name, me.id);
    }
}

function closeCreateProjectOverlay() {
    document.getElementById('createProjectOverlay').classList.remove('overlay-active');
}

document.getElementById('createProjectForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();

    const name        = document.getElementById('projectName').value.trim();
    const description = document.getElementById('projectDescription').value.trim();
    const dueDate     = document.getElementById('projectDueDate').value;
    const errors      = [];

    if (!name)        errors.push('Projektname darf nicht leer sein.');
    if (!description) errors.push('Beschreibung darf nicht leer sein.');
    if (!dueDate)     errors.push('Bitte ein Fälligkeitsdatum auswählen.');

    if (errors.length > 0) {
        alert(errors.join('\n'));
        return;
    }

    try {
        const response = await fetch(`${API_URL}?action=project-create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name:           name,
                description:    description,
                due_date:       dueDate,
                assigned_users: selectedPersons.map(p => p.id)
            })
        });

        const data = await response.json();

        if (data.success) {
            await loadProjects();
            renderDashboard();
            closeCreateProjectOverlay();
        } else {
            alert('Fehler: ' + data.error);
        }

    } catch (error) {
        console.error('Fehler:', error);
    }
});

function toggleDropdown() {
    const dropdown = document.getElementById('personDropdown');
    if (!dropdown) return;
    dropdown.classList.toggle('active');
}

function selectPerson(person, userId) {
    if (!selectedPersons.find(p => p.id === userId)) {
        selectedPersons.push({ id: userId, name: person });
        renderSelectedPersons();
    }
    const input = document.getElementById('personSearch');
    if (input) input.value = '';
}

function renderSelectedPersons() {
    const container = document.getElementById('selectedPersons');
    if (!container) return;

    container.innerHTML = selectedPersons.map(person => `
        <div class="person-tag">
            ${person.name}
            <span class="remove" onclick="removePerson(${person.id})">×</span>
        </div>
    `).join('');
}

function removePerson(userId) {
    selectedPersons = selectedPersons.filter(p => p.id !== userId);
    renderSelectedPersons();
}

function filterPersons() {
    const searchInput = document.getElementById('personSearch');
    if (!searchInput) return;

    const input = searchInput.value.toLowerCase();
    const items = document.querySelectorAll('.person-item');

    items.forEach(item => {
        item.style.display = item.textContent.toLowerCase().includes(input) ? 'block' : 'none';
    });
}

function clearPersonInput() {
    const input = document.getElementById('personSearch');
    if (input) input.value = '';
    filterPersons();
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.dropdown-container')) {
        const dropdown = document.getElementById('personDropdown');
        if (dropdown) dropdown.classList.remove('active');
    }
});

function openEditProjectOverlay(project) {
    currentEditingProject = project;
    document.getElementById('editProjectOverlay').classList.add('overlay-active');
    document.getElementById('editProjectTitle').value = project.name;
    document.getElementById('editProjectDesc').value  = project.description;
    document.getElementById('editDueDate').value      = project.due_date;
}

function closeEditProjectOverlay() {
    document.getElementById('editProjectOverlay').classList.remove('overlay-active');
}

document.getElementById('editProjectForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();

    const params = new URLSearchParams({
        id:          currentEditingProject.id,
        name:        document.getElementById('editProjectTitle').value,
        description: document.getElementById('editProjectDesc').value,
        due_date:    document.getElementById('editDueDate').value
    });

    try {
        const response = await fetch(`${API_URL}?action=project-update`, {
            method: 'PUT',
            body: params
        });

        const data = await response.json();

        if (!data.success) {
            alert('Fehler: ' + data.error);
            return;
        }

        const activeReminderBtn = document.querySelector('.reminder-btn.active');
        const reminderEmail     = document.getElementById('reminderEmail')?.checked;
        const reminderPush      = document.getElementById('reminderPush')?.checked;

        if (activeReminderBtn && (reminderEmail || reminderPush)) {
            const reminderType   = reminderEmail && reminderPush ? 'both' : reminderEmail ? 'email' : 'push';
            const reminderTiming = activeReminderBtn.dataset.days + '_days';

            await fetch(`${API_URL}?action=reminder-save`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    project_id:      currentEditingProject.id,
                    reminder_type:   reminderType,
                    reminder_timing: reminderTiming
                })
            });
        }

        await loadProjects();
        renderDashboard();
        closeEditProjectOverlay();

    } catch (error) {
        console.error('Fehler:', error);
    }
});

document.querySelectorAll('.reminder-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        document.querySelectorAll('.reminder-btn').forEach(b => b.classList.remove('active'));
        e.target.classList.add('active');
    });
});

document.querySelectorAll('.overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) overlay.classList.remove('overlay-active');
    });
});

document.addEventListener('DOMContentLoaded', async () => {
    const mainContent = document.getElementById('mainContent');

    if (mainContent && mainContent.style.display !== 'none') {
        await loadProjects();
        await loadUsers();
        renderDashboard();
    }
});