const API_BASE = window.STUDENT_SUPPORT_API_BASE || '../backend/api/index.php';

const adminGate = document.getElementById('adminGate');
const adminConsole = document.getElementById('adminConsole');
const adminStatus = document.getElementById('adminStatus');
const loginForm = document.getElementById('adminLoginForm');
const loginStatus = document.getElementById('adminLoginStatus');
const form = document.getElementById('resourceForm');
const resourceFormStatus = document.getElementById('resourceFormStatus');
const knowledgeForm = document.getElementById('knowledgeForm');
const knowledgeFormStatus = document.getElementById('knowledgeFormStatus');
const list = document.getElementById('adminList');
const refreshButton = document.getElementById('refreshAdmin');
const tabButtons = document.querySelectorAll('[data-admin-tab]');
const adminMenuToggle = document.getElementById('adminMenuToggle');
const adminSidebar = document.getElementById('adminSidebar');
const adminNavItems = document.querySelectorAll('[data-admin-section]');
const adminSectionContents = document.querySelectorAll('#adminConsole .section-content');
let adminData = { resources: [], students: [], logs: [], knowledge: [] };
let activeTab = 'resources';
let editingKnowledgeId = null;

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  loginStatus.textContent = 'Checking credentials...';

  try {
    const data = await postJson('/auth/login', {
      email: value('adminLoginEmail'),
      password: value('adminLoginPassword'),
    });
    if (data.user.role !== 'admin') {
      loginStatus.textContent = 'This account is not an administrator.';
      return;
    }
    showConsole(data.user);
  } catch (error) {
    loginStatus.textContent = error.message;
  }
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  resourceFormStatus.textContent = 'Saving';

  try {
    await postJson('/admin/resources', {
      title: value('adminTitle'),
      course: value('adminCourse'),
      type: value('adminType'),
      link: value('adminLink'),
      description: value('adminDescription'),
      department: value('adminDepartment'),
      level: value('adminLevel'),
      learning_style: value('adminLearningStyle'),
      difficulty: value('adminDifficulty'),
      keywords: splitList(value('adminKeywords')),
      is_active: true,
    });
    form.reset();
    resourceFormStatus.textContent = 'Saved';
    await loadAdmin();
  } catch (error) {
    resourceFormStatus.textContent = 'Error';
  }
});

knowledgeForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  knowledgeFormStatus.textContent = 'Saving';
  try {
    const data = {
      title: value('knowledgeTitle'),
      category: value('knowledgeCategory'),
      course: value('knowledgeCourse'),
      question_patterns: splitList(value('knowledgePatterns')),
      approved_answer: value('knowledgeAnswer'),
      keywords: splitList(value('knowledgeKeywords')),
      audience: 'students',
      is_active: true,
    };
    if (editingKnowledgeId) {
      await putJson(`/knowledge/${editingKnowledgeId}`, data);
      knowledgeFormStatus.textContent = 'Updated';
      editingKnowledgeId = null;
      knowledgeForm.querySelector('button').textContent = 'Add guidance';
    } else {
      await postJson('/knowledge', data);
      knowledgeFormStatus.textContent = 'Saved';
    }
    knowledgeForm.reset();
    await loadAdmin();
  } catch (error) {
    knowledgeFormStatus.textContent = 'Error';
  }
});

tabButtons.forEach((button) => {
  button.addEventListener('click', () => {
    activeTab = button.dataset.adminTab;
    tabButtons.forEach((item) => item.classList.toggle('active', item === button));
    renderActiveTab();
  });
});

refreshButton.addEventListener('click', loadAdmin);
bootstrap();

async function bootstrap() {
  try {
    const data = await getJson('/auth/me');
    if (data.user && data.user.role === 'admin') {
      showConsole(data.user);
      return;
    }
  } catch (error) {
    adminStatus.textContent = 'Login required';
  }

  adminGate.classList.remove('hidden');
}

async function showConsole(user) {
  adminGate.classList.add('hidden');
  adminConsole.classList.remove('hidden');
  adminStatus.textContent = user.full_name || 'Administrator';
  await loadAdmin();
}

async function loadAdmin() {
  list.innerHTML = '<div class="message assistant typing"><span></span><span></span><span></span><small>Loading console data</small></div>';
  const [resources, students, logs, knowledge] = await Promise.all([
    getJson('/admin/resources'),
    getJson('/admin/students'),
    getJson('/admin/logs'),
    getJson('/knowledge'),
  ]);

  adminData = {
    resources: resources.resources || [],
    students: students.students || [],
    logs: logs.logs || [],
    knowledge: knowledge.knowledge || [],
  };
  renderActiveTab();
}

function renderActiveTab() {
  list.textContent = '';
  addMetricRow(adminData.resources, adminData.students, adminData.logs);
  if (activeTab === 'resources') {
    addSection('Resources', adminData.resources, (item) => `${item.title} - ${item.course} - ${item.type}`);
  } else if (activeTab === 'knowledge') {
    addSection('Approved Guidance', adminData.knowledge, (item) => `${item.title} - ${item.category} - ${item.course || 'General'}`);
  } else if (activeTab === 'students') {
    addSection('Student Profiles', adminData.students, (item) => `${item.user_id} - ${item.department || 'No department'} - ${item.level || 'No level'}`);
  } else {
    addSection('Recent Support Logs', adminData.logs, (item) => `${item.user_id} - ${formatText(item.support_category || 'academic support')} - ${item.urgency || 'medium'} - ${item.message}`);
  }
}

function addMetricRow(resources, students, logs) {
  const row = document.createElement('div');
  row.className = 'resource-meta';
  row.appendChild(metric('Resources', resources.length));
  row.appendChild(metric('Students', students.length));
  row.appendChild(metric('Recent logs', logs.length));
  list.appendChild(row);
}

function metric(label, valueText) {
  const pill = document.createElement('span');
  pill.className = 'tag';
  pill.textContent = `${label}: ${valueText}`;
  return pill;
}

function addSection(title, rows, render) {
  const header = document.createElement('h3');
  header.textContent = title;
  list.appendChild(header);

  if (rows.length === 0) {
    const empty = document.createElement('div');
    empty.className = 'empty-state';
    empty.textContent = 'No records yet.';
    list.appendChild(empty);
    return;
  }

  rows.slice(0, 12).forEach((row) => {
    const card = document.createElement('article');
    card.className = 'resource-card';
    
    const contentDiv = document.createElement('div');
    contentDiv.textContent = render(row);
    card.appendChild(contentDiv);

    if (activeTab === 'knowledge') {
      const buttonContainer = document.createElement('div');
      buttonContainer.style.display = 'flex';
      buttonContainer.style.gap = '8px';
      buttonContainer.style.marginTop = '10px';

      const editButton = document.createElement('button');
      editButton.className = 'ghost-button';
      editButton.textContent = 'Edit';
      editButton.type = 'button';
      editButton.addEventListener('click', () => {
        editingKnowledgeId = row.id;
        document.getElementById('knowledgeTitle').value = row.title;
        document.getElementById('knowledgeCategory').value = row.category;
        document.getElementById('knowledgeCourse').value = row.course || '';
        document.getElementById('knowledgePatterns').value = row.question_patterns.replace(/\n/g, ', ');
        document.getElementById('knowledgeAnswer').value = row.approved_answer;
        document.getElementById('knowledgeKeywords').value = row.keywords;
        knowledgeForm.querySelector('button').textContent = 'Update guidance';
        knowledgeFormStatus.textContent = 'Editing';
      });

      const deleteButton = document.createElement('button');
      deleteButton.className = 'ghost-button';
      deleteButton.textContent = 'Delete';
      deleteButton.type = 'button';
      deleteButton.addEventListener('click', async () => {
        if (confirm('Are you sure you want to delete this guidance?')) {
          try {
            await deleteJson(`/knowledge/${row.id}`);
            await loadAdmin();
          } catch (error) {
            console.error(error);
          }
        }
      });

      buttonContainer.appendChild(editButton);
      buttonContainer.appendChild(deleteButton);
      card.appendChild(buttonContainer);
    }

    list.appendChild(card);
  });
}

async function getJson(path) {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'same-origin',
    headers: { 'Accept': 'application/json' },
  });
  return parseResponse(response);
}

async function postJson(path, body) {
  const response = await fetch(`${API_BASE}${path}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify(body),
  });
  return parseResponse(response);
}

async function putJson(path, body) {
  const response = await fetch(`${API_BASE}${path}`, {
    method: 'PUT',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify(body),
  });
  return parseResponse(response);
}

async function deleteJson(path) {
  const response = await fetch(`${API_BASE}${path}`, {
    method: 'DELETE',
    credentials: 'same-origin',
    headers: { 'Accept': 'application/json' },
  });
  return parseResponse(response);
}

async function parseResponse(response) {
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(data.error || `Request failed with status ${response.status}`);
  }
  return data;
}

function value(id) {
  return document.getElementById(id).value.trim();
}

function splitList(raw) {
  return raw.split(',').map((item) => item.trim()).filter(Boolean);
}

function formatText(valueText) {
  return String(valueText).replace(/_/g, ' ');
}

adminMenuToggle.addEventListener('click', () => {
  adminSidebar.classList.toggle('open');
});

adminNavItems.forEach((navItem) => {
  navItem.addEventListener('click', () => {
    const section = navItem.dataset.adminSection;
    
    adminNavItems.forEach((item) => item.classList.remove('active'));
    navItem.classList.add('active');
    
    adminSectionContents.forEach((content) => content.classList.remove('active'));
    document.getElementById(`admin${section.charAt(0).toUpperCase() + section.slice(1)}Section`).classList.add('active');
    
    adminSidebar.classList.remove('open');
  });
});
