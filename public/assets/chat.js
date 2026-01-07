// Minimal chat with button options only
const chatWindow = document.getElementById('chat-window');
const jobsDiv = document.getElementById('jobs');
const restartBtn = document.getElementById('restart-btn');

let pending = false; // prevent double submissions

function addMessage(text, who = 'bot') {
  const div = document.createElement('div');
  div.className = 'message ' + (who === 'user' ? 'user' : 'bot');
  div.textContent = text;
  chatWindow.appendChild(div);
  chatWindow.scrollTop = chatWindow.scrollHeight;
}

function clearOptions() {
  // remove any previous options groups (avoid stacking)
  [...chatWindow.querySelectorAll('.options-wrap')].forEach(el => el.remove());
}

function addOptions(options, multi = false) {
  clearOptions();
  const wrap = document.createElement('div');
  wrap.className = 'options-wrap';

  for (const opt of options) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-outline-primary me-2 mb-2';
    btn.textContent = opt.label ?? opt;

    btn.addEventListener('click', async () => {
      if (pending) return;
      pending = true;

      const value = opt.value ?? opt;
      addMessage(value, 'user');

      // disable all buttons in this options group to prevent double clicks
      [...wrap.querySelectorAll('button')].forEach(b => (b.disabled = true));

      await sendMessage(value);
      wrap.remove();
      pending = false;
    });

    wrap.appendChild(btn);
  }

  chatWindow.appendChild(wrap);
  chatWindow.scrollTop = chatWindow.scrollHeight;
}

async function sendMessage(msg) {
  try {
    const res = await fetch('api/chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: msg })
    });

    // Basic network error handling
    if (!res.ok) {
      addMessage('Oops, network error. Please try again.', 'bot');
      return;
    }

    const data = await res.json();

    if (data.reply) addMessage(data.reply, 'bot');
    if (Array.isArray(data.jobs)) renderJobs(data.jobs);
    if (Array.isArray(data.options)) addOptions(data.options, !!data.multi);
  } catch (e) {
    addMessage('Something went wrong. Please try again.', 'bot');
  }
}
function renderJobs(jobs) {
  jobsDiv.innerHTML = '';
  if (!jobs || jobs.length === 0) {
    jobsDiv.innerHTML = '<p class="jobs-empty">No matches yet. Try different answers.</p>';
    return;
  }

  for (const j of jobs) {
    const el = document.createElement('div');
    el.className = 'job';
    const jobId = j.id ?? j.job_id ?? ''; // tolerant if your column is named differently

    el.innerHTML = `
      <div class="job-head">
        <div class="title">${j.title} <span class="text-secondary">— ${j.company}</span></div>
        <button class="btn btn-primary apply-btn" data-job-id="${jobId}" data-title="${(j.title || '').replace(/"/g,'&quot;')}">Apply</button>
      </div>

      <div class="meta">Location: ${j.location} ${j.is_remote ? '(Remote)' : ''} • ${j.job_type || '-'} • Req. Exp: ${j.min_experience ?? 0}+ yrs</div>
      <div class="meta">Salary: ${j.salary_min ?? '-'} - ${j.salary_max ?? '-'} INR / month</div>

      <div class="skills">
        ${(j.skills || '')
          .split(',')
          .filter(Boolean)
          .map(s => `<span class="badge-skill">${s.trim()}</span>`)
          .join('')}
      </div>

      <p class="desc">${j.description || ''}</p>
    `;
    jobsDiv.appendChild(el);
  }
}

// (Event delegation) Placeholder Apply behavior — hook backend later
jobsDiv.addEventListener('click', (e) => {
  const btn = e.target.closest('.apply-btn');
  if (!btn) return;

  const title = btn.dataset.title || 'this job';
  // Frontend feedback (no backend yet)
  btn.disabled = true;
  btn.textContent = 'Applied';
  addMessage(`✔️ Application started for "${title}". (Backend pending)`, 'bot');

  // TODO: POST to /api/apply.php when backend is ready
  // fetch('api/apply.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ job_id: btn.dataset.jobId }) })
});


function restartFlow() {
  // clear UI and ask backend to restart (shows first options again)
  chatWindow.innerHTML = '';
  jobsDiv.innerHTML = '';
  clearOptions();
  sendMessage('restart');
}

if (restartBtn) {
  restartBtn.addEventListener('click', restartFlow);
}

const showAllBtn = document.getElementById('showall-btn');

async function showAllJobs() {
  const res = await fetch('api/chat.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ message: '__showall__' })
  });
  const data = await res.json();
  if (Array.isArray(data.jobs)) renderJobs(data.jobs);
  if (data.reply) addMessage(data.reply, 'bot');
}

// Apply button → call backend
jobsDiv.addEventListener('click', async (e) => {
  const btn = e.target.closest('.apply-btn');
  if (!btn) return;

  const jobId = btn.dataset.jobId;
  const title = btn.dataset.title || 'this job';

  btn.disabled = true;
  btn.textContent = 'Applying...';

  try {
    const res = await fetch('api/apply.php', {
      method: 'POST',
      headers: { 'Content-Type':'application/json' },
      body: JSON.stringify({ action: 'apply', job_id: jobId })
    });
    const data = await res.json();

    if (data.ok) {
      btn.classList.remove('btn-primary');
      btn.classList.add('btn-success');
      btn.textContent = 'Applied';
      // addMessage(`✔️ Application recorded for "${title}".`, 'bot');
    } else {
      btn.disabled = false;
      btn.textContent = 'Apply';
      addMessage('Could not apply: ' + (data.error || 'Unknown error'), 'bot');
    }
  } catch (err) {
    btn.disabled = false;
    btn.textContent = 'Apply';
    addMessage('Network error while applying. Try again.', 'bot');
  }
});


showAllBtn.addEventListener('click', showAllJobs);


// start the flow initially
sendMessage('__init__');
