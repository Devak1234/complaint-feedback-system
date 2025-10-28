// Basic helpers to call PHP routes
// Project root assumed as /project2 (XAMPP default when placed under htdocs/project2)
// Using absolute paths avoids relative-path mistakes from nested pages
const PROJECT_BASE = '/project2';
const API = {
  auth: `${PROJECT_BASE}/backend/routes/auth.php`,
  complaints: `${PROJECT_BASE}/backend/routes/complaints.php`,
  feedback: `${PROJECT_BASE}/backend/routes/feedback.php`,
  analytics: `${PROJECT_BASE}/backend/routes/analytics.php`,
  exportCsv: `${PROJECT_BASE}/backend/routes/export.php`
};

function toast(msg, isError = false){
  const toastEl = document.getElementById('toast');
  if (!toastEl) return;
  toastEl.textContent = msg;
  toastEl.classList.toggle('error', isError);
  toastEl.classList.remove('hidden');
  toastEl.classList.add('show');
  setTimeout(() => {
    toastEl.classList.remove('show');
    setTimeout(() => toastEl.classList.add('hidden'), 300);
  }, 3000);
}

// Registration logic
const registerForm = document.getElementById('registerForm');
if (registerForm){
  const roleSel = document.getElementById('role');
  const studentBlock = document.querySelector('.role-student');
  const facultyBlock = document.querySelector('.role-faculty');

  // Function to enable/disable inputs based on visibility
  const toggleInputs = (role) => {
    // Disable all role-specific inputs first
    document.querySelectorAll('.role-section input').forEach(input => {
      input.disabled = true;
      input.required = false;
    });

    // Enable inputs for selected role
    if (role === 'student') {
      studentBlock.querySelectorAll('input').forEach(input => {
        input.disabled = false;
        if (input.name === 'roll_no' || input.name === 'student_department' || input.name === 'year_level') {
          input.required = true;
        }
      });
    } else if (role === 'faculty') {
      facultyBlock.querySelectorAll('input').forEach(input => {
        input.disabled = false;
        if (input.name === 'employee_no' || input.name === 'faculty_department') {
          input.required = true;
        }
      });
    }
  };

  roleSel.addEventListener('change', ()=>{
    // Hide all role sections first
    document.querySelectorAll('.role-section').forEach(section => {
      section.classList.add('hidden');
    });
    // Show the selected role section and toggle inputs
    if (roleSel.value === 'student') {
      studentBlock.classList.remove('hidden');
      toggleInputs('student');
    } else if (roleSel.value === 'faculty') {
      facultyBlock.classList.remove('hidden');
      toggleInputs('faculty');
    } else {
      toggleInputs(''); // Disable all
    }
  });

  registerForm.addEventListener('submit', async (e)=>{
    e.preventDefault();

    const role = document.getElementById('role').value;
    if (!role) {
      toast('Please select a role', true);
      return;
    }

    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    if (password !== confirmPassword) {
      toast('Passwords do not match', true);
      return;
    }

    // Validate role-specific fields
    if (role === 'student') {
      const rollNo = document.querySelector('input[name="roll_no"]').value.trim();
      const department = document.querySelector('input[name="student_department"]').value.trim();
      const yearLevel = document.querySelector('input[name="year_level"]').value.trim();
      if (!rollNo || !department || !yearLevel) {
        toast('Roll number, department, and year are required for students', true);
        return;
      }
    } else if (role === 'faculty') {
      const employeeNo = document.querySelector('input[name="employee_no"]').value.trim();
      const department = document.querySelector('input[name="faculty_department"]').value.trim();
      if (!employeeNo || !department) {
        toast('Employee number and department are required for faculty', true);
        return;
      }
    }

    const submitBtn = registerForm.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.dataset.label = submitBtn.textContent;
    submitBtn.textContent = 'Creating Account...';

    try{
      const fd = new FormData(registerForm);

      // Clean up FormData - remove disabled fields and rename department fields
      const cleanData = {};
      for (let [key, value] of fd.entries()) {
        if (key === 'student_department' || key === 'faculty_department') {
          cleanData['department'] = value;
        } else if (key !== 'confirm_password') { // Don't send confirm password
          cleanData[key] = value;
        }
      }

      // Convert to JSON for cleaner backend handling
      const res = await fetch(`${API.auth}?action=register`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(cleanData)
      });

      const json = await res.json();
      if (json.ok){
        toast('Account created successfully! Please login.');
        setTimeout(() => location.href = 'login.html', 1500);
      } else {
        toast(json.message || 'Registration failed', true);
      }
    } catch(err){
      console.error('Registration error:', err);
      toast('Network error. Please try again.', true);
    } finally{
      submitBtn.disabled = false;
      submitBtn.textContent = submitBtn.dataset.label;
    }
  });
}

