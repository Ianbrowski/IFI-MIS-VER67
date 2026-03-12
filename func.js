// ── JS: SECTION SWITCHING ────────────────────────────────────────────────────
// showSection(id, el) — hides all .section divs, shows #sec-{id},
// updates nav active state and topbar title, pushes URL state.
const sectionTitles = {
    overview: 'Overview',
    events: 'Events & Schedule',
    assist: 'Assist Records',
    schedule_cathedral: 'Cathedral Schedule',
    records_cathedral: 'Cathedral Records',
    schedule_chapel: 'Chapel Schedule',
    records_chapel: 'Chapel Records',
    reports: 'Reports',
    chapels: 'Manage Chapels',
    users: 'Manage Users'
};

function showSection(id, el) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    const sec = document.getElementById('sec-'+id);
    if (sec) sec.classList.add('active');
    if (el) el.classList.add('active');
    else {
        document.querySelectorAll('.nav-item').forEach(n => {
            if (n.dataset.section === id) n.classList.add('active');
        });
    }
    document.getElementById('topbarTitle').textContent = sectionTitles[id] || id;
    closeSidebar();
    // Update URL without reload
    history.pushState({section:id}, '', '?section='+id);
}

// Check URL on load
const urlSection = new URLSearchParams(window.location.search).get('section');
if (urlSection) {
    const el = document.querySelector('[data-section="'+urlSection+'"]');
    showSection(urlSection, el);
}

// ── JS: SIDEBAR TOGGLE ───────────────────────────────────────────────────────
// toggleSidebar / closeSidebar — used by hamburger button and overlay click.
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlayBg').classList.toggle('open');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlayBg').classList.remove('open');
}

// ── JS: MODALS ───────────────────────────────────────────────────────────────
// openModal(id) / closeModal(id) — toggle .open class on .modal-overlay.
// Clicking outside the modal box also closes it.
function openModal(id) {
    document.getElementById(id).classList.add('open');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}
// Close on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});

// ── JS: EDIT MODAL POPULATION ────────────────────────────────────────────────
// Each openEdit*Modal() function receives a data object (from PHP json_encode)
// and pre-fills the corresponding edit modal's fields before opening it.
function openEditEventModal(ev) {
    document.getElementById('edit-event-id').value = ev.event_id;
    document.getElementById('edit-event-title').value = ev.title;
    document.getElementById('edit-event-type').value = ev.event_type;
    // Convert datetime to local format
    const dt = new Date(ev.start_time);
    const local = dt.getFullYear()+'-'+pad(dt.getMonth()+1)+'-'+pad(dt.getDate())+'T'+pad(dt.getHours())+':'+pad(dt.getMinutes());
    document.getElementById('edit-event-time').value = local;
    document.getElementById('edit-event-loc').value = ev.chapel_location||'';
    document.getElementById('edit-event-pastor').value = ev.pastor_assigned||'';
    document.getElementById('edit-event-status').value = ev.status;
    openModal('modal-edit-event');
}

function openEditUserModal(id, user, role) {
    document.getElementById('edit-user-id').value = id;
    document.getElementById('edit-user-name').value = user;
    document.getElementById('edit-user-role').value = role;
    openModal('modal-edit-user');
}

function openEditChapelModal(id, name, loc) {
    document.getElementById('edit-chapel-id').value = id;
    document.getElementById('edit-chapel-name').value = name;
    document.getElementById('edit-chapel-loc').value = loc;
    openModal('modal-edit-chapel');
}

function openEditRecordModal(scope, r) {
    const prefix = scope === 'cathedral' ? 'cath' : 'chap';
    document.getElementById('edit-'+prefix+'-rec-id').value = r.record_id;
    document.getElementById(prefix+'-rec-person').value = r.person_name||'';
    document.getElementById(prefix+'-rec-type').value = r.record_type||'';
    document.getElementById(prefix+'-rec-date').value = r.event_date||'';
    document.getElementById(prefix+'-rec-chapel').value = r.chapel_id||0;
    document.getElementById(prefix+'-rec-book').value = r.book_number||'';
    document.getElementById(prefix+'-rec-page').value = r.page_number||'';
    openModal('modal-edit-'+prefix+'-record');
}

function pad(n) { return String(n).padStart(2,'0'); }

// ── JS: CLOCK ────────────────────────────────────────────────────────────────
// Updates #currentTime in the topbar every second.
function updateClock() {
    const now = new Date();
    document.getElementById('currentTime').textContent = now.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
}
updateClock();
setInterval(updateClock, 1000);

// ── JS: FLASH AUTO-HIDE ──────────────────────────────────────────────────────
// Hides the flash message banner after 5 seconds.
const flash = document.querySelector('.flash');
if (flash) setTimeout(() => flash.style.display='none', 5000);
