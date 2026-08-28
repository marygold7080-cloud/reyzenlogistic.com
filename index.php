<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ryzen Loadboard | Freight & Dealership Calling CRM</title>
  <meta name="description" content="Ryzen Loadboard - Auto transport load matching, dealership calling lead dispatch, and dispatcher quote pricing CRM platform.">
  <link rel="stylesheet" href="assets/css/styles.css?v=<?= time() ?>">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2338bdf8'><path d='M1 3h15v13H1z'/><path d='M16 8h4l3 3v5h-7V8z'/><circle cx='5.5' cy='18.5' r='2.5'/><circle cx='18.5' cy='18.5' r='2.5'/></svg>">
</head>
<body>

  <!-- Top App Navigation Bar -->
  <header class="app-header">
    <div class="brand-container">
      <div class="brand-icon">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
        </svg>
      </div>
      <div class="brand-info">
        <h1>RYZEN <span>LOADBOARD</span> <span class="brand-badge">DISPATCH V2.5</span></h1>
        <p class="brand-tagline">Freight Logistics & Dealership Calling Station</p>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <nav class="nav-tabs" role="tablist">
      <button class="tab-btn active" data-tab="calling-desk" role="tab" id="tab-calling">
        <span>📞</span> First Page (Calling Desk)
      </button>
      <button class="tab-btn" data-tab="second-page" role="tab" id="tab-second">
        <span>📝</span> Second Page (Get a Quote)
      </button>
      <button class="tab-btn" data-tab="dispatcher-desk" role="tab" id="tab-dispatcher">
        <span>⚡</span> Dispatcher PM Desk <span class="tab-badge" id="dispatcherPendingBadge">0 Pending</span>
      </button>
      <button class="tab-btn" data-tab="load-board" role="tab" id="tab-board">
        <span>🚛</span> Live Load Board <span class="tab-badge" id="boardCountBadge">4 Available</span>
      </button>
      <button class="tab-btn" data-tab="leads-crm" role="tab" id="tab-crm">
        <span>📋</span> Dealership CRM
      </button>
      <button class="tab-btn" data-tab="quotes-view" role="tab" id="tab-quotes">
        <span>📄</span> All Quotes
      </button>
    </nav>

    <!-- Role Switcher & Live Status -->
    <div class="header-actions">
      <div class="role-switcher">
        <button type="button" class="role-btn active" data-role="agent" title="Caller Agent Mode">Agent (Caller)</button>
        <button type="button" class="role-btn" data-role="dispatcher" title="Dispatcher / Project Manager Mode">Dispatcher (PM)</button>
      </div>
    </div>
  </header>

  <!-- Main Application Container -->
  <main class="main-wrapper">

    <!-- ==========================================================================
         TAB 1: FIRST PAGE - DEALERSHIP CALLING TERMINAL
         ========================================================================== -->
    <section id="calling-desk" class="tab-content active" role="tabpanel">
      
      <div class="calling-hero">
        
        <!-- Primary Calling Lead Form Card -->
        <div class="glass-card">
          <div class="card-header-flex">
            <div class="card-title-group">
              <span style="font-size: 1.5rem;">📞</span>
              <div>
                <h2 id="heroLeadTitle">Lone Star Auto Mall</h2>
                <div style="font-size: 0.8rem; color: var(--text-muted);" id="heroLeadLocation">Austin, TX 78745</div>
              </div>
              <span class="card-title-badge">Active Calling Lead</span>
            </div>

            <!-- Lead Switcher & Navigation Controls -->
            <div class="lead-nav-controls">
              <span class="lead-counter" id="leadCounter">Lead 1 of 10</span>
              <button type="button" class="nav-btn" id="btnPrevLead" title="Previous Lead">◀ Prev</button>
              <button type="button" class="nav-btn" id="btnNextLead" title="Next Lead">Next ▶</button>
            </div>
          </div>

          <!-- ==========================================================================
               LIVE IN-BROWSER SOFTPHONE DIALER & AUDIO RECORDER
               ========================================================================== -->
          <div class="softphone-dialer-card">
            <div class="softphone-header-flex">
              <div class="softphone-lead-info">
                <span style="font-size: 1.3rem;">🎙️</span>
                <div>
                  <div style="font-size: 0.72rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Active Audio Softphone</div>
                  <div class="softphone-lead-phone" id="softphoneDisplayNumber">(512) 555-0143</div>
                </div>
              </div>

              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div class="rec-badge" id="callRecBadge" style="display: none;">
                  <span class="rec-dot"></span> REC (Audio Capture Active)
                </div>
                <div class="call-status-pill call-status-ready" id="softphoneStatusPill">
                  <span>●</span> Ready to Call
                </div>
                <div class="call-timer-box" id="callTimerDisplay">00:00</div>
              </div>
            </div>

            <!-- Real-time Audio Waveform Canvas Visualizer -->
            <div class="waveform-container">
              <canvas id="audioWaveformCanvas" class="waveform-canvas" width="600" height="48"></canvas>
            </div>

            <!-- Softphone Action Controls -->
            <div class="softphone-controls">
              <div class="softphone-btn-group">
                <!-- Start Call Button -->
                <button type="button" class="btn-start-call" id="btnStartCall">
                  <span>📞</span> Start Call & Record
                </button>

                <!-- End Call Button (Hidden initially) -->
                <button type="button" class="btn-end-call" id="btnEndCall" style="display: none;">
                  <span>⏹</span> End Call & Save Recording
                </button>

                <!-- Mute Mic -->
                <button type="button" class="btn-phone-tool" id="btnMuteCall" title="Mute Microphone">
                  <span>🎤</span> Mute
                </button>

                <!-- DTMF Keypad Toggle -->
                <button type="button" class="btn-phone-tool" id="btnKeypadToggle" title="Open DTMF Dialpad">
                  <span>🔢</span> Dialpad
                </button>
              </div>

              <div style="font-size: 0.76rem; color: var(--text-dim);">
                🔒 HD In-Browser Audio Stream • Auto-Uploads via API
              </div>
            </div>

            <!-- DTMF Dialpad Keypad Drawer -->
            <div class="keypad-drawer" id="keypadDrawer">
              <button type="button" class="keypad-key" data-key="1">1<span></span></button>
              <button type="button" class="keypad-key" data-key="2">2<span>ABC</span></button>
              <button type="button" class="keypad-key" data-key="3">3<span>DEF</span></button>
              <button type="button" class="keypad-key" data-key="4">4<span>GHI</span></button>
              <button type="button" class="keypad-key" data-key="5">5<span>JKL</span></button>
              <button type="button" class="keypad-key" data-key="6">6<span>MNO</span></button>
              <button type="button" class="keypad-key" data-key="7">7<span>PQRS</span></button>
              <button type="button" class="keypad-key" data-key="8">8<span>TUV</span></button>
              <button type="button" class="keypad-key" data-key="9">9<span>WXYZ</span></button>
              <button type="button" class="keypad-key" data-key="*">*<span></span></button>
              <button type="button" class="keypad-key" data-key="0">0<span>+</span></button>
              <button type="button" class="keypad-key" data-key="#">#<span></span></button>
            </div>
          </div>

          <form id="dealershipCallForm" onsubmit="event.preventDefault();">
            <input type="hidden" id="lead_id" name="lead_id" value="1">

            <div class="lead-form-grid">

              <!-- 1. Dealership Name (Already Filled) -->
              <div class="col-8 form-group">
                <label class="form-label" for="dealership_name">
                  <span>Dealership Name</span>
                  <span class="field-tag filled">Already Filled</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                  </svg>
                  <input type="text" id="dealership_name" name="dealership_name" class="form-input has-icon prefilled" placeholder="Dealership Name" readonly required>
                </div>
              </div>

              <!-- 2. Contact Number (Already Filled + Click-to-call) -->
              <div class="col-4 form-group">
                <label class="form-label" for="contact_number">
                  <span>Contact Number</span>
                  <span class="field-tag filled">Already Filled</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                  </svg>
                  <input type="text" id="contact_number" name="contact_number" class="form-input has-icon prefilled" placeholder="(555) 000-0000" style="padding-right: 5.5rem;" required>
                  <div class="phone-actions">
                    <button type="button" class="phone-action-btn" id="btnCopyPhone" title="Copy Phone Number">📋</button>
                    <a href="tel:5125550143" id="btnPhoneCall" class="phone-action-btn call-btn" title="Click to Call">📞 Call</a>
                  </div>
                </div>
              </div>

              <!-- 3. Person Name (Open Field) -->
              <div class="col-6 form-group">
                <label class="form-label" for="person_name">
                  <span>Person Name</span>
                  <span class="field-tag open">Open Field</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                  <input type="text" id="person_name" name="person_name" class="form-input has-icon open-field" placeholder="Spoke with: e.g. David Miller (Fleet Manager)">
                </div>
              </div>

              <!-- 8. Email (Open Field) -->
              <div class="col-6 form-group">
                <label class="form-label" for="email">
                  <span>Email</span>
                  <span class="field-tag open">Open Field</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                  <input type="email" id="email" name="email" class="form-input has-icon open-field" placeholder="dealership.contact@company.com">
                </div>
              </div>

              <!-- 4. Dealership Address (Already Filled) -->
              <div class="col-6 form-group">
                <label class="form-label" for="dealership_address">
                  <span>Dealership Address</span>
                  <span class="field-tag filled">Already Filled</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  <input type="text" id="dealership_address" name="dealership_address" class="form-input has-icon prefilled" placeholder="Street Address">
                </div>
              </div>

              <!-- 6. City (Already Filled) -->
              <div class="col-3 form-group">
                <label class="form-label" for="city">
                  <span>City</span>
                  <span class="field-tag filled">Already Filled</span>
                </label>
                <input type="text" id="city" name="city" class="form-input prefilled" placeholder="City">
              </div>

              <!-- 5. State & 7. Zip Code (Already Filled) -->
              <div class="col-3 form-group">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                  <div>
                    <label class="form-label" for="state">
                      <span>State</span>
                      <span class="field-tag filled">Filled</span>
                    </label>
                    <input type="text" id="state" name="state" class="form-input prefilled" placeholder="TX" maxlength="10">
                  </div>
                  <div>
                    <label class="form-label" for="zip_code">
                      <span>Zip Code</span>
                      <span class="field-tag filled">Filled</span>
                    </label>
                    <input type="text" id="zip_code" name="zip_code" class="form-input prefilled" placeholder="Zip">
                  </div>
                </div>
              </div>

              <!-- 9. Dialing Date (Auto filled) -->
              <div class="col-4 form-group">
                <label class="form-label" for="dialing_date">
                  <span>Dialing Date</span>
                  <span class="field-tag auto">Auto Filled</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <input type="text" id="dialing_date" name="dialing_date" class="form-input has-icon" placeholder="YYYY-MM-DD HH:MM:SS">
                </div>
              </div>

              <!-- 10. Last Follow Up Date (Calendar) -->
              <div class="col-4 form-group">
                <label class="form-label" for="last_follow_up_date">
                  <span>Last Follow Up Date</span>
                  <span class="field-tag auto">Calendar</span>
                </label>
                <div class="input-container">
                  <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  <input type="date" id="last_follow_up_date" name="last_follow_up_date" class="form-input has-icon">
                </div>
              </div>

              <!-- 11. Status (Drop Down) -->
              <div class="col-4 form-group status-wrapper">
                <label class="form-label" for="status">
                  <span>Call Status Disposition</span>
                  <div id="statusVisualChip" class="status-badge-chip status-chip-interested">● Interested</div>
                </label>
                <select id="status" name="status" class="form-select">
                  <option value="Interested">Interested</option>
                  <option value="Not Interested">Not Interested</option>
                  <option value="Busy">Busy</option>
                  <option value="Failed to Connect">Failed to Connect</option>
                  <option value="Voicemail-Message Dropped">Voicemail-Message Dropped</option>
                  <option value="Voicemail-Box Full">Voicemail-Box Full</option>
                  <option value="Need a Quote" style="color: #c084fc; font-weight: bold;">Need a Quote ★</option>
                  <option value="Follow Up Next Week">Follow Up Next Week</option>
                </select>
              </div>

              <!-- 12. Remarks (If Any) - Small Box -->
              <div class="col-12 form-group">
                <label class="form-label" for="remarks">
                  <span>Remarks (If Any) - Call Notes & Shipper Details</span>
                </label>
                <textarea id="remarks" name="remarks" class="form-textarea small-box" placeholder="Enter conversation notes, vehicle transport requirements, auction gate passes, follow-up times..."></textarea>
              </div>

            </div>

            <!-- Action Bar with the requested "Need a Quote" Button -->
            <div class="calling-action-bar">
              <div class="action-bar-left">
                <button type="button" id="btnSaveLead" class="btn-save-disposition">
                  <span>💾</span> Save Disposition
                </button>
                <button type="button" class="btn-secondary" onclick="document.getElementById('btnNextLead').click()">
                  Skip & Next ⏭
                </button>
              </div>

              <div class="action-bar-right">
                <!-- 13. Button: Need a Quote (Opens Second Page / Quote Modal) -->
                <button type="button" id="btnNeedQuote" class="btn-need-quote" title="Go to Second Page: Quote Request">
                  <span>⚡</span> Need a Quote
                </button>
              </div>
            </div>

          </form>

          <!-- ==========================================================================
               CALL RECORDINGS & PLAYBACK TIMELINE
               ========================================================================== -->
          <div class="call-history-section">
            <div class="call-history-title-flex">
              <div style="display: flex; align-items: center; gap: 0.6rem;">
                <span style="font-size: 1.2rem;">🎧</span>
                <div>
                  <h3 style="color: #ffffff; font-size: 1.05rem; font-weight: 700;">Recorded Calls History & Audio Playback</h3>
                  <div style="font-size: 0.76rem; color: var(--text-muted);">Listen to previous call audio recordings, download WebM files, and view timestamps</div>
                </div>
              </div>
              <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" class="nav-btn" onclick="loadCallHistory(document.getElementById('lead_id').value)">
                  🔄 Refresh Logs
                </button>
                <button type="button" class="nav-btn" style="color: #fb7185; border-color: rgba(244, 63, 94, 0.4);" onclick="clearAllRecordings(document.getElementById('lead_id').value)">
                  🗑 Clear All
                </button>
              </div>
            </div>

            <div class="recordings-list-grid" id="callRecordingsList">
              <!-- Dynamically rendered by app.js -->
            </div>
          </div>

        </div>

        <!-- Calling Desk Sidebar -->
        <aside class="calling-sidebar">
          <div class="stats-grid-mini">
            <div class="mini-stat-card">
              <span class="mini-stat-label">Interested</span>
              <span class="mini-stat-val highlight" id="metricInterested">3</span>
            </div>
            <div class="mini-stat-card">
              <span class="mini-stat-label">Quotes Needed</span>
              <span class="mini-stat-val quote" id="metricQuotes">2</span>
            </div>
            <div class="mini-stat-card">
              <span class="mini-stat-label">Follow-ups</span>
              <span class="mini-stat-val" id="metricFollowUps">2</span>
            </div>
            <div class="mini-stat-card">
              <span class="mini-stat-label">Total Leads</span>
              <span class="mini-stat-val" id="metricTotalLeads">10</span>
            </div>
          </div>

          <div class="glass-card" style="padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
              <h3 style="font-family: var(--font-heading); font-size: 0.95rem; font-weight: 700; color: #ffffff;">Calling Queue</h3>
              <span style="font-size: 0.72rem; color: #38bdf8;">Select to Load</span>
            </div>
            <div class="queue-list-container" id="queueList"></div>
          </div>
        </aside>

      </div>

    </section>

    <!-- ==========================================================================
         TAB 2: SECOND PAGE - QUOTE REQUEST TERMINAL (NEW USER SPEC)
         ========================================================================== -->
    <section id="second-page" class="tab-content" role="tabpanel">
      <div class="glass-card" style="max-width: 960px; margin: 0 auto;">
        
        <div class="card-header-flex">
          <div class="card-title-group">
            <span style="font-size: 1.6rem;">📝</span>
            <div>
              <h2>Second Page: Freight Quote Request</h2>
              <p style="font-size: 0.8rem; color: var(--text-muted);">Fill vehicle and transport requirements for Dispatcher (Project Manager) pricing review</p>
            </div>
          </div>
          <span class="status-badge-chip" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
            ● Dispatcher Pricing Link Active
          </span>
        </div>

        <form id="secondPageQuoteForm">
          <div class="lead-form-grid">

            <!-- 1. Name (Open Field) -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_name">
                <span>Name</span>
                <span class="field-tag open">Open Field</span>
              </label>
              <input type="text" id="sp_name" name="sp_name" class="form-input open-field" placeholder="Customer / Contact Name (e.g. David Miller)" required>
            </div>

            <!-- 2. Contact Number -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_contact_number">
                <span>Contact Number</span>
                <span class="field-tag open">Phone</span>
              </label>
              <input type="text" id="sp_contact_number" name="sp_contact_number" class="form-input" placeholder="(512) 555-0143" required>
            </div>

            <!-- 3. Dealership Name -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_dealership_name">
                <span>Dealership Name</span>
                <span class="field-tag filled">Dealership</span>
              </label>
              <input type="text" id="sp_dealership_name" name="sp_dealership_name" class="form-input" placeholder="Dealership Name (e.g. Lone Star Auto Mall)" required>
            </div>

            <!-- 4. Dealership Contact Number -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_dealership_contact_number">
                <span>Dealership Contact Number</span>
                <span class="field-tag filled">Dealership Phone</span>
              </label>
              <input type="text" id="sp_dealership_contact_number" name="sp_dealership_contact_number" class="form-input" placeholder="(512) 555-0143">
            </div>

            <!-- 5. Email Address -->
            <div class="col-12 form-group">
              <label class="form-label" for="sp_email">
                <span>Email Address</span>
                <span class="field-tag open">Email</span>
              </label>
              <input type="email" id="sp_email" name="sp_email" class="form-input open-field" placeholder="client.email@domain.com" required>
            </div>

            <!-- 6. Vehicle Condition (Drop Down) -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_vehicle_condition">
                <span>Vehicle Condition</span>
                <span class="field-tag auto">Drop Down</span>
              </label>
              <select id="sp_vehicle_condition" name="sp_vehicle_condition" class="form-select" required>
                <option value="Operable">Operable (Runs & Drives)</option>
                <option value="In-Operable">In-Operable (Requires Winch / Special Loading)</option>
                <option value="Need Loading Assistance">Need Loading Assistance (Forklift / Rollback)</option>
              </select>
            </div>

            <!-- 7. Vehicle pick up from (Drop Down) -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_pickup_from">
                <span>Vehicle pick up from</span>
                <span class="field-tag auto">Drop Down</span>
              </label>
              <select id="sp_pickup_from" name="sp_pickup_from" class="form-select" required>
                <option value="dealer to dealer">Dealer to dealer</option>
                <option value="Dealer to private">Dealer to private</option>
                <option value="private to dealer">Private to dealer</option>
                <option value="action to dealer">Auction to dealer (Manheim / Copart / Adesa)</option>
                <option value="dealer to action">Dealer to auction</option>
                <option value="private to private">Private to private</option>
              </select>
            </div>

            <!-- 8. Pickup Zip-Code & 9. Drop-Off Zip-Code -->
            <div class="col-6 form-group">
              <label class="form-label" for="sp_pickup_zip">
                <span>Pickup Zip-Code</span>
                <span class="field-tag open">Zip</span>
              </label>
              <input type="text" id="sp_pickup_zip" name="sp_pickup_zip" class="form-input font-mono" placeholder="e.g. 78745 (Austin, TX)" required>
            </div>

            <div class="col-6 form-group">
              <label class="form-label" for="sp_dropoff_zip">
                <span>Drop-Off Zip-Code</span>
                <span class="field-tag open">Zip</span>
              </label>
              <input type="text" id="sp_dropoff_zip" name="sp_dropoff_zip" class="form-input font-mono" placeholder="e.g. 75201 (Dallas, TX)" required>
            </div>

            <!-- 10. Year/Make/Model -->
            <div class="col-8 form-group">
              <label class="form-label" for="sp_vehicle_ymm">
                <span>Year/Make/Model</span>
                <span class="field-tag open">Vehicle Details</span>
              </label>
              <input type="text" id="sp_vehicle_ymm" name="sp_vehicle_ymm" class="form-input" placeholder="e.g. 2024 Chevrolet Corvette Stingray C8" required>
            </div>

            <!-- 11. Any Specific Budget -->
            <div class="col-4 form-group">
              <label class="form-label" for="sp_specific_budget">
                <span>Any Specific Budget</span>
                <span class="field-tag open">Budget</span>
              </label>
              <input type="text" id="sp_specific_budget" name="sp_specific_budget" class="form-input" placeholder="e.g. $1,200 max / Open">
            </div>

          </div>

          <!-- 12. Button: Get a Quote -->
          <div style="display: flex; justify-content: flex-end; align-items: center; gap: 1rem; margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid rgba(51, 65, 85, 0.5);">
            <button type="button" class="btn-secondary" onclick="switchTab('calling-desk')">
              ◀ Back to Calling Desk
            </button>
            <button type="submit" id="btnSecondPageGetQuote" class="btn-get-quote-second">
              <span>⚡</span> Get a Quote
            </button>
          </div>

        </form>

      </div>
    </section>

    <!-- ==========================================================================
         TAB 3: DISPATCHER PRICING DESK (PROJECT MANAGER CONSOLE)
         ========================================================================== -->
    <section id="dispatcher-desk" class="tab-content" role="tabpanel">
      <div class="glass-card">
        <div class="card-header-flex">
          <div class="card-title-group">
            <span style="font-size: 1.6rem;">⚡</span>
            <div>
              <h2>Dispatcher (Project Manager) Pricing Desk</h2>
              <p style="font-size: 0.8rem; color: var(--text-muted);">Inspect incoming Second Page quote requests, compute estimated quotes, and dispatch instant alerts to agents</p>
            </div>
          </div>
          <button class="nav-btn" onclick="loadPendingDispatcher()">
            🔄 Refresh Queue
          </button>
        </div>

        <div class="dispatcher-queue-grid" id="dispatcherQueueGrid">
          <!-- Pending quote cards rendered by app.js -->
        </div>
      </div>
    </section>

    <!-- ==========================================================================
         TAB 4: LIVE TRUCKING LOAD BOARD
         ========================================================================== -->
    <section id="load-board" class="tab-content" role="tabpanel">
      <div class="glass-card">
        <div class="card-header-flex">
          <div class="card-title-group">
            <span style="font-size: 1.6rem;">🚛</span>
            <div>
              <h2>Live Trucking Load Board</h2>
              <p style="font-size: 0.8rem; color: var(--text-muted);">Real-time freight matching, carrier bookings & dispatch tracking</p>
            </div>
          </div>
          <button class="nav-btn" style="background: linear-gradient(135deg, #7c3aed, #9333ea); color: #fff;" onclick="switchTab('second-page')">
            + Request New Quote
          </button>
        </div>

        <div class="filter-toolbar">
          <div class="filter-group">
            <button class="filter-pill load-filter-pill active" data-filter="all">All Loads</button>
            <button class="filter-pill load-filter-pill" data-filter="Available">🟢 Available</button>
            <button class="filter-pill load-filter-pill" data-filter="Booked">🔵 Booked</button>
            <button class="filter-pill load-filter-pill" data-filter="In Transit">🟡 In Transit</button>
          </div>
          <div class="search-input-wrap">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" id="loadBoardSearch" class="form-input" placeholder="Search load #, city, equipment...">
          </div>
        </div>

        <div class="table-responsive">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Load #</th>
                <th>Shipper / Dealership</th>
                <th>Origin → Destination</th>
                <th>Trailer / Equipment</th>
                <th>Carrier Pay</th>
                <th>Schedule</th>
                <th>Status</th>
                <th>Dispatch Action</th>
              </tr>
            </thead>
            <tbody id="loadBoardTbody"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ==========================================================================
         TAB 5: DEALERSHIP CRM DIRECTORY
         ========================================================================== -->
    <section id="leads-crm" class="tab-content" role="tabpanel">
      <div class="glass-card">
        <div class="card-header-flex">
          <div class="card-title-group">
            <span style="font-size: 1.6rem;">📋</span>
            <div>
              <h2>Dealership Leads Directory & CRM</h2>
              <p style="font-size: 0.8rem; color: var(--text-muted);">All dealership accounts, call records, follow-up schedules & remarks</p>
            </div>
          </div>
        </div>

        <div class="filter-toolbar">
          <div class="search-input-wrap" style="flex: 1; max-width: 400px;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" id="crmSearchInput" class="form-input" placeholder="Search dealership, contact, phone, state...">
          </div>

          <select id="crmStatusSelect" class="form-select" style="min-width: 220px;">
            <option value="">All Disposition Statuses</option>
            <option value="Interested">Interested</option>
            <option value="Need a Quote">Need a Quote</option>
            <option value="Follow Up Next Week">Follow Up Next Week</option>
            <option value="Busy">Busy</option>
            <option value="Voicemail-Message Dropped">Voicemail-Message Dropped</option>
            <option value="Voicemail-Box Full">Voicemail-Box Full</option>
            <option value="Failed to Connect">Failed to Connect</option>
            <option value="Not Interested">Not Interested</option>
          </select>
        </div>

        <div class="table-responsive">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Dealership & Address</th>
                <th>Contact Person & Email</th>
                <th>Phone & Location</th>
                <th>Call Status</th>
                <th>Call Dates</th>
                <th>Remarks</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="crmTableTbody"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ==========================================================================
         TAB 6: ALL QUOTES GENERATED
         ========================================================================== -->
    <section id="quotes-view" class="tab-content" role="tabpanel">
      <div class="glass-card" style="margin-bottom: 1.5rem;">
        <div class="card-header-flex" style="margin-bottom: 0;">
          <div class="card-title-group">
            <span style="font-size: 1.6rem;">📄</span>
            <div>
              <h2>All Quotes Generated</h2>
              <p style="font-size: 0.8rem; color: var(--text-muted);">Historical quote records, estimated pricing, and margin breakdown</p>
            </div>
          </div>
          <button class="nav-btn" style="background: rgba(139, 92, 246, 0.2); border-color: rgba(139, 92, 246, 0.4); color: #c084fc;" onclick="switchTab('second-page')">
            + Request New Quote
          </button>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1.25rem;" id="quotesListGrid"></div>
    </section>

  </main>

  <!-- ==========================================================================
       REAL-TIME AGENT ALERT POPUP BANNER (TRIGGERED UPON DISPATCHER QUOTE)
       ========================================================================== -->
  <div class="agent-alert-modal" id="agentAlertPopup">
    <div class="alert-header-flex">
      <div class="alert-bell-icon">🔔</div>
      <div>
        <div style="font-size: 0.76rem; text-transform: uppercase; color: #a855f7; font-weight: 700;">Instant Dispatcher Alert</div>
        <h4 style="color: #ffffff; font-size: 1.05rem;" id="alertDealerName">Lone Star Auto Mall</h4>
      </div>
    </div>

    <div style="background: rgba(15, 23, 42, 0.7); padding: 0.75rem; border-radius: var(--radius-sm); border: 1px solid rgba(139, 92, 246, 0.3); font-size: 0.85rem;">
      <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
        <span style="color: var(--text-muted);">Quote #:</span>
        <strong id="alertQuoteNumber" class="font-mono text-purple">QTE-81E8B9</strong>
      </div>
      <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
        <span style="color: var(--text-muted);">Vehicle:</span>
        <span id="alertVehicle" class="text-cyan">Corvette C8 (Operable)</span>
      </div>
      <div style="display: flex; justify-content: space-between;">
        <span style="color: var(--text-muted);">Estimated Quote:</span>
        <strong id="alertAmount" style="color: #34d399; font-size: 1.1rem;">$1,350</strong>
      </div>
    </div>

    <button type="button" class="alert-btn-open" onclick="openAutoFilledQuoteFromAlert()">
      <span>📂</span> Open Alert & View Auto-Filled Quote
    </button>
    <button type="button" style="background: transparent; border: none; color: var(--text-muted); font-size: 0.75rem; width: 100%; text-align: center; margin-top: 0.5rem; cursor: pointer;" onclick="dismissAgentAlert()">
      Dismiss
    </button>
  </div>

  <!-- ==========================================================================
       AUTO-FILLED QUOTE REVIEW MODAL (OPENS WITH ALL SECOND PAGE FIELDS POPULATED)
       ========================================================================== -->
  <div class="modal-overlay" id="autoFilledQuoteModal">
    <div class="modal-container" style="max-width: 900px;">
      
      <div class="modal-header">
        <div class="modal-title">
          <span style="color: #34d399;">⚡</span> Quote Details & Auto-Filled Parameters
          <span class="font-mono" id="af_quote_number" style="font-size: 0.85rem; color: #c084fc; margin-left: 0.5rem;">QTE-XXXX</span>
        </div>
        <button type="button" class="modal-close-btn" onclick="closeAutoFilledQuoteModal()">✕</button>
      </div>

      <!-- AUTO-FILLED SECOND PAGE SPECIFICATIONS CARD -->
      <div class="autofill-spec-card" style="margin-bottom: 1.25rem;">
        <div style="font-size: 0.82rem; color: #38bdf8; font-weight: 700; text-transform: uppercase; margin-bottom: 0.75rem;">
          📋 Submitted Second Page Specifications (Auto-Filled)
        </div>

        <div class="autofill-grid">
          <!-- 1. Name -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Customer / Person Name</span>
            <span class="autofill-field-val highlight" id="af_name">David Miller</span>
          </div>

          <!-- 2. Contact Number -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Contact Number</span>
            <span class="autofill-field-val font-mono" id="af_contact_number">(512) 555-0143</span>
          </div>

          <!-- 3. Dealership Name -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Dealership Name</span>
            <span class="autofill-field-val" id="af_dealership_name">Lone Star Auto Mall</span>
          </div>

          <!-- 4. Dealership Contact Number -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Dealership Contact Number</span>
            <span class="autofill-field-val font-mono" id="af_dealership_phone">(512) 555-0143</span>
          </div>

          <!-- 5. Email Address -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Email Address</span>
            <span class="autofill-field-val" id="af_email">dmiller@lonestarauto.com</span>
          </div>

          <!-- 6. Vehicle Condition -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Vehicle Condition</span>
            <span class="autofill-field-val emerald" id="af_vehicle_condition">Operable</span>
          </div>

          <!-- 7. Vehicle pick up from -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Vehicle pick up from</span>
            <span class="autofill-field-val" id="af_pickup_from">dealer to dealer</span>
          </div>

          <!-- 8. Pickup Zip & 9. Drop-off Zip -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Zip Code Route</span>
            <span class="autofill-field-val font-mono">
              <span id="af_pickup_zip">78745</span> → <span id="af_dropoff_zip">75201</span>
            </span>
          </div>

          <!-- 10. Year/Make/Model & 11. Budget -->
          <div class="autofill-field-box">
            <span class="autofill-field-label">Year/Make/Model</span>
            <span class="autofill-field-val text-cyan" id="af_vehicle_ymm">2024 Chevrolet Corvette Stingray</span>
          </div>

          <div class="autofill-field-box">
            <span class="autofill-field-label">Client Target Budget</span>
            <span class="autofill-field-val text-purple" id="af_specific_budget">$1,200 max</span>
          </div>

          <div class="autofill-field-box">
            <span class="autofill-field-label">Estimated Route Distance</span>
            <span class="autofill-field-val" id="af_miles">520 mi</span>
          </div>

          <div class="autofill-field-box">
            <span class="autofill-field-label">Dispatcher Applied Rate</span>
            <span class="autofill-field-val" id="af_rate_per_mile">$2.50/mi</span>
          </div>
        </div>
      </div>

      <!-- DISPATCHER ESTIMATED PRICING SUMMARY -->
      <div class="quote-summary-card" style="margin-top: 0;">
        <div class="quote-metric-group">
          <span class="quote-metric-label">Estimated Total Quote</span>
          <span class="quote-metric-value total" id="af_quote_amount">$1,300</span>
        </div>
        <div class="quote-metric-group">
          <span class="quote-metric-label">Carrier Payout</span>
          <span class="quote-metric-value" id="af_carrier_pay" style="color: #60a5fa;">$1,040</span>
        </div>
        <div class="quote-metric-group">
          <span class="quote-metric-label">Gross Margin</span>
          <span class="quote-metric-value margin" id="af_profit_margin">$260</span>
        </div>
      </div>

      <!-- Dispatcher Route Notes -->
      <div style="background: rgba(15, 23, 42, 0.7); padding: 0.85rem 1rem; border-radius: var(--radius-sm); border: 1px solid rgba(51, 65, 85, 0.4); margin-top: 1rem;">
        <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Dispatcher Route Notes & Advisory:</span>
        <div id="af_dispatcher_notes" style="font-size: 0.88rem; color: #ffffff; margin-top: 0.25rem;">
          Standard open carrier transport. Direct delivery within 48-72 hours.
        </div>
      </div>

      <!-- Modal Actions -->
      <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; flex-wrap: wrap;">
        <button type="button" class="btn-secondary" onclick="closeAutoFilledQuoteModal()">Close</button>
        <button type="button" class="btn-save-disposition" onclick="showToast('Quote emailed to dealership', 'success'); closeAutoFilledQuoteModal();">
          📧 Email to Dealership
        </button>
        <button type="button" class="btn-need-quote" onclick="postAutoFilledQuoteToLoadBoard()">
          🚀 Convert & Post to Load Board
        </button>
      </div>

    </div>
  </div>

  <!-- ==========================================================================
       MODAL: DISPATCHER (PROJECT MANAGER) PRICING INPUT COCKPIT
       ========================================================================== -->
  <div class="modal-overlay" id="dispatcherPricingModal">
    <div class="modal-container" style="max-width: 700px;">
      
      <div class="modal-header">
        <div class="modal-title">
          <span style="color: #8b5cf6;">⚡</span> Dispatcher Pricing Review
          <span id="disp_modal_title" style="font-size: 0.85rem; color: #38bdf8; margin-left: 0.5rem;">QTE-XXXX</span>
        </div>
        <button type="button" class="modal-close-btn" onclick="closeDispatcherPricingModal()">✕</button>
      </div>

      <!-- Quick Specs View -->
      <div style="background: rgba(15, 23, 42, 0.8); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); margin-bottom: 1.25rem;">
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">Vehicle:</span>
          <strong id="disp_info_ymm" class="text-cyan">2024 Corvette Stingray</strong>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">Condition:</span>
          <strong id="disp_info_cond" class="text-emerald">Operable</strong>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">Route:</span>
          <span id="disp_info_route">dealer to dealer (78745 to 75201)</span>
        </div>
        <div class="dispatcher-spec-row">
          <span class="dispatcher-spec-label">Client Budget:</span>
          <span id="disp_info_budget" class="text-purple">$1,200 max</span>
        </div>
      </div>

      <form id="dispatcherPriceForm" onsubmit="event.preventDefault(); submitDispatcherPrice();">
        <input type="hidden" id="disp_quote_id">

        <div class="lead-form-grid">
          <div class="col-6 form-group">
            <label class="form-label" for="disp_miles">Estimated Miles</label>
            <input type="number" id="disp_miles" class="form-input" value="520" min="10" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="disp_rate_per_mile">Rate Per Mile ($/mi)</label>
            <input type="number" id="disp_rate_per_mile" class="form-input" value="2.50" step="0.05" min="0.5" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="disp_total_quote">Total Estimated Quote ($)</label>
            <input type="number" id="disp_total_quote" class="form-input" value="1300" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="disp_carrier_pay">Carrier Payout ($)</label>
            <input type="number" id="disp_carrier_pay" class="form-input" value="1040" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="disp_trailer_type">Recommended Equipment</label>
            <select id="disp_trailer_type" class="form-select">
              <option value="Open Carrier">Open Carrier</option>
              <option value="Enclosed Trailer">Enclosed Trailer</option>
              <option value="Flatbed / Stepdeck">Flatbed / Stepdeck</option>
            </select>
          </div>

          <div class="col-6 form-group">
            <label class="form-label">Estimated Gross Margin</label>
            <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); padding: 0.7rem 1rem; border-radius: var(--radius-md); font-family: var(--font-heading); font-size: 1.25rem; font-weight: 700; color: #34d399;" id="disp_profit_margin_val">
              $260
            </div>
          </div>

          <div class="col-12 form-group">
            <label class="form-label" for="disp_notes">Dispatcher Route Notes & Advisories</label>
            <textarea id="disp_notes" class="form-textarea small-box" placeholder="e.g. Weather delay advisory, requires winch for in-operable loading, soft ties required..."></textarea>
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
          <button type="button" class="btn-secondary" onclick="closeDispatcherPricingModal()">Cancel</button>
          <button type="submit" class="btn-need-quote">
            🚀 Submit Quote & Alert Agent
          </button>
        </div>
      </form>

    </div>
  </div>

  <!-- ==========================================================================
       MODAL: BOOK CARRIER / UPDATE DISPATCH
       ========================================================================== -->
  <div class="modal-overlay" id="bookCarrierModal">
    <div class="modal-container" style="max-width: 600px;">
      <div class="modal-header">
        <div class="modal-title">
          <span>🚛</span> Book Carrier & Dispatch Load
        </div>
        <button type="button" class="modal-close-btn" onclick="closeBookCarrierModal()">✕</button>
      </div>

      <form id="bookCarrierForm" onsubmit="event.preventDefault(); saveCarrierBooking();">
        <input type="hidden" id="bk_load_id">

        <div style="background: rgba(15, 23, 42, 0.7); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.25rem; border: 1px solid var(--border-color);">
          <div id="bk_load_title" style="font-weight: 700; color: #ffffff;">LD-9021</div>
          <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">Rate to Carrier: <strong id="bk_rate" style="color: #34d399;">$2,450</strong></div>
        </div>

        <div class="lead-form-grid">
          <div class="col-12 form-group">
            <label class="form-label" for="bk_carrier">Assigned Carrier / Trucking Company Name</label>
            <input type="text" id="bk_carrier" class="form-input" placeholder="e.g. Swift Auto Transport LLC" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="bk_phone">Carrier Dispatch Phone</label>
            <input type="text" id="bk_phone" class="form-input" placeholder="(555) 000-0000">
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="bk_mc">MC / DOT Number</label>
            <input type="text" id="bk_mc" class="form-input" placeholder="MC# 982144">
          </div>

          <div class="col-12 form-group">
            <label class="form-label" for="bk_status">Dispatch Status</label>
            <select id="bk_status" class="form-select">
              <option value="Booked">Booked (Rate Conf Signed)</option>
              <option value="Dispatched">Dispatched to Driver</option>
              <option value="In Transit">In Transit (Picked Up)</option>
              <option value="Delivered">Delivered & Complete</option>
              <option value="Available">Available (Re-open)</option>
            </select>
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
          <button type="button" class="btn-secondary" onclick="closeBookCarrierModal()">Cancel</button>
          <button type="submit" class="btn-save-disposition">Confirm Carrier Booking</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==========================================================================
       MODAL: ADD NEW DEALERSHIP LEAD
       ========================================================================== -->
  <div class="modal-overlay" id="addLeadModal">
    <div class="modal-container" style="max-width: 680px;">
      <div class="modal-header">
        <div class="modal-title">
          <span>+</span> Add New Dealership Lead
        </div>
        <button type="button" class="modal-close-btn" onclick="document.getElementById('addLeadModal').classList.remove('open')">✕</button>
      </div>

      <form id="formAddLead">
        <div class="lead-form-grid">
          
          <div class="col-8 form-group">
            <label class="form-label" for="new_dealership_name">Dealership Name</label>
            <input type="text" id="new_dealership_name" class="form-input" placeholder="e.g. North Star Ford" required>
          </div>

          <div class="col-4 form-group">
            <label class="form-label" for="new_contact_number">Contact Number</label>
            <input type="text" id="new_contact_number" class="form-input" placeholder="(555) 000-0000" required>
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="new_person_name">Person / Contact Name</label>
            <input type="text" id="new_person_name" class="form-input" placeholder="e.g. Michael Vance">
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="new_email">Email</label>
            <input type="email" id="new_email" class="form-input" placeholder="dealership@domain.com">
          </div>

          <div class="col-6 form-group">
            <label class="form-label" for="new_dealership_address">Dealership Address</label>
            <input type="text" id="new_dealership_address" class="form-input" placeholder="Street Address" required>
          </div>

          <div class="col-3 form-group">
            <label class="form-label" for="new_city">City</label>
            <input type="text" id="new_city" class="form-input" placeholder="City" required>
          </div>

          <div class="col-3 form-group">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
              <div>
                <label class="form-label" for="new_state">State</label>
                <input type="text" id="new_state" class="form-input" placeholder="TX" maxlength="10" required>
              </div>
              <div>
                <label class="form-label" for="new_zip_code">Zip</label>
                <input type="text" id="new_zip_code" class="form-input" placeholder="75001" required>
              </div>
            </div>
          </div>

          <div class="col-12 form-group">
            <label class="form-label" for="new_remarks">Initial Remarks / Call Notes</label>
            <textarea id="new_remarks" class="form-textarea small-box" placeholder="Initial details or freight needs..."></textarea>
          </div>

        </div>

        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
          <button type="button" class="btn-secondary" onclick="document.getElementById('addLeadModal').classList.remove('open')">Cancel</button>
          <button type="submit" class="btn-save-disposition">+ Add to Calling Queue</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Toast Notification Container -->
  <div class="toast-container" id="toastContainer"></div>

  <script src="assets/js/app.js?v=<?= time() ?>"></script>
</body>
</html>
