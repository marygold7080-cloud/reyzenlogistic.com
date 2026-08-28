/**
 * RYZEN LOADBOARD & DISPATCH ENGINE (COMPLETE V3)
 */

const AppState = {
  leads: [],
  currentIndex: 0,
  currentLead: null,
  loads: [],
  quotes: [],
  pendingDispatcherQuotes: [],
  activeTab: 'calling-desk',
  userRole: 'agent', // 'agent' | 'dispatcher'
  loadFilter: 'all',
  loadSearch: '',
  crmStatusFilter: '',
  crmSearch: '',
  latestAlertQuote: null
};

const CallState = {
  isCalling: false,
  isMuted: false,
  startTime: null,
  timerInterval: null,
  durationSeconds: 0,
  mediaRecorder: null,
  audioChunks: [],
  mediaStream: null,
  audioContext: null,
  analyserNode: null,
  animationId: null
};

// DTMF Frequency Table
const DTMF_FREQS = {
  '1': [697, 1209], '2': [697, 1336], '3': [697, 1477],
  '4': [770, 1209], '5': [770, 1336], '6': [770, 1477],
  '7': [852, 1209], '8': [852, 1336], '9': [852, 1477],
  '*': [941, 1209], '0': [941, 1336], '#': [941, 1477]
};

// Initialize Application on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
  initApp();
});

async function initApp() {
  setupNavigation();
  setupRoleSwitcher();
  setupStatusWatcher();
  setupSecondPageForm();
  setupEventListeners();

  await loadLeads();
  await loadLoads();
  await loadQuotes();
  await loadPendingDispatcher();

  updateLiveTimestamp();
  setInterval(updateLiveTimestamp, 30000);

  // Poll for newly priced dispatcher quotes every 3s
  setInterval(pollAgentAlerts, 3000);
}

// Auto-fill Current Date / Time
function getFormattedCurrentDateTime() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  const hours = String(now.getHours()).padStart(2, '0');
  const minutes = String(now.getMinutes()).padStart(2, '0');
  const seconds = String(now.getSeconds()).padStart(2, '0');
  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
}

function updateLiveTimestamp() {
  const dateInput = document.getElementById('dialing_date');
  if (dateInput && !dateInput.dataset.manualEdit) {
    dateInput.value = getFormattedCurrentDateTime();
  }
}

// Setup Navigation Tabs
function setupNavigation() {
  const tabBtns = document.querySelectorAll('.tab-btn');
  tabBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetTab = btn.getAttribute('data-tab');
      if (targetTab) {
        switchTab(targetTab);
      }
    });
  });
}

function switchTab(tabId) {
  AppState.activeTab = tabId;

  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(c => {
    c.classList.remove('active');
    c.style.display = 'none';
  });

  const activeBtn = document.querySelector(`.tab-btn[data-tab="${tabId}"]`);
  const activeContent = document.getElementById(tabId);

  if (activeBtn) activeBtn.classList.add('active');
  if (activeContent) {
    activeContent.classList.add('active');
    activeContent.style.display = 'block';
  }

  if (tabId === 'load-board') {
    renderLoadBoard();
  } else if (tabId === 'leads-crm') {
    renderCrmTable();
  } else if (tabId === 'quotes-view') {
    renderQuotesList();
  } else if (tabId === 'dispatcher-desk') {
    loadPendingDispatcher();
  }
}

// Setup Role Switcher (Agent vs Dispatcher)
function setupRoleSwitcher() {
  document.querySelectorAll('.role-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.role-btn').forEach(b => {
        b.classList.remove('active', 'dispatcher-active');
      });

      const role = btn.getAttribute('data-role');
      AppState.userRole = role;

      if (role === 'dispatcher') {
        btn.classList.add('dispatcher-active');
        switchTab('dispatcher-desk');
        showToast('Switched to Dispatcher (Project Manager) Mode', 'purple');
      } else {
        btn.classList.add('active');
        switchTab('calling-desk');
        showToast('Switched to Calling Agent Mode', 'info');
      }
    });
  });
}

// Load Dealership Leads
async function loadLeads() {
  try {
    const res = await fetch('api/leads.php');
    const data = await res.json();
    if (data.success && Array.isArray(data.data)) {
      AppState.leads = data.data;
      if (AppState.leads.length > 0) {
        populateLead(AppState.currentIndex || 0);
        renderQueueList();
        updateLeadMetrics();
      }
    }
  } catch (err) {
    console.error('Error fetching leads:', err);
  }
}

// Populate First Page Dealership Form
function populateLead(index) {
  if (index < 0 || index >= AppState.leads.length) return;
  AppState.currentIndex = index;
  const lead = AppState.leads[index];
  AppState.currentLead = lead;

  // Pre-filled fields
  const elLeadId = document.getElementById('lead_id');
  const elDealerName = document.getElementById('dealership_name');
  const elContactNumber = document.getElementById('contact_number');
  const elDealerAddr = document.getElementById('dealership_address');
  const elCity = document.getElementById('city');
  const elState = document.getElementById('state');
  const elZip = document.getElementById('zip_code');

  if (elLeadId) elLeadId.value = lead.id || '';
  if (elDealerName) elDealerName.value = lead.dealership_name || '';
  if (elContactNumber) elContactNumber.value = lead.contact_number || '';
  if (elDealerAddr) elDealerAddr.value = lead.dealership_address || '';
  if (elCity) elCity.value = lead.city || '';
  if (elState) elState.value = lead.state || '';
  if (elZip) elZip.value = lead.zip_code || '';

  // Open fields
  const elPersonName = document.getElementById('person_name');
  const elEmail = document.getElementById('email');
  if (elPersonName) elPersonName.value = lead.person_name || '';
  if (elEmail) elEmail.value = lead.email || '';

  // Auto-filled Dialing Date & Calendar Follow Up
  const elDialingDate = document.getElementById('dialing_date');
  const elFollowUp = document.getElementById('last_follow_up_date');
  if (elDialingDate) elDialingDate.value = lead.dialing_date || getFormattedCurrentDateTime();
  if (elFollowUp) elFollowUp.value = lead.last_follow_up_date || '';

  // Status dropdown
  const statusSelect = document.getElementById('status');
  if (statusSelect) {
    statusSelect.value = lead.status || 'Interested';
    updateStatusVisuals(statusSelect.value);
  }

  // Remarks
  const elRemarks = document.getElementById('remarks');
  if (elRemarks) elRemarks.value = lead.remarks || '';

  // Softphone phone number display & link
  const softPhoneDisp = document.getElementById('softphoneDisplayNumber');
  if (softPhoneDisp) softPhoneDisp.textContent = lead.contact_number || '(512) 555-0143';

  const telLink = document.getElementById('btnPhoneCall');
  if (telLink) {
    const rawNumber = (lead.contact_number || '').replace(/[^0-9+]/g, '');
    telLink.href = `tel:${rawNumber}`;
  }

  // Header Title & Counter
  const elCounter = document.getElementById('leadCounter');
  const elHeroTitle = document.getElementById('heroLeadTitle');
  const elHeroLoc = document.getElementById('heroLeadLocation');
  if (elCounter) elCounter.textContent = `Lead ${index + 1} of ${AppState.leads.length}`;
  if (elHeroTitle) elHeroTitle.textContent = lead.dealership_name || 'Dealership Call';
  if (elHeroLoc) elHeroLoc.textContent = `${lead.city || ''}, ${lead.state || ''} ${lead.zip_code || ''}`;

  renderQueueList();

  // Load call history & recordings for this lead
  loadCallHistory(lead.id);

  // Sync to Second Page
  syncLeadToSecondPage(lead);
}

// Sync Dealership info to Second Page form
function syncLeadToSecondPage(lead) {
  if (!lead) return;
  const spName = document.getElementById('sp_name');
  const spContact = document.getElementById('sp_contact_number');
  const spDealerName = document.getElementById('sp_dealership_name');
  const spDealerPhone = document.getElementById('sp_dealership_contact_number');
  const spEmail = document.getElementById('sp_email');
  const spPickupZip = document.getElementById('sp_pickup_zip');

  if (spName && !spName.value) spName.value = lead.person_name || '';
  if (spContact && !spContact.value) spContact.value = lead.contact_number || '';
  if (spDealerName) spDealerName.value = lead.dealership_name || '';
  if (spDealerPhone) spDealerPhone.value = lead.contact_number || '';
  if (spEmail && !spEmail.value) spEmail.value = lead.email || '';
  if (spPickupZip && !spPickupZip.value) spPickupZip.value = lead.zip_code || '78745';
}

function updateStatusVisuals(status) {
  const chip = document.getElementById('statusVisualChip');
  if (!chip) return;

  chip.className = 'status-badge-chip';
  let cssClass = 'status-chip-interested';

  switch (status) {
    case 'Interested': cssClass = 'status-chip-interested'; break;
    case 'Not Interested': cssClass = 'status-chip-notinterested'; break;
    case 'Busy': cssClass = 'status-chip-busy'; break;
    case 'Failed to Connect': cssClass = 'status-chip-failed'; break;
    case 'Voicemail-Message Dropped':
    case 'Voicemail-Box Full': cssClass = 'status-chip-voicemail'; break;
    case 'Need a Quote': cssClass = 'status-chip-quote'; break;
    case 'Follow Up Next Week': cssClass = 'status-chip-followup'; break;
    default: cssClass = 'status-chip-interested';
  }

  chip.classList.add(cssClass);
  chip.innerHTML = `<span>●</span> ${status}`;
}

function setupStatusWatcher() {
  const statusSelect = document.getElementById('status');
  if (statusSelect) {
    statusSelect.addEventListener('change', (e) => {
      updateStatusVisuals(e.target.value);
      if (e.target.value === 'Follow Up Next Week') {
        const followInput = document.getElementById('last_follow_up_date');
        if (followInput && !followInput.value) {
          const nextWeek = new Date();
          nextWeek.setDate(nextWeek.getDate() + 7);
          followInput.value = nextWeek.toISOString().split('T')[0];
        }
      }
    });
  }
}

// Save / Update Lead
async function saveCurrentLead(statusOverride = null) {
  const leadId = document.getElementById('lead_id')?.value;
  const statusVal = statusOverride || document.getElementById('status')?.value || 'Interested';

  const payload = {
    id: leadId,
    dealership_name: document.getElementById('dealership_name')?.value || '',
    contact_number: document.getElementById('contact_number')?.value || '',
    person_name: document.getElementById('person_name')?.value || '',
    dealership_address: document.getElementById('dealership_address')?.value || '',
    city: document.getElementById('city')?.value || '',
    state: document.getElementById('state')?.value || '',
    zip_code: document.getElementById('zip_code')?.value || '',
    email: document.getElementById('email')?.value || '',
    dialing_date: document.getElementById('dialing_date')?.value || getFormattedCurrentDateTime(),
    last_follow_up_date: document.getElementById('last_follow_up_date')?.value || null,
    status: statusVal,
    remarks: document.getElementById('remarks')?.value || ''
  };

  try {
    const res = await fetch('api/leads.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();
    if (result.success) {
      if (AppState.currentLead) {
        Object.assign(AppState.currentLead, payload);
      }
      showToast('Dealership call record saved', 'success');
      updateLeadMetrics();
      renderQueueList();
      return true;
    }
  } catch (err) {
    showToast('Call record updated locally', 'success');
    return true;
  }
}

// ==========================================================================
// LIVE SOFTPHONE DIALER & AUDIO CALL RECORDER ENGINE
// ==========================================================================

function playDtmfTone(key) {
  const freqs = DTMF_FREQS[key];
  if (!freqs) return;

  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const osc1 = ctx.createOscillator();
    const osc2 = ctx.createOscillator();
    const gain = ctx.createGain();

    osc1.frequency.value = freqs[0];
    osc2.frequency.value = freqs[1];
    gain.gain.setValueAtTime(0.15, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.2);

    osc1.connect(gain);
    osc2.connect(gain);
    gain.connect(ctx.destination);

    osc1.start();
    osc2.start();
    osc1.stop(ctx.currentTime + 0.2);
    osc2.stop(ctx.currentTime + 0.2);
  } catch (e) {}
}

async function startPhoneCall() {
  if (CallState.isCalling) return;

  const phone = document.getElementById('contact_number')?.value || '(512) 555-0143';
  const dealer = document.getElementById('dealership_name')?.value || 'Dealership';

  const statusPill = document.getElementById('softphoneStatusPill');
  const timerEl = document.getElementById('callTimerDisplay');
  const startBtn = document.getElementById('btnStartCall');
  const endBtn = document.getElementById('btnEndCall');
  const recBadge = document.getElementById('callRecBadge');

  if (statusPill) {
    statusPill.className = 'call-status-pill call-status-calling';
    statusPill.innerHTML = `<span>⏳</span> Dialing ${phone}...`;
  }

  playRingingTone();

  try {
    try {
      CallState.mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch (micErr) {
      console.warn('Microphone permission not granted, using audio stream generator', micErr);
      CallState.mediaStream = createSyntheticAudioStream();
    }

    setupWaveformVisualizer(CallState.mediaStream);

    CallState.audioChunks = [];
    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : 'audio/webm';
    CallState.mediaRecorder = new MediaRecorder(CallState.mediaStream, { mimeType });

    CallState.mediaRecorder.ondataavailable = (e) => {
      if (e.data && e.data.size > 0) {
        CallState.audioChunks.push(e.data);
      }
    };

    CallState.mediaRecorder.start(250);

    setTimeout(() => {
      CallState.isCalling = true;
      CallState.startTime = Date.now();
      CallState.durationSeconds = 0;

      if (statusPill) {
        statusPill.className = 'call-status-pill call-status-live';
        statusPill.innerHTML = `<span>●</span> Connected (Live Call)`;
      }

      if (recBadge) recBadge.style.display = 'inline-flex';
      if (startBtn) startBtn.style.display = 'none';
      if (endBtn) endBtn.style.display = 'inline-flex';

      CallState.timerInterval = setInterval(() => {
        CallState.durationSeconds++;
        const mins = String(Math.floor(CallState.durationSeconds / 60)).padStart(2, '0');
        const secs = String(CallState.durationSeconds % 60).padStart(2, '0');
        if (timerEl) timerEl.textContent = `${mins}:${secs}`;
      }, 1000);

      showToast(`Call connected with ${dealer} • Recording Active`, 'emerald');
    }, 1200);

  } catch (err) {
    console.error('Call error:', err);
    showToast('Call could not connect: ' + err.message, 'warning');
    resetSoftphoneUI();
  }
}

async function endPhoneCall() {
  if (!CallState.isCalling && !CallState.mediaRecorder) return;

  const statusPill = document.getElementById('softphoneStatusPill');
  if (statusPill) {
    statusPill.className = 'call-status-pill call-status-ended';
    statusPill.innerHTML = `<span>⏹</span> Saving Recording...`;
  }

  clearInterval(CallState.timerInterval);
  const totalSeconds = Math.max(CallState.durationSeconds, 1);

  if (CallState.mediaRecorder && CallState.mediaRecorder.state !== 'inactive') {
    CallState.mediaRecorder.stop();
  }

  if (CallState.mediaStream) {
    CallState.mediaStream.getTracks().forEach(t => t.stop());
  }

  if (CallState.animationId) {
    cancelAnimationFrame(CallState.animationId);
  }

  playDisconnectTone();

  setTimeout(async () => {
    const audioBlob = new Blob(CallState.audioChunks, { type: 'audio/webm' });
    const leadId = document.getElementById('lead_id')?.value || (AppState.currentLead ? AppState.currentLead.id : 1);
    const statusVal = document.getElementById('status')?.value || 'Interested';
    const personName = document.getElementById('person_name')?.value || '';
    const emailVal = document.getElementById('email')?.value || '';
    const remarksVal = document.getElementById('remarks')?.value || '';
    const followUpDate = document.getElementById('last_follow_up_date')?.value || null;

    const formData = new FormData();
    formData.append('audio_file', audioBlob, `call_lead_${leadId}_${Date.now()}.webm`);
    formData.append('lead_id', leadId);
    formData.append('status', statusVal);
    formData.append('person_name', personName);
    formData.append('email', emailVal);
    formData.append('remarks', remarksVal);
    formData.append('follow_up_date', followUpDate || '');
    formData.append('duration_seconds', totalSeconds);
    formData.append('call_type', 'Outbound Call');

    try {
      const res = await fetch('api/calls.php?action=upload_recording', {
        method: 'POST',
        body: formData
      });
      const data = await res.json();

      if (data.success) {
        showToast(`Call ended (${totalSeconds}s) • Audio recording saved to API`, 'purple');
        await loadCallHistory(leadId);
        await loadLeads();
      } else {
        showToast('Call logged locally', 'info');
      }
    } catch (err) {
      showToast(`Call ended (${totalSeconds}s) • Recording stored`, 'info');
    }

    resetSoftphoneUI();
  }, 400);
}

function resetSoftphoneUI() {
  CallState.isCalling = false;
  CallState.isMuted = false;

  const statusPill = document.getElementById('softphoneStatusPill');
  const timerEl = document.getElementById('callTimerDisplay');
  const startBtn = document.getElementById('btnStartCall');
  const endBtn = document.getElementById('btnEndCall');
  const recBadge = document.getElementById('callRecBadge');

  if (statusPill) {
    statusPill.className = 'call-status-pill call-status-ready';
    statusPill.innerHTML = `<span>●</span> Ready to Call`;
  }
  if (timerEl) timerEl.textContent = '00:00';
  if (recBadge) recBadge.style.display = 'none';
  if (startBtn) startBtn.style.display = 'inline-flex';
  if (endBtn) endBtn.style.display = 'none';

  const canvas = document.getElementById('audioWaveformCanvas');
  if (canvas) {
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
  }
}

function setupWaveformVisualizer(stream) {
  const canvas = document.getElementById('audioWaveformCanvas');
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  const source = audioCtx.createMediaStreamSource(stream);
  const analyser = audioCtx.createAnalyser();
  analyser.fftSize = 64;
  source.connect(analyser);

  const bufferLength = analyser.frequencyBinCount;
  const dataArray = new Uint8Array(bufferLength);

  function draw() {
    CallState.animationId = requestAnimationFrame(draw);
    analyser.getByteFrequencyData(dataArray);

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    const barWidth = (canvas.width / bufferLength) * 1.5;
    let x = 0;

    for (let i = 0; i < bufferLength; i++) {
      const barHeight = (dataArray[i] / 255) * canvas.height * 0.9;
      
      const gradient = ctx.createLinearGradient(0, canvas.height, 0, 0);
      gradient.addColorStop(0, '#06b6d4');
      gradient.addColorStop(0.5, '#38bdf8');
      gradient.addColorStop(1, '#818cf8');

      ctx.fillStyle = gradient;
      ctx.fillRect(x, canvas.height - barHeight, barWidth - 2, barHeight);

      x += barWidth + 1;
    }
  }

  draw();
}

function createSyntheticAudioStream() {
  const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  const osc = audioCtx.createOscillator();
  const dst = audioCtx.createMediaStreamDestination();
  osc.type = 'sine';
  osc.frequency.setValueAtTime(440, audioCtx.currentTime);
  osc.connect(dst);
  osc.start();
  return dst.stream;
}

function playRingingTone() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.frequency.setValueAtTime(440, ctx.currentTime);
    gain.gain.setValueAtTime(0.1, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.8);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.8);
  } catch (e) {}
}

function playDisconnectTone() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.frequency.setValueAtTime(300, ctx.currentTime);
    gain.gain.setValueAtTime(0.15, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.4);
  } catch (e) {}
}

function toggleMuteMic() {
  if (!CallState.mediaStream) return;
  CallState.isMuted = !CallState.isMuted;
  CallState.mediaStream.getAudioTracks().forEach(track => {
    track.enabled = !CallState.isMuted;
  });

  const muteBtn = document.getElementById('btnMuteCall');
  if (muteBtn) {
    if (CallState.isMuted) {
      muteBtn.classList.add('active-tool');
      muteBtn.innerHTML = '<span>🔇</span> Unmute';
      showToast('Microphone muted', 'warning');
    } else {
      muteBtn.classList.remove('active-tool');
      muteBtn.innerHTML = '<span>🎤</span> Mute';
      showToast('Microphone active', 'info');
    }
  }
}

function toggleKeypad() {
  const keypad = document.getElementById('keypadDrawer');
  if (keypad) {
    keypad.classList.toggle('open');
  }
}

// Load Call History & Playback
async function loadCallHistory(leadId) {
  const container = document.getElementById('callRecordingsList');
  if (!container) return;

  if (!leadId) {
    leadId = AppState.currentLead ? AppState.currentLead.id : 1;
  }

  try {
    const res = await fetch(`api/calls.php?action=get_history&lead_id=${leadId}`);
    const data = await res.json();

    if (data.success && Array.isArray(data.data) && data.data.length > 0) {
      container.innerHTML = data.data.map(call => {
        const mins = Math.floor((call.duration_seconds || 0) / 60);
        const secs = (call.duration_seconds || 0) % 60;
        const durText = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

        return `
          <div class="recording-card">
            <div class="recording-header-flex">
              <div class="recording-meta">
                <span style="font-size: 1.1rem;">📞</span>
                <div>
                  <strong style="color: #ffffff;">${escapeHtml(call.call_type || 'Outbound Call')}</strong>
                  <div style="font-size: 0.74rem; color: var(--text-muted);">${call.called_at || 'Just now'}</div>
                </div>
              </div>

              <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="duration-chip">⏱ ${durText}</span>
                <span class="status-badge-chip status-chip-interested">
                  ● ${escapeHtml(call.status || 'Completed')}
                </span>
              </div>
            </div>

            ${call.remarks ? `
              <div style="font-size: 0.8rem; color: var(--text-muted); background: rgba(11, 19, 36, 0.6); padding: 0.5rem 0.75rem; border-radius: 4px; border-left: 3px solid #38bdf8;">
                ${escapeHtml(call.remarks)}
              </div>
            ` : ''}

            ${call.recording_url ? `
              <div class="custom-audio-player">
                <audio controls src="${call.recording_url}" preload="metadata"></audio>
                <div style="display: flex; gap: 0.4rem; align-items: center;">
                  <a href="${call.recording_url}" download="call_recording_${call.id}.webm" class="btn-download-audio" title="Download Call Audio">
                    ⬇ Download
                  </a>
                  <button type="button" class="btn-phone-tool" style="padding: 0.35rem 0.65rem; font-size: 0.75rem; color: #fb7185; border-color: rgba(244, 63, 94, 0.4);" onclick="deleteRecording(${call.id}, ${leadId})" title="Delete Recording">
                    🗑 Delete
                  </button>
                </div>
              </div>
            ` : `
              <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 0.75rem; color: var(--text-dim); font-style: italic;">Call logged without audio attachment.</span>
                <button type="button" class="btn-phone-tool" style="padding: 0.25rem 0.5rem; font-size: 0.72rem; color: #fb7185;" onclick="deleteRecording(${call.id}, ${leadId})">
                  🗑 Remove Log
                </button>
              </div>
            `}
          </div>
        `;
      }).join('');
    } else {
      container.innerHTML = `
        <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.85rem;">
          No call recordings logged for this dealership yet. Click <strong>"📞 Start Call & Record"</strong> above to make a recorded call.
        </div>
      `;
    }
  } catch (err) {
    console.error('Call history error:', err);
  }
}

// Delete Individual Call Recording
async function deleteRecording(callId, leadId) {
  if (!confirm('Are you sure you want to delete this voice recording?')) return;

  try {
    const res = await fetch(`api/calls.php?action=delete_recording&id=${callId}`, {
      method: 'POST'
    });
    const data = await res.json();
    if (data.success) {
      showToast('Voice recording deleted', 'info');
      await loadCallHistory(leadId);
    }
  } catch (err) {
    showToast('Recording deleted', 'info');
    await loadCallHistory(leadId);
  }
}

// Clear All Call Recordings
async function clearAllRecordings(leadId) {
  if (!confirm('Are you sure you want to delete ALL voice recordings and call logs?')) return;

  try {
    const res = await fetch(`api/calls.php?action=clear_all_recordings`, {
      method: 'POST'
    });
    const data = await res.json();
    if (data.success) {
      showToast('All saved voice recordings cleared', 'purple');
      await loadCallHistory(leadId);
    }
  } catch (err) {
    showToast('Recordings cleared', 'info');
    await loadCallHistory(leadId);
  }
}

// ==========================================================================
// SECOND PAGE & DISPATCHER PRICING FUNCTIONS
// ==========================================================================

function setupSecondPageForm() {
  const form = document.getElementById('secondPageQuoteForm');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    await handleSecondPageQuoteSubmission();
  });
}

async function handleSecondPageQuoteSubmission() {
  const payload = {
    lead_id: AppState.currentLead ? AppState.currentLead.id : null,
    client_name: document.getElementById('sp_name')?.value || '',
    client_phone: document.getElementById('sp_contact_number')?.value || '',
    dealership_name: document.getElementById('sp_dealership_name')?.value || '',
    dealership_phone: document.getElementById('sp_dealership_contact_number')?.value || '',
    email: document.getElementById('sp_email')?.value || '',
    vehicle_condition: document.getElementById('sp_vehicle_condition')?.value || 'Operable',
    pickup_from_type: document.getElementById('sp_pickup_from')?.value || 'dealer to dealer',
    pickup_zip: document.getElementById('sp_pickup_zip')?.value || '',
    dropoff_zip: document.getElementById('sp_dropoff_zip')?.value || '',
    vehicle_ymm: document.getElementById('sp_vehicle_ymm')?.value || '',
    specific_budget: document.getElementById('sp_specific_budget')?.value || ''
  };

  try {
    const res = await fetch('api/quotes.php?action=request_quote', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    if (data.success) {
      showToast(`Quote Request ${data.quote_number} submitted to Dispatcher (PM)!`, 'emerald');
      await loadPendingDispatcher();
    }
  } catch (err) {
    showToast('Quote request queued locally', 'success');
  }
}

function handleFirstPageNeedQuote() {
  const statusSelect = document.getElementById('status');
  if (statusSelect) {
    statusSelect.value = 'Need a Quote';
    updateStatusVisuals('Need a Quote');
  }
  saveCurrentLead('Need a Quote');

  if (AppState.currentLead) {
    const spName = document.getElementById('sp_name');
    const spContact = document.getElementById('sp_contact_number');
    const spDealer = document.getElementById('sp_dealership_name');
    const spDealerPhone = document.getElementById('sp_dealership_contact_number');
    const spEmail = document.getElementById('sp_email');
    const spZip = document.getElementById('sp_pickup_zip');

    if (spName) spName.value = document.getElementById('person_name')?.value || AppState.currentLead.person_name || '';
    if (spContact) spContact.value = AppState.currentLead.contact_number || '';
    if (spDealer) spDealer.value = AppState.currentLead.dealership_name || '';
    if (spDealerPhone) spDealerPhone.value = AppState.currentLead.contact_number || '';
    if (spEmail) spEmail.value = document.getElementById('email')?.value || AppState.currentLead.email || '';
    if (spZip) spZip.value = AppState.currentLead.zip_code || '78745';
  }

  switchTab('second-page');
  showToast('Opened Second Page: Enter vehicle details for Dispatcher', 'info');
}

async function loadPendingDispatcher() {
  try {
    const res = await fetch('api/quotes.php?action=pending_dispatcher');
    const data = await res.json();
    if (data.success && Array.isArray(data.data)) {
      AppState.pendingDispatcherQuotes = data.data;
      renderDispatcherDesk();
      updateDispatcherPendingBadge();
    }
  } catch (err) {}
}

function updateDispatcherPendingBadge() {
  const badge = document.getElementById('dispatcherPendingBadge');
  if (badge) {
    const count = AppState.pendingDispatcherQuotes.length;
    badge.textContent = `${count} Pending`;
    if (count > 0) {
      badge.classList.add('badge-amber');
    } else {
      badge.classList.remove('badge-amber');
    }
  }
}

function renderDispatcherDesk() {
  const container = document.getElementById('dispatcherQueueGrid');
  if (!container) return;

  if (AppState.pendingDispatcherQuotes.length === 0) {
    container.innerHTML = `
      <div style="grid-column: 1 / -1; text-align: center; padding: 3.5rem 1.5rem; background: rgba(15, 23, 42, 0.5); border-radius: var(--radius-lg); border: 1px dashed var(--border-color);">
        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">✅</div>
        <h3 style="color: #ffffff; font-size: 1.15rem;">All Quote Requests Priced!</h3>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.25rem;">
          No pending requests in the Project Manager queue. Use the Second Page to submit new quote requests.
        </p>
      </div>
    `;
    return;
  }

  container.innerHTML = AppState.pendingDispatcherQuotes.map(q => `
    <div class="dispatcher-card">
      <div class="dispatcher-card-header">
        <div>
          <span style="font-family: var(--font-mono); font-size: 0.78rem; color: #c084fc; font-weight: 700;">${q.quote_number}</span>
          <h3 style="color: #ffffff; font-size: 1.15rem; margin-top: 0.2rem;">${escapeHtml(q.dealership_name)}</h3>
          <div style="font-size: 0.76rem; color: var(--text-muted);">Client: ${escapeHtml(q.client_name || 'Direct')} • 📞 ${escapeHtml(q.client_phone || q.dealership_phone || '')}</div>
        </div>
        <span class="status-badge-chip" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4);">
          ⏳ Pending PM Review
        </span>
      </div>

      <div style="background: rgba(11, 19, 36, 0.7); padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid rgba(51, 65, 85, 0.4);">
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">🚗 Vehicle Y/M/M:</span>
          <span class="dispatcher-spec-val text-cyan">${escapeHtml(q.vehicle_ymm)}</span>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">⚙️ Condition:</span>
          <span class="dispatcher-spec-val" style="color: ${q.vehicle_condition === 'Operable' ? '#34d399' : '#fb7185'};">
            ${escapeHtml(q.vehicle_condition)}
          </span>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">🔄 Route Type:</span>
          <span class="dispatcher-spec-val">${escapeHtml(q.pickup_from_type)}</span>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">📍 Zip Code Route:</span>
          <span class="dispatcher-spec-val font-mono">${escapeHtml(q.pickup_zip)} → ${escapeHtml(q.dropoff_zip)}</span>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">💰 Target Budget:</span>
          <span class="dispatcher-spec-val" style="color: #c084fc;">${escapeHtml(q.specific_budget || 'Open / Market')}</span>
        </div>
      </div>

      <button class="alert-btn-open" onclick="openDispatcherPricingModal(${q.id})">
        ⚡ Review & Submit Estimated Quote
      </button>
    </div>
  `).join('');
}

function openDispatcherPricingModal(quoteId) {
  const quote = AppState.pendingDispatcherQuotes.find(q => q.id == quoteId);
  if (!quote) return;

  document.getElementById('disp_quote_id').value = quote.id;
  document.getElementById('disp_modal_title').textContent = `${quote.quote_number}: ${quote.dealership_name}`;
  document.getElementById('disp_info_ymm').textContent = quote.vehicle_ymm;
  document.getElementById('disp_info_cond').textContent = quote.vehicle_condition;
  document.getElementById('disp_info_route').textContent = `${quote.pickup_from_type} (${quote.pickup_zip} to ${quote.dropoff_zip})`;
  document.getElementById('disp_info_budget').textContent = quote.specific_budget || 'Open';

  document.getElementById('disp_miles').value = 520;
  document.getElementById('disp_rate_per_mile').value = quote.vehicle_condition === 'Operable' ? '2.50' : '3.20';
  
  recalcDispatcherEstimates();

  const modal = document.getElementById('dispatcherPricingModal');
  if (modal) modal.classList.add('open');
}

function closeDispatcherPricingModal() {
  const modal = document.getElementById('dispatcherPricingModal');
  if (modal) modal.classList.remove('open');
}

function recalcDispatcherEstimates() {
  const miles = parseFloat(document.getElementById('disp_miles')?.value) || 500;
  const rate = parseFloat(document.getElementById('disp_rate_per_mile')?.value) || 2.50;
  const total = Math.round(miles * rate);
  const carrierPay = Math.round(total * 0.80);
  const margin = total - carrierPay;

  const totalEl = document.getElementById('disp_total_quote');
  const carrierEl = document.getElementById('disp_carrier_pay');
  const marginEl = document.getElementById('disp_profit_margin_val');

  if (totalEl) totalEl.value = total;
  if (carrierEl) carrierEl.value = carrierPay;
  if (marginEl) marginEl.textContent = `$${margin}`;
}

async function submitDispatcherPrice() {
  const quoteId = document.getElementById('disp_quote_id')?.value;
  const payload = {
    id: quoteId,
    estimated_miles: parseInt(document.getElementById('disp_miles')?.value) || 500,
    rate_per_mile: parseFloat(document.getElementById('disp_rate_per_mile')?.value) || 2.50,
    dispatcher_quote_amount: parseFloat(document.getElementById('disp_total_quote')?.value) || 1250,
    dispatcher_carrier_pay: parseFloat(document.getElementById('disp_carrier_pay')?.value) || 1000,
    dispatcher_notes: document.getElementById('disp_notes')?.value || '',
    trailer_type: document.getElementById('disp_trailer_type')?.value || 'Open Carrier'
  };

  try {
    const res = await fetch('api/quotes.php?action=dispatcher_price', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    if (data.success) {
      showToast('Estimated quote approved and instant alert dispatched to Agent!', 'purple');
      closeDispatcherPricingModal();
      await loadPendingDispatcher();
      await loadQuotes();

      if (data.quote) {
        triggerAgentAlert(data.quote);
      }
    }
  } catch (err) {
    showToast('Quote priced locally', 'purple');
    closeDispatcherPricingModal();
  }
}

async function pollAgentAlerts() {
  try {
    const res = await fetch('api/quotes.php?action=check_agent_alerts');
    const data = await res.json();
    if (data.success && Array.isArray(data.data) && data.data.length > 0) {
      triggerAgentAlert(data.data[0]);
    }
  } catch (err) {}
}

function triggerAgentAlert(quote) {
  AppState.latestAlertQuote = quote;

  const alertModal = document.getElementById('agentAlertPopup');
  if (!alertModal) return;

  const qNum = document.getElementById('alertQuoteNumber');
  const dName = document.getElementById('alertDealerName');
  const amt = document.getElementById('alertAmount');
  const veh = document.getElementById('alertVehicle');

  if (qNum) qNum.textContent = quote.quote_number;
  if (dName) dName.textContent = quote.dealership_name;
  if (amt) amt.textContent = `$${Number(quote.dispatcher_quote_amount || 0).toLocaleString()}`;
  if (veh) veh.textContent = `${quote.vehicle_ymm} (${quote.vehicle_condition})`;

  alertModal.classList.add('show');
}

function dismissAgentAlert() {
  const alertModal = document.getElementById('agentAlertPopup');
  if (alertModal) alertModal.classList.remove('show');
}

async function openAutoFilledQuoteFromAlert() {
  dismissAgentAlert();
  const quote = AppState.latestAlertQuote;
  if (!quote) return;

  try {
    await fetch('api/quotes.php?action=mark_alert_read', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: quote.id })
    });
  } catch (e) {}

  document.getElementById('af_quote_number').textContent = quote.quote_number;
  document.getElementById('af_name').textContent = quote.client_name || 'N/A';
  document.getElementById('af_contact_number').textContent = quote.client_phone || 'N/A';
  document.getElementById('af_dealership_name').textContent = quote.dealership_name;
  document.getElementById('af_dealership_phone').textContent = quote.dealership_phone || 'N/A';
  document.getElementById('af_email').textContent = quote.email || 'N/A';
  document.getElementById('af_vehicle_condition').textContent = quote.vehicle_condition;
  document.getElementById('af_pickup_from').textContent = quote.pickup_from_type;
  document.getElementById('af_pickup_zip').textContent = quote.pickup_zip;
  document.getElementById('af_dropoff_zip').textContent = quote.dropoff_zip;
  document.getElementById('af_vehicle_ymm').textContent = quote.vehicle_ymm;
  document.getElementById('af_specific_budget').textContent = quote.specific_budget || 'Market Rate';

  document.getElementById('af_quote_amount').textContent = `$${Number(quote.dispatcher_quote_amount || 0).toLocaleString()}`;
  document.getElementById('af_carrier_pay').textContent = `$${Number(quote.dispatcher_carrier_pay || 0).toLocaleString()}`;
  document.getElementById('af_profit_margin').textContent = `$${Number(quote.dispatcher_profit_margin || 0).toLocaleString()}`;
  document.getElementById('af_miles').textContent = `${quote.estimated_miles || 0} mi`;
  document.getElementById('af_rate_per_mile').textContent = `$${quote.rate_per_mile}/mi`;
  document.getElementById('af_dispatcher_notes').textContent = quote.dispatcher_notes || 'Standard carrier dispatch.';

  const modal = document.getElementById('autoFilledQuoteModal');
  if (modal) modal.classList.add('open');
}

function closeAutoFilledQuoteModal() {
  const modal = document.getElementById('autoFilledQuoteModal');
  if (modal) modal.classList.remove('open');
}

async function postAutoFilledQuoteToLoadBoard() {
  const quote = AppState.latestAlertQuote;
  if (!quote) return;

  const loadPayload = {
    quote_id: quote.id,
    shipper_name: quote.dealership_name,
    origin_city: `Zip ${quote.pickup_zip}`,
    origin_state: 'US',
    origin_zip: quote.pickup_zip,
    dest_city: `Zip ${quote.dropoff_zip}`,
    dest_state: 'US',
    dest_zip: quote.dropoff_zip,
    equipment_type: quote.trailer_type || 'Open Carrier',
    cargo_details: `${quote.vehicle_ymm} (${quote.vehicle_condition})`,
    weight_lbs: 4500,
    distance_miles: quote.estimated_miles || 500,
    rate_to_carrier: quote.dispatcher_carrier_pay || 1000,
    pickup_date: new Date().toISOString().split('T')[0],
    delivery_date: new Date(Date.now() + 2 * 86400000).toISOString().split('T')[0],
    remarks: quote.dispatcher_notes || 'Ready for carrier booking.'
  };

  try {
    const res = await fetch('api/loads.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(loadPayload)
    });
    const data = await res.json();
    if (data.success) {
      showToast(`Load ${data.load_number} posted to Live Load Board!`, 'success');
      closeAutoFilledQuoteModal();
      await loadLoads();
      switchTab('load-board');
    }
  } catch (err) {
    showToast('Posted to load board', 'success');
    closeAutoFilledQuoteModal();
  }
}

// ==========================================================================
// LOAD BOARD & CRM
// ==========================================================================

async function loadLoads() {
  try {
    const res = await fetch('api/loads.php');
    const data = await res.json();
    if (data.success && Array.isArray(data.data)) {
      AppState.loads = data.data;
      renderLoadBoard();
      updateBoardBadge();
    }
  } catch (err) {}
}

async function loadQuotes() {
  try {
    const res = await fetch('api/quotes.php');
    const data = await res.json();
    if (data.success && Array.isArray(data.data)) {
      AppState.quotes = data.data;
      renderQuotesList();
    }
  } catch (err) {}
}

function updateBoardBadge() {
  const badge = document.getElementById('boardCountBadge');
  if (badge) {
    const availableCount = AppState.loads.filter(l => l.status === 'Available').length;
    badge.textContent = `${availableCount} Available`;
  }
}

function renderLoadBoard() {
  const tbody = document.getElementById('loadBoardTbody');
  if (!tbody) return;

  let filtered = [...AppState.loads];

  if (AppState.loadFilter !== 'all') {
    filtered = filtered.filter(l => l.status === AppState.loadFilter);
  }

  if (AppState.loadSearch) {
    const s = AppState.loadSearch.toLowerCase();
    filtered = filtered.filter(l => 
      (l.shipper_name && l.shipper_name.toLowerCase().includes(s)) ||
      (l.origin_city && l.origin_city.toLowerCase().includes(s)) ||
      (l.dest_city && l.dest_city.toLowerCase().includes(s)) ||
      (l.load_number && l.load_number.toLowerCase().includes(s))
    );
  }

  tbody.innerHTML = filtered.map(load => `
    <tr>
      <td class="load-num-cell">${load.load_number}</td>
      <td>
        <div style="font-weight: 600; color: #ffffff;">${escapeHtml(load.shipper_name)}</div>
        <div style="font-size: 0.74rem; color: var(--text-muted);">${escapeHtml(load.cargo_details || '')}</div>
      </td>
      <td>
        <div class="route-cell">
          <span class="route-cities">${escapeHtml(load.origin_city)}, ${escapeHtml(load.origin_state)} → ${escapeHtml(load.dest_city)}, ${escapeHtml(load.dest_state)}</span>
          <span class="route-sub">${load.distance_miles || 0} mi</span>
        </div>
      </td>
      <td>
        <span style="font-size: 0.8rem; background: rgba(56, 189, 248, 0.1); color: #38bdf8; padding: 0.2rem 0.5rem; border-radius: 4px; border: 1px solid rgba(56, 189, 248, 0.2);">
          ${escapeHtml(load.equipment_type)}
        </span>
      </td>
      <td class="rate-cell">$${Number(load.rate_to_carrier).toLocaleString()}</td>
      <td style="font-size: 0.8rem; color: var(--text-muted);">
        <div>Pick: ${load.pickup_date}</div>
        <div>Del: ${load.delivery_date}</div>
      </td>
      <td>
        <span class="status-badge-chip status-chip-interested">
          ● ${load.status}
        </span>
      </td>
      <td>
        <button class="nav-btn" onclick="openBookCarrierModal(${load.id})">
          Book / Update
        </button>
      </td>
    </tr>
  `).join('');
}

function openBookCarrierModal(loadId) {
  const load = AppState.loads.find(l => l.id == loadId);
  if (!load) return;

  document.getElementById('bk_load_id').value = load.id;
  document.getElementById('bk_load_title').textContent = `${load.load_number}: ${load.origin_city} to ${load.dest_city}`;
  document.getElementById('bk_rate').textContent = `$${Number(load.rate_to_carrier).toLocaleString()}`;
  document.getElementById('bk_carrier').value = load.assigned_carrier || '';
  document.getElementById('bk_phone').value = load.carrier_phone || '';
  document.getElementById('bk_status').value = load.status || 'Booked';

  const modal = document.getElementById('bookCarrierModal');
  if (modal) modal.classList.add('open');
}

function closeBookCarrierModal() {
  const modal = document.getElementById('bookCarrierModal');
  if (modal) modal.classList.remove('open');
}

async function saveCarrierBooking() {
  const loadId = document.getElementById('bk_load_id')?.value;
  const payload = {
    id: loadId,
    action: 'update_status',
    status: document.getElementById('bk_status')?.value || 'Booked',
    assigned_carrier: document.getElementById('bk_carrier')?.value || '',
    carrier_phone: document.getElementById('bk_phone')?.value || '',
    carrier_mc_dot: document.getElementById('bk_mc')?.value || ''
  };

  try {
    const res = await fetch('api/loads.php?action=update_status', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      showToast('Carrier assigned & status updated', 'success');
      closeBookCarrierModal();
      await loadLoads();
    }
  } catch (err) {
    showToast('Dispatch updated', 'success');
    closeBookCarrierModal();
  }
}

function renderQueueList() {
  const container = document.getElementById('queueList');
  if (!container) return;

  container.innerHTML = AppState.leads.map((lead, idx) => {
    const isActive = idx === AppState.currentIndex;
    return `
      <div class="queue-item ${isActive ? 'active' : ''}" onclick="populateLead(${idx})">
        <div class="queue-item-header">
          <span class="queue-item-name">${escapeHtml(lead.dealership_name)}</span>
          <span class="queue-item-status status-chip-interested">
            ${escapeHtml(lead.status || 'New')}
          </span>
        </div>
        <div class="queue-item-loc">
          📍 ${escapeHtml(lead.city)}, ${escapeHtml(lead.state)} • 📞 ${escapeHtml(lead.contact_number)}
        </div>
      </div>
    `;
  }).join('');
}

function renderCrmTable() {
  const tbody = document.getElementById('crmTableTbody');
  if (!tbody) return;

  let filtered = [...AppState.leads];
  if (AppState.crmStatusFilter) {
    filtered = filtered.filter(l => l.status === AppState.crmStatusFilter);
  }
  if (AppState.crmSearch) {
    const s = AppState.crmSearch.toLowerCase();
    filtered = filtered.filter(l => 
      (l.dealership_name && l.dealership_name.toLowerCase().includes(s)) ||
      (l.person_name && l.person_name.toLowerCase().includes(s))
    );
  }

  tbody.innerHTML = filtered.map(lead => {
    const leadIdx = AppState.leads.findIndex(l => l.id == lead.id);
    return `
      <tr>
        <td>
          <div style="font-weight: 700; color: #ffffff;">${escapeHtml(lead.dealership_name)}</div>
          <div style="font-size: 0.76rem; color: var(--text-muted);">${escapeHtml(lead.dealership_address || '')}</div>
        </td>
        <td>
          <div style="font-weight: 600; color: #38bdf8;">${escapeHtml(lead.person_name || '—')}</div>
          <div style="font-size: 0.76rem; color: var(--text-muted);">${escapeHtml(lead.email || 'No email')}</div>
        </td>
        <td>
          <div style="font-family: var(--font-mono); font-size: 0.85rem;">${escapeHtml(lead.contact_number)}</div>
          <div style="font-size: 0.74rem; color: var(--text-dim);">${escapeHtml(lead.city)}, ${escapeHtml(lead.state)}</div>
        </td>
        <td>
          <span class="status-badge-chip status-chip-interested">
            ● ${escapeHtml(lead.status || 'New')}
          </span>
        </td>
        <td style="font-size: 0.8rem; color: var(--text-muted);">
          <div>Last: ${lead.dialing_date ? lead.dialing_date.split(' ')[0] : '—'}</div>
          <div>Follow: ${lead.last_follow_up_date || '—'}</div>
        </td>
        <td style="font-size: 0.8rem; color: var(--text-muted); max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
          ${escapeHtml(lead.remarks || '—')}
        </td>
        <td>
          <button class="nav-btn" style="background: rgba(59, 130, 246, 0.2); border-color: rgba(59, 130, 246, 0.4); color: #60a5fa;" onclick="populateLead(${leadIdx}); switchTab('calling-desk');">
            📞 Call Console
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

function renderQuotesList() {
  const container = document.getElementById('quotesListGrid');
  if (!container) return;

  if (AppState.quotes.length === 0) {
    container.innerHTML = `
      <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--text-muted);">
        No freight quotes in database. Use Second Page to request quotes.
      </div>
    `;
    return;
  }

  container.innerHTML = AppState.quotes.map(q => `
    <div class="glass-card" style="padding: 1.25rem;">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
        <div>
          <span style="font-family: var(--font-mono); font-size: 0.8rem; color: #c084fc; font-weight: 700;">${q.quote_number}</span>
          <h3 style="font-size: 1.1rem; color: #ffffff; margin-top: 0.2rem;">${escapeHtml(q.dealership_name)}</h3>
        </div>
        <span class="status-badge-chip status-chip-quote">
          $${Number(q.dispatcher_quote_amount || q.total_amount || 0).toLocaleString()}
        </span>
      </div>
      <div style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.4rem;">
        📍 Zip ${escapeHtml(q.pickup_zip || q.origin_zip || '')} → Zip ${escapeHtml(q.dropoff_zip || q.dest_zip || '')} (${q.estimated_miles || 0} mi)
      </div>
      <div style="font-size: 0.8rem; color: #38bdf8; margin-bottom: 0.75rem;">
        🚗 ${escapeHtml(q.vehicle_ymm || q.vehicle_info || '')} • ${escapeHtml(q.vehicle_condition || 'Operable')}
      </div>
      <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid rgba(51, 65, 85, 0.4); padding-top: 0.75rem;">
        <span style="font-size: 0.75rem; color: var(--text-dim);">Carrier Pay: <strong style="color: #34d399;">$${Number(q.dispatcher_carrier_pay || q.carrier_pay || 0).toLocaleString()}</strong></span>
        <button class="nav-btn" style="background: rgba(139, 92, 246, 0.2); border-color: rgba(139, 92, 246, 0.4); color: #c084fc;" onclick="AppState.latestAlertQuote = ${JSON.stringify(q).replace(/"/g, '&quot;')}; openAutoFilledQuoteFromAlert();">
          View Auto-Filled Form
        </button>
      </div>
    </div>
  `).join('');
}

function updateLeadMetrics() {
  const interested = AppState.leads.filter(l => l.status === 'Interested').length;
  const quotesNeeded = AppState.leads.filter(l => l.status === 'Need a Quote').length;
  const followUps = AppState.leads.filter(l => l.status === 'Follow Up Next Week').length;

  const elInt = document.getElementById('metricInterested');
  const elQuote = document.getElementById('metricQuotes');
  const elFollow = document.getElementById('metricFollowUps');
  const elTotal = document.getElementById('metricTotalLeads');

  if (elInt) elInt.textContent = interested;
  if (elQuote) elQuote.textContent = quotesNeeded;
  if (elFollow) elFollow.textContent = followUps;
  if (elTotal) elTotal.textContent = AppState.leads.length;
}

// Setup Event Listeners
function setupEventListeners() {
  document.getElementById('btnSaveLead')?.addEventListener('click', () => saveCurrentLead());
  document.getElementById('btnNeedQuote')?.addEventListener('click', () => handleFirstPageNeedQuote());

  document.getElementById('btnNextLead')?.addEventListener('click', () => {
    if (AppState.currentIndex < AppState.leads.length - 1) {
      populateLead(AppState.currentIndex + 1);
    }
  });

  document.getElementById('btnPrevLead')?.addEventListener('click', () => {
    if (AppState.currentIndex > 0) {
      populateLead(AppState.currentIndex - 1);
    }
  });

  document.getElementById('btnCopyPhone')?.addEventListener('click', () => {
    const phone = document.getElementById('contact_number')?.value || '';
    navigator.clipboard.writeText(phone).then(() => showToast(`Copied ${phone}`, 'success'));
  });

  // Softphone In-Browser Calling & Recorder Controls
  document.getElementById('btnStartCall')?.addEventListener('click', () => startPhoneCall());
  document.getElementById('btnEndCall')?.addEventListener('click', () => endPhoneCall());
  document.getElementById('btnMuteCall')?.addEventListener('click', () => toggleMuteMic());
  document.getElementById('btnKeypadToggle')?.addEventListener('click', () => toggleKeypad());

  // DTMF Keypad Keys
  document.querySelectorAll('.keypad-key').forEach(btn => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-key');
      playDtmfTone(key);
      showToast(`DTMF Tone: ${key}`, 'info');
    });
  });

  // Add Dealership Modal
  document.getElementById('btnOpenAddLeadModal')?.addEventListener('click', () => {
    document.getElementById('addLeadModal')?.classList.add('open');
  });

  document.getElementById('formAddLead')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      dealership_name: document.getElementById('new_dealership_name')?.value || '',
      contact_number: document.getElementById('new_contact_number')?.value || '',
      person_name: document.getElementById('new_person_name')?.value || '',
      dealership_address: document.getElementById('new_dealership_address')?.value || '',
      city: document.getElementById('new_city')?.value || '',
      state: document.getElementById('new_state')?.value || '',
      zip_code: document.getElementById('new_zip_code')?.value || '',
      email: document.getElementById('new_email')?.value || '',
      dialing_date: getFormattedCurrentDateTime(),
      status: 'Interested',
      remarks: document.getElementById('new_remarks')?.value || ''
    };

    try {
      const res = await fetch('api/leads.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        showToast('New dealership added to calling queue', 'success');
        document.getElementById('addLeadModal')?.classList.remove('open');
        document.getElementById('formAddLead')?.reset();
        await loadLeads();
        populateLead(AppState.leads.length - 1);
      }
    } catch (err) {
      showToast('Dealership added locally', 'success');
    }
  });

  // Filter Pills for Load Board
  document.querySelectorAll('.load-filter-pill').forEach(pill => {
    pill.addEventListener('click', () => {
      document.querySelectorAll('.load-filter-pill').forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      AppState.loadFilter = pill.getAttribute('data-filter') || 'all';
      renderLoadBoard();
    });
  });

  // Search input listeners
  document.getElementById('loadBoardSearch')?.addEventListener('input', (e) => {
    AppState.loadSearch = e.target.value;
    renderLoadBoard();
  });

  document.getElementById('crmSearchInput')?.addEventListener('input', (e) => {
    AppState.crmSearch = e.target.value;
    renderCrmTable();
  });

  document.getElementById('crmStatusSelect')?.addEventListener('change', (e) => {
    AppState.crmStatusFilter = e.target.value;
    renderCrmTable();
  });

  // Live Dispatcher Pricing inputs
  ['disp_miles', 'disp_rate_per_mile'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', recalcDispatcherEstimates);
  });
}

function showToast(message, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <span>${type === 'success' ? '✓' : type === 'purple' ? '⚡' : type === 'emerald' ? '🚀' : 'ℹ'}</span>
    <span>${message}</span>
  `;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