// Login
const loginForm = document.getElementById('loginForm');
if (loginForm){
  loginForm.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const submitBtn = loginForm.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.dataset.label = submitBtn.textContent;
    submitBtn.textContent = 'Signing in...';

    try{
      const fd = new FormData(loginForm);
      const res = await fetch(`${API.auth}?action=login`, {
        method: 'POST',
        body: fd,
        headers: {
          'Accept': 'application/json'
        }
      });
      const json = await res.json();
      if (json.ok){
        const role = json.data.user.role;
        toast('Login successful!');
        setTimeout(() => {
          if (role === 'student') location.href = `${PROJECT_BASE}/frontend/student/dashboard.html`;
          else if (role === 'faculty') location.href = `${PROJECT_BASE}/frontend/faculty/dashboard.html`;
          else location.href = `${PROJECT_BASE}/frontend/admin/dashboard.html`;
        }, 1000);
      } else {
        toast(json.message || 'Login failed', true);
      }
    } catch(err) {
      console.error('Login error:', err);
      toast('Network error. Please check your connection and try again.', true);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = submitBtn.dataset.label;
    }
  });
}

// Logout
const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn){
  logoutBtn.addEventListener('click', async ()=>{
    try {
      const res = await fetch(`${API.auth}?action=logout`, { method: 'POST' });
      const json = await res.json();
      if (json.ok) {
        toast('Logged out successfully');
        // Clear any cached data
        localStorage.clear();
        sessionStorage.clear();
        // Redirect to login page
        setTimeout(() => {
          location.href = `${PROJECT_BASE}/frontend/login.html`;
        }, 1000);
      } else {
        toast('Logout failed', true);
      }
    } catch (err) {
      console.error('Logout error:', err);
      toast('Network error during logout', true);
      // Still redirect even if logout request fails
      setTimeout(() => {
        location.href = `${PROJECT_BASE}/frontend/login.html`;
      }, 1000);
    }
  });
}

// Guard helpers
async function ensureAuthOrRedirect(expectedRole){
  const res = await fetch(`${API.auth}?action=me`);
  const json = await res.json();
  if (!json.ok){ location.href = `${PROJECT_BASE}/frontend/login.html`; return; }
  if (expectedRole && json.data.user.role !== expectedRole){ location.href = `${PROJECT_BASE}/frontend/login.html`; }
}

// Faculty analytics rendering
async function loadFacultyAnalytics(){
  const r = await fetch(`${API.analytics}?action=faculty`);
  const j = await r.json();
  if (!j.ok) return;
  const statusMap = Object.fromEntries(j.data.statusCounts.map(s=>[s.status,s.total]));
  document.getElementById('metricTotal').innerText = Object.values(statusMap).reduce((a,b)=>a+b,0);
  document.getElementById('metricPending').innerText = (statusMap['Pending']||0);
  document.getElementById('metricInProgress').innerText = (statusMap['In Progress']||0);
  document.getElementById('metricResolved').innerText = (statusMap['Resolved']||0);
}

// Load faculty profile
async function loadFacultyProfile(){
  const r = await fetch(`${API.auth}?action=me`);
  const j = await r.json();
  if (!j.ok) return;
  const user = j.data.user;
  document.getElementById('facultyName').innerText = user.name || 'N/A';
  document.getElementById('facultyNo').innerText = user.employee_no || 'N/A';
  document.getElementById('facultyDept').innerText = user.department || 'N/A';
  // For top nav
  const userNameEl = document.getElementById('userName');
  if (userNameEl) userNameEl.innerText = user.name || 'Faculty';
}

