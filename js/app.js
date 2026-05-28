const API_BASE = window.STUDENT_SUPPORT_API_BASE || '../backend/api/index.php';

const homeScreen = document.getElementById('homeScreen');
const authScreen = document.getElementById('authScreen');
const appScreen = document.getElementById('appScreen');
const loginTab = document.getElementById('loginTab');
const signupTab = document.getElementById('signupTab');
const loginForm = document.getElementById('loginForm');
const signupForm = document.getElementById('signupForm');
const authStatus = document.getElementById('authStatus');
const sessionUser = document.getElementById('sessionUser');
const adminLink = document.getElementById('adminLink');
const staffLink = document.getElementById('staffLink');
const logoutButton = document.getElementById('logoutButton');
const searchForm = document.getElementById('searchForm');
const keywordsInput = document.getElementById('keywordsInput');
const resultsList = document.getElementById('resultsList');
const profileForm = document.getElementById('profileForm');
const profileStatus = document.getElementById('profileStatus');
const departmentInput = document.getElementById('departmentInput');
const levelInput = document.getElementById('levelInput');
const coursesInput = document.getElementById('coursesInput');
const learningStyleInput = document.getElementById('learningStyleInput');
const supportNeedsInput = document.getElementById('supportNeedsInput');
const academicGoalsInput = document.getElementById('academicGoalsInput');

let currentUser = null;

loginTab.addEventListener('click', () => setAuthMode('login'));
signupTab.addEventListener('click', () => setAuthMode('signup'));
logoutButton.addEventListener('click', logout);
searchForm.addEventListener('submit', searchResources);
profileForm.addEventListener('submit', saveProfile);

document.getElementById('homeLoginBtn').addEventListener('click', () => showAuthScreen('login'));
document.getElementById('homeSignupBtn').addEventListener('click', () => showAuthScreen('signup'));
document.getElementById('heroGetStarted').addEventListener('click', () => showAuthScreen('signup'));
document.getElementById('backToHomeBtn').addEventListener('click', () => {
  authScreen.classList.add('hidden');
  homeScreen.classList.remove('hidden');
  authStatus.textContent = '';
});

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  authStatus.textContent = 'Signing in...';

  try {
    const data = await postJson('/auth/login', {
      email: value('loginEmail'),
      password: value('loginPassword'),
    });
    await enterApp(data.user);
  } catch (error) {
    authStatus.textContent = error.message;
  }
});

signupForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  authStatus.textContent = 'Creating account...';

  try {
    const data = await postJson('/auth/signup', {
      full_name: value('signupName'),
      email: value('signupEmail'),
      password: value('signupPassword'),
      role: 'student',
      department: value('signupDepartment'),
      level: value('signupLevel'),
      current_courses: [],
      preferred_resource_types: [],
      support_needs: [],
      academic_goals: '',
      learning_style: '',
    });
    await enterApp(data.user);
  } catch (error) {
    authStatus.textContent = error.message;
  }
});

async function bootstrap() {
  try {
    const data = await getJson('/auth/me');
    if (data.authenticated && data.user) {
      await enterApp(data.user);
    }
  } catch (error) {
    authStatus.textContent = '';
  }
}

async function enterApp(user) {
  currentUser = user;
  homeScreen.classList.add('hidden');
  authScreen.classList.add('hidden');
  appScreen.classList.remove('hidden');
  sessionUser.textContent = user.full_name || user.email;
  adminLink.hidden = user.role !== 'admin';
  staffLink.hidden = !['admin', 'staff'].includes(user.role);
  await Promise.all([loadProfile(), searchResources()]);
}

async function logout() {
  await postJson('/auth/logout', {});
  currentUser = null;
  appScreen.classList.add('hidden');
  homeScreen.classList.remove('hidden');
  resultsList.innerHTML = '<div class="empty-state">Search for resources to see matched recommendations.</div>';
}

function setAuthMode(mode) {
  const signup = mode === 'signup';
  signupForm.classList.toggle('hidden', !signup);
  loginForm.classList.toggle('hidden', signup);
  signupTab.classList.toggle('active', signup);
  loginTab.classList.toggle('active', !signup);
}

function showAuthScreen(mode) {
  homeScreen.classList.add('hidden');
  authScreen.classList.remove('hidden');
  setAuthMode(mode);
}

async function loadProfile() {
  try {
    const data = await getJson('/profile');
    applyProfile(data.profile || {});
    profileStatus.textContent = 'Loaded';
  } catch (error) {
    profileStatus.textContent = 'New';
  }
}

function applyProfile(profile) {
  departmentInput.value = profile.department || '';
  levelInput.value = profile.level || '';
  coursesInput.value = Array.isArray(profile.current_courses) ? profile.current_courses.join(', ') : profile.current_courses || '';
  learningStyleInput.value = profile.learning_style || '';
  supportNeedsInput.value = profile.support_needs || '';
  academicGoalsInput.value = profile.academic_goals || '';
}

async function saveProfile(event) {
  event.preventDefault();
  profileStatus.textContent = 'Saving';
  try {
    await postJson('/profile', {
      department: departmentInput.value.trim(),
      level: levelInput.value.trim(),
      current_courses: coursesInput.value.split(',').map((item) => item.trim()).filter(Boolean),
      learning_style: learningStyleInput.value,
      support_needs: supportNeedsInput.value.trim(),
      academic_goals: academicGoalsInput.value.trim(),
    });
    profileStatus.textContent = 'Saved';
  } catch (error) {
    profileStatus.textContent = 'Error';
  }
}

async function searchResources(event) {
  if (event) event.preventDefault();
  const keywords = keywordsInput.value.trim();
  if (!keywords) {
    resultsList.innerHTML = '<div class="empty-state">Search for resources to see matched recommendations.</div>';
    return;
  }

  resultsList.innerHTML = '<div class="empty-state">Searching resources...</div>';
  try {
    const keywordArray = keywords.split(/[,\s]+/).map((item) => item.trim()).filter(Boolean);
    const data = await postJson('/recommend', {
      keywords: keywordArray,
    });
    renderResults(data.recommendations || []);
  } catch (error) {
    resultsList.innerHTML = `<div class="empty-state">${error.message}</div>`;
  }
}

function renderResults(resources) {
  resultsList.textContent = '';
  if (resources.length === 0) {
    resultsList.innerHTML = '<div class="empty-state">No recommendations found.</div>';
    return;
  }

  resources.forEach((resource) => {
    const card = document.createElement('article');
    card.className = 'resource-card';
    card.innerHTML = `
      <div class="resource-card-header">
        <strong>${resource.title || 'Untitled'}</strong>
        <span>${resource.type || 'Resource'}</span>
      </div>
      <p>${resource.description || ''}</p>
      <p><strong>Course:</strong> ${resource.course || 'General'}</p>
      <p><strong>Keywords:</strong> ${resource.keywords || 'None'}</p>
      <a class="ghost-link" href="${resource.link || '#'}" target="_blank" rel="noopener noreferrer">Open resource</a>
    `;
    resultsList.appendChild(card);
  });
}

async function getJson(path) {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  });
  return parseResponse(response);
}

async function postJson(path, body) {
  const response = await fetch(`${API_BASE}${path}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(body),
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

bootstrap();