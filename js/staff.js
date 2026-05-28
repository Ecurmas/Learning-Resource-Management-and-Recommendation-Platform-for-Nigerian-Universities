const API_BASE = window.STUDENT_SUPPORT_API_BASE || '../backend/api/index.php';
const gate = document.getElementById('staffGate');
const consoleEl = document.getElementById('staffConsole');
const statusEl = document.getElementById('staffStatus');
const loginForm = document.getElementById('staffLoginForm');
const signupForm = document.getElementById('staffSignupForm');
const loginTab = document.getElementById('staffLoginTab');
const signupTab = document.getElementById('staffSignupTab');
const loginStatus = document.getElementById('staffLoginStatus');
const resourceForm = document.getElementById('staffResourceForm');
const list = document.getElementById('staffList');

loginTab.addEventListener('click', () => mode('login'));
signupTab.addEventListener('click', () => mode('signup'));
document.getElementById('refreshStaff').addEventListener('click', loadStaff);

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    const data = await postJson('/auth/login', { email: value('staffLoginEmail'), password: value('staffLoginPassword') });
    if (!['staff', 'admin'].includes(data.user.role)) {
      loginStatus.textContent = 'This account does not have staff access.';
      return;
    }
    show(data.user);
  } catch (error) {
    loginStatus.textContent = error.message;
  }
});

signupForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  try {
    const data = await postJson('/auth/signup', {
      full_name: value('staffSignupName'),
      email: value('staffSignupEmail'),
      password: value('staffSignupPassword'),
      role: 'staff',
    });
    show(data.user);
  } catch (error) {
    loginStatus.textContent = error.message;
  }
});

resourceForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  await postJson('/admin/resources', {
    title: value('staffTitle'),
    course: value('staffCourse'),
    type: value('staffType'),
    link: value('staffLink'),
    description: value('staffDescription'),
    keywords: splitList(value('staffKeywords')),
    department: '',
    level: '',
    learning_style: '',
    difficulty: '',
    is_active: true,
  });
  resourceForm.reset();
  await loadStaff();
});

bootstrap();

async function bootstrap() {
  try {
    const data = await getJson('/auth/me');
    if (data.user && ['staff', 'admin'].includes(data.user.role)) {
      show(data.user);
      return;
    }
  } catch (error) {}
  gate.classList.remove('hidden');
}

async function show(user) {
  gate.classList.add('hidden');
  consoleEl.classList.remove('hidden');
  statusEl.textContent = user.full_name || user.email;
  await loadStaff();
}

async function loadStaff() {
  list.innerHTML = '<div class="message assistant typing"><span></span><span></span><span></span><small>Loading staff analytics</small></div>';
  const data = await getJson('/staff/analytics');
  list.textContent = '';
  addSection('My Materials', data.resources || [], (item) => `${item.title} - ${item.course} - ${item.type}`);
  addSection('Recommendation Analytics', data.analytics || [], (item) => `${item.title} - ${item.recommendation_count} recommendations`);
  addSection('My Guidance Entries', data.knowledge || [], (item) => `${item.title} - ${item.category}`);
}

function addSection(title, rows, render) {
  const h = document.createElement('h3');
  h.textContent = title;
  list.appendChild(h);
  if (rows.length === 0) {
    const empty = document.createElement('div');
    empty.className = 'empty-state';
    empty.textContent = 'Nothing here yet.';
    list.appendChild(empty);
    return;
  }
  rows.forEach((row) => {
    const card = document.createElement('article');
    card.className = 'resource-card';
    card.textContent = render(row);
    list.appendChild(card);
  });
}

function mode(valueText) {
  const signup = valueText === 'signup';
  signupForm.classList.toggle('hidden', !signup);
  loginForm.classList.toggle('hidden', signup);
  signupTab.classList.toggle('active', signup);
  loginTab.classList.toggle('active', !signup);
}

async function getJson(path) {
  const response = await fetch(`${API_BASE}${path}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
  return parse(response);
}

async function postJson(path, body) {
  const response = await fetch(`${API_BASE}${path}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(body),
  });
  return parse(response);
}

async function parse(response) {
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.error || 'Request failed');
  return data;
}

function value(id) { return document.getElementById(id).value.trim(); }
function splitList(raw) { return raw.split(',').map((item) => item.trim()).filter(Boolean); }