// Load recent assigned complaints for faculty
async function loadRecentAssignedComplaints(){
  const res = await fetch(`${API.complaints}?action=assigned`);
  const j = await res.json();
  if (!j.ok) return;
  const complaints = j.data.complaints.slice(0, 3); // Limit to 3
  const container = document.getElementById('recentComplaints');
  if (!container) return;
  container.innerHTML = '';
  if (complaints.length === 0) {
    container.innerHTML = '<p>No assigned complaints yet.</p>';
    return;
  }
  complaints.forEach(c => {
    const statusClass = c.status === 'Resolved' ? 'resolved' : (c.status === 'In Progress' ? 'in-progress' : 'pending');
    const card = document.createElement('div');
    card.className = 'complaint-card';
    card.innerHTML = `
      <h4>${c.title}</h4>
      <span class="status ${statusClass}">${c.status}</span>
      <p class="date">Assigned on: ${new Date(c.created_at).toLocaleDateString()}</p>
    `;
    container.appendChild(card);
  });
}

// Admin analytics rendering
async function loadAdminAnalytics(){
  const r = await fetch(`${API.analytics}`);
  const j = await r.json();
  if (!j.ok) return;
  const statusMap = Object.fromEntries(j.data.statusCounts.map(s=>[s.status,s.total]));
  document.getElementById('metricTotalComplaints').innerText = Object.values(statusMap).reduce((a,b)=>a+b,0);
  document.getElementById('metricPending').innerText = (statusMap['Pending']||0);
  document.getElementById('metricInProgress').innerText = (statusMap['In Progress']||0);
  document.getElementById('metricResolved').innerText = (statusMap['Resolved']||0);
}

// Load admin profile
async function loadAdminProfile(){
  const r = await fetch(`${API.auth}?action=me`);
  const j = await r.json();
  if (!j.ok) return;
  const user = j.data.user;
  // For top nav
  const userNameEl = document.getElementById('userName');
  if (userNameEl) userNameEl.innerText = user.name || 'Admin';
}
// Student analytics rendering
async function loadStudentAnalytics(){
  const r = await fetch(`${API.analytics}`);
  const j = await r.json();
  if (!j.ok) return;
  const statusMap = Object.fromEntries(j.data.statusCounts.map(s=>[s.status,s.total]));
  document.getElementById('metricOpen').innerText = (statusMap['Pending']||0) + (statusMap['In Progress']||0);
  document.getElementById('metricResolved').innerText = (statusMap['Resolved']||0);
  document.getElementById('metricTotal').innerText = Object.values(statusMap).reduce((a,b)=>a+b,0);

  // Load feedback count
  const fr = await fetch(`${API.feedback}?action=count`);
  const fj = await fr.json();
  document.getElementById('metricFeedback').innerText = fj.ok ? fj.data.count : 0;
}

// Load student profile
async function loadStudentProfile(){
   const r = await fetch(`${API.auth}?action=me`);
   const j = await r.json();
   if (!j.ok) return;
   const user = j.data.user;
   document.getElementById('studentName').innerText = user.name || 'N/A';
   document.getElementById('studentNo').innerText = user.roll_no || 'N/A';
   document.getElementById('studentDept').innerText = user.department || 'N/A';
   document.getElementById('studentYear').innerText = user.year_level || 'N/A';
   // For top nav
   const userNameEl = document.getElementById('userName');
   if (userNameEl) userNameEl.innerText = user.name || 'Student';
}

// Load recent complaints for dashboard
async function loadRecentComplaints(){
  const res = await fetch(`${API.complaints}?action=list`);
  const j = await res.json();
  if (!j.ok) return;
  const complaints = j.data.complaints.slice(0, 3); // Limit to 3
  const container = document.getElementById('recentComplaints');
  if (!container) return;
  container.innerHTML = '';
  if (complaints.length === 0) {
    container.innerHTML = '<p>No complaints yet.</p>';
    return;
  }
  complaints.forEach(c => {
    const statusClass = c.status === 'Resolved' ? 'resolved' : (c.status === 'In Progress' ? 'in-progress' : 'pending');
    const card = document.createElement('div');
    card.className = 'complaint-card';
    card.innerHTML = `
      <h4>${c.title}</h4>
      <span class="status ${statusClass}">${c.status}</span>
      <p class="date">Submitted on: ${new Date(c.created_at).toLocaleDateString()}</p>
    `;
    container.appendChild(card);
  });
}

// Complaint submission
const complaintForm = document.getElementById('complaintForm');
if (complaintForm){
  complaintForm.addEventListener('submit', async (e)=>{
    e.preventDefault();

    // Client-side validation
    const title = complaintForm.title.value.trim();
    const category = complaintForm.category.value;
    const description = complaintForm.description.value.trim();
    const attachment = complaintForm.attachment.files[0];

    if (!title) {
      toast('Please enter a complaint title', true);
      return;
    }
    if (!category) {
      toast('Please select a category', true);
      return;
    }
    if (!description) {
      toast('Please enter a description', true);
      return;
    }
    if (attachment) {
      const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
      if (!allowedTypes.includes(attachment.type)) {
        toast('Invalid file type. Only PDF, JPG, PNG allowed', true);
        return;
      }
      if (attachment.size > 5 * 1024 * 1024) {
        toast('File too large. Maximum 5MB allowed', true);
        return;
      }
    }

    const submitBtn = complaintForm.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    try {
      const fd = new FormData(complaintForm);
      const r = await fetch(`${API.complaints}?action=create`, { method: 'POST', body: fd });
      const j = await r.json();
      if (j.ok) {
        toast('Complaint submitted successfully');
        complaintForm.reset();
        loadComplaints && loadComplaints();
      } else {
        toast(j.message || 'Failed to submit complaint', true);
      }
    } catch (err) {
      console.error(err);
      toast('Network error. Please try again.', true);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit Complaint';
    }
  });
}

// Global variable for complaints data
let allComplaints = [];

// Load complaints list for student
async function loadComplaints(){
  const res = await fetch(`${API.complaints}?action=list`);
  const j = await res.json();
  if (!j.ok) return;
  allComplaints = j.data.complaints;
  renderComplaints(allComplaints);
}

// Render complaints with filtering
function renderComplaints(complaints){
  const tbody = document.querySelector('#complaintsTable tbody');
  if (!tbody) return;
  tbody.innerHTML = '';
  complaints.forEach(c=>{
    const tr = document.createElement('tr');
    const pillClass = c.status==='Resolved'?'resolved':(c.status==='In Progress'?'inprogress':'pending');
    tr.innerHTML = `<td>${c.id}</td><td>${c.title}</td><td>${c.category}</td><td><span class="pill ${pillClass}">${c.status}</span></td><td>${new Date(c.created_at).toLocaleDateString()}</td>`;
    tbody.appendChild(tr);
  });
}

// Filter complaints
function filterComplaints(){
  const categoryFilter = document.getElementById('filterCategory').value;
  const statusFilter = document.getElementById('filterStatus').value;
  const searchTerm = document.getElementById('searchInput').value.toLowerCase();

  let filtered = allComplaints.filter(c => {
    const matchesCategory = !categoryFilter || c.category === categoryFilter;
    const matchesStatus = !statusFilter || c.status === statusFilter;
    const matchesSearch = !searchTerm || c.title.toLowerCase().includes(searchTerm);
    return matchesCategory && matchesStatus && matchesSearch;
  });

  renderComplaints(filtered);
}

// Filter feedback
function filterFeedback(){
  const ratingFilter = document.getElementById('filterRating').value;
  const searchTerm = document.getElementById('searchInput').value.toLowerCase();

  let filtered = allFeedback.filter(f => {
    const matchesRating = !ratingFilter || f.rating == ratingFilter;
    const matchesSearch = !searchTerm || f.course.toLowerCase().includes(searchTerm) || (f.comment && f.comment.toLowerCase().includes(searchTerm));
    return matchesRating && matchesSearch;
  });

  renderFeedback(filtered);
}

// Add event listeners for filters
document.addEventListener('DOMContentLoaded', () => {
  const filterCategory = document.getElementById('filterCategory');
  const filterStatus = document.getElementById('filterStatus');
  const filterRating = document.getElementById('filterRating');
  const searchInput = document.getElementById('searchInput');

  if (filterCategory) filterCategory.addEventListener('change', filterComplaints);
  if (filterStatus) filterStatus.addEventListener('change', filterComplaints);
  if (filterRating) filterRating.addEventListener('change', filterFeedback);
  if (searchInput) {
    const searchInputs = document.querySelectorAll('#searchInput');
    searchInputs.forEach(input => input.addEventListener('input', () => {
      if (input.closest('#feedbackTable')) filterFeedback();
      else filterComplaints();
    }));
  }
});

window.loadFacultyAnalytics = loadFacultyAnalytics;
window.loadFacultyProfile = loadFacultyProfile;
window.loadRecentAssignedComplaints = loadRecentAssignedComplaints;
window.loadAdminAnalytics = loadAdminAnalytics;
window.loadAdminProfile = loadAdminProfile;
// Global variable for feedback data
let allFeedback = [];

// Load feedback list for student
async function loadFeedback(){
  const res = await fetch(`${API.feedback}?action=list`);
  const j = await res.json();
  if (!j.ok) return;
  allFeedback = j.data.feedback;
  renderFeedback(allFeedback);
}

// Render feedback with cards
function renderFeedback(feedback){
  const container = document.getElementById('feedbackContainer');
  const emptyState = document.getElementById('emptyState');
  if (!container) return;

  container.innerHTML = '';

  if (feedback.length === 0) {
    emptyState.style.display = 'block';
    return;
  }

  emptyState.style.display = 'none';

  const ratingMap = {5: 'Excellent', 4: 'Good', 3: 'Average', 2: 'Poor', 1: 'Very Poor'};
  const ratingColors = {5: '#10b981', 4: '#3b82f6', 3: '#f59e0b', 2: '#f97316', 1: '#ef4444'};

  feedback.forEach(f=>{
    const card = document.createElement('article');
    card.className = 'feedback-card';

    // Generate star rating
    const stars = Array.from({length: 5}, (_, i) => {
      const starClass = i < f.rating ? 'star' : 'star empty';
      return `<span class="${starClass}">⭐</span>`;
    }).join('');

    card.innerHTML = `
      <div class="feedback-card-header">
        <div>
          <div class="feedback-course">${f.course}</div>
          <div class="feedback-rating">
            <div class="rating-stars">${stars}</div>
            <span class="rating-label" style="color: ${ratingColors[f.rating]}">${ratingMap[f.rating]}</span>
          </div>
        </div>
      </div>
      ${f.comment ? `<div class="feedback-comment">${f.comment}</div>` : ''}
      <div class="feedback-date">${new Date(f.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      })}</div>
    `;

    container.appendChild(card);
  });
}

// Feedback submission
const feedbackForm = document.getElementById('feedbackForm');
if (feedbackForm){
  feedbackForm.addEventListener('submit', async (e)=>{
    e.preventDefault();

    // Client-side validation
    const course = feedbackForm.course.value.trim();
    const rating = feedbackForm.rating.value;
    if (!course) {
      toast('Please enter a course', true);
      return;
    }
    if (!rating) {
      toast('Please select a rating', true);
      return;
    }

    const submitBtn = feedbackForm.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    try {
      const fd = new FormData(feedbackForm);
      const r = await fetch(`${API.feedback}?action=create`, { method: 'POST', body: fd });
      const j = await r.json();
      if (j.ok) {
        toast('Feedback submitted successfully');
        feedbackForm.reset();
        loadFeedback && loadFeedback();
      } else {
        toast(j.message || 'Failed to submit feedback', true);
      }
    } catch (err) {
      console.error(err);
      toast('Network error. Please try again.', true);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit Feedback';
    }
  });
}

window.ensureAuthOrRedirect = ensureAuthOrRedirect;
window.loadStudentAnalytics = loadStudentAnalytics;
window.loadStudentProfile = loadStudentProfile;
window.loadComplaints = loadComplaints;
window.loadRecentComplaints = loadRecentComplaints;
window.loadFeedback = loadFeedback;

