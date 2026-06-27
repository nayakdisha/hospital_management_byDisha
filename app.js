// app.js - Client-side interactive script for MediCare

document.addEventListener('DOMContentLoaded', () => {
    // --- Application State ---
    const role = document.body.dataset.role; // 'patient', 'doctor', or 'admin'
    let doctors = [];
    let appointments = [];
    let currentTheme = localStorage.getItem('theme') || 'light';

    // --- DOM Elements ---
    const body = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    
    // Stats Elements
    const statTotal = document.getElementById('stat-total-value');
    const statPending = document.getElementById('stat-pending-value');
    const statProgress = document.getElementById('stat-progress-value');
    const statOverdue = document.getElementById('stat-overdue-value');

    // --- Theme Control ---
    if (currentTheme === 'dark') {
        body.classList.add('dark-theme');
    }

    themeToggleBtn.addEventListener('click', () => {
        if (body.classList.contains('dark-theme')) {
            body.classList.remove('dark-theme');
            localStorage.setItem('theme', 'light');
        } else {
            body.classList.add('dark-theme');
            localStorage.setItem('theme', 'dark');
        }
    });

    // --- Number Counter Animation ---
    function animateCount(element, targetValue) {
        if (!element) return;
        const startValue = parseInt(element.textContent) || 0;
        if (startValue === targetValue) return;

        const duration = 800; // ms
        const startTime = performance.now();

        function update(currentTime) {
            const elapsedTime = currentTime - startTime;
            const progress = Math.min(elapsedTime / duration, 1);
            
            // Ease out quad
            const easeProgress = progress * (2 - progress);
            const currentValue = Math.floor(startValue + (targetValue - startValue) * easeProgress);
            
            element.textContent = currentValue;

            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                element.textContent = targetValue;
            }
        }
        requestAnimationFrame(update);
    }

    // Fetch and animate stats
    async function fetchStats() {
        try {
            const response = await fetch('api.php?action=get_stats');
            const data = await response.json();
            if (data.success) {
                animateCount(statTotal, data.stats.total);
                animateCount(statPending, data.stats.pending);
                
                if (role === 'patient') {
                    animateCount(statProgress, data.stats.approved);
                    animateCount(statOverdue, data.stats.completed);
                } else {
                    animateCount(statProgress, data.stats.doctors);
                    animateCount(statOverdue, data.stats.treated);
                }
            }
        } catch (error) {
            console.error('Error fetching stats:', error);
        }
    }

    // --- Tab Controllers (For Admin Dashboard) ---
    if (role === 'admin' || role === 'doctor') {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetTab = btn.dataset.tab;

                tabBtns.forEach(b => b.classList.remove('active'));
                tabPanes.forEach(p => p.classList.remove('active'));

                btn.classList.add('active');
                document.getElementById(targetTab).classList.add('active');
                
                // Refresh data based on active tab
                if (targetTab === 'appointments-tab') {
                    fetchAppointments();
                } else if (targetTab === 'doctors-tab') {
                    fetchDoctorsRoster();
                }
            });
        });
    }

    // --- Modal Management (For Admin Doctor Setup) ---
    const docModal = document.getElementById('add-doctor-modal');
    const openDocModalBtn = document.getElementById('open-doctor-modal-btn');
    const closeDocModalBtn = document.getElementById('close-doctor-modal-btn');
    const cancelDoctorBtn = document.getElementById('cancel-doctor-btn');
    const addDoctorForm = document.getElementById('add-doctor-form');

    function openModal(modal) {
        if (modal) modal.classList.add('open');
    }

    function closeModal(modal) {
        if (modal) modal.classList.remove('open');
    }

    if (openDocModalBtn) {
        openDocModalBtn.addEventListener('click', () => openModal(docModal));
    }
    if (closeDocModalBtn) {
        closeDocModalBtn.addEventListener('click', () => closeModal(docModal));
    }
    if (cancelDoctorBtn) {
        cancelDoctorBtn.addEventListener('click', () => closeModal(docModal));
    }
    window.addEventListener('click', (e) => {
        if (e.target === docModal) closeModal(docModal);
    });

    // --- PATIENT INTERACTIVE BOOKING WORKFLOW ---
    if (role === 'patient') {
        const specialtySelect = document.getElementById('booking-specialty');
        const doctorSelect = document.getElementById('booking-doctor');
        const scheduleHint = document.getElementById('doc-schedule-hint');
        const bookForm = document.getElementById('book-appointment-form');

        // Limit booking date to today and future dates
        const dateInput = document.getElementById('booking-date');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
        }

        // Fetch doctors and extract distinct specialties
        async function loadBookingOptions() {
            try {
                const response = await fetch('api.php?action=get_doctors');
                const data = await response.json();

                if (data.success) {
                    doctors = data.doctors;
                    
                    // Group unique specialties
                    const specialties = [...new Set(doctors.map(d => d.specialty))];
                    specialties.forEach(spec => {
                        const opt = document.createElement('option');
                        opt.value = spec;
                        opt.textContent = spec;
                        specialtySelect.appendChild(opt);
                    });
                }
            } catch (error) {
                console.error('Error loading doctors list:', error);
            }
        }

        // Dropdown Cascade specialty -> doctor
        specialtySelect.addEventListener('change', () => {
            const selectedSpecialty = specialtySelect.value;
            
            // Clear current doctors
            doctorSelect.innerHTML = '<option value="" disabled selected>Choose a doctor...</option>';
            doctorSelect.disabled = true;
            scheduleHint.textContent = '';

            const filteredDocs = doctors.filter(d => d.specialty === selectedSpecialty);
            filteredDocs.forEach(doc => {
                const opt = document.createElement('option');
                opt.value = doc.id;
                opt.textContent = doc.name;
                doctorSelect.appendChild(opt);
            });

            if (filteredDocs.length > 0) {
                doctorSelect.disabled = false;
            }
        });

        // Show doctor schedule hint
        doctorSelect.addEventListener('change', () => {
            const selectedDocId = parseInt(doctorSelect.value);
            const doc = doctors.find(d => d.id === selectedDocId);
            if (doc) {
                scheduleHint.textContent = `Schedule: ${doc.schedule} (Contact: ${doc.phone})`;
            }
        });

        // Booking Submit
        bookForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData();
            formData.append('doctor_id', doctorSelect.value);
            formData.append('appointment_date', document.getElementById('booking-date').value);
            formData.append('time_slot', document.getElementById('booking-time').value);
            formData.append('symptoms_description', document.getElementById('booking-symptoms').value);

            try {
                const response = await fetch('api.php?action=book_appointment', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    alert(data.message);
                    bookForm.reset();
                    specialtySelect.value = '';
                    doctorSelect.innerHTML = '<option value="" disabled selected>Choose a doctor...</option>';
                    doctorSelect.disabled = true;
                    scheduleHint.textContent = '';
                    
                    fetchAppointments();
                    fetchStats();
                } else {
                    alert('Booking failed: ' + data.message);
                }
            } catch (error) {
                console.error('Error booking appointment:', error);
                alert('An error occurred during submission.');
            }
        });

        loadBookingOptions();
    }

    // --- APPOINTMENTS FETCH & RENDER (FOR BOTH PATIENT & ADMIN) ---
    const appointmentsList = document.getElementById(role === 'patient' ? 'appointments-list' : 'admin-appointments-list');
    const appointmentsCount = document.getElementById(role === 'patient' ? 'appointments-count-badge' : 'admin-appointments-count-badge');

    async function fetchAppointments() {
        if (!appointmentsList) return;

        try {
            const response = await fetch('api.php?action=get_appointments');
            const data = await response.json();

            if (data.success) {
                appointments = data.appointments;
                renderAppointments();
            }
        } catch (error) {
            console.error('Error fetching appointments:', error);
            appointmentsList.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">⚠️</div>
                    <h3>Error Loading Appointments</h3>
                    <p>Could not connect to database services.</p>
                </div>
            `;
        }
    }

    function renderAppointments() {
        if (!appointmentsList) return;

        if (appointmentsCount) {
            appointmentsCount.textContent = `${appointments.length} record${appointments.length === 1 ? '' : 's'}`;
        }

        if (appointments.length === 0) {
            appointmentsList.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🩺</div>
                    <h3>No consultations found</h3>
                    <p>${role === 'patient' ? 'Schedule your first consultation on the left form.' : 'No patient bookings recorded yet.'}</p>
                </div>
            `;
            return;
        }

        appointmentsList.innerHTML = '';

        appointments.forEach(app => {
            const card = document.createElement('div');
            card.className = `glass-card appointment-card`;
            card.dataset.id = app.id;

            // Details formatting
            const dateObj = new Date(app.appointment_date);
            const formattedDate = dateObj.toLocaleDateString(undefined, {weekday: 'short', month: 'short', day: 'numeric', year: 'numeric'});

            const symptomsHtml = app.symptoms_description 
                ? `<div class="appointment-symptoms"><strong>Notes/Symptoms:</strong> "${escapeHtml(app.symptoms_description)}"</div>`
                : '';

            // User meta header details based on view role
            let headerMeta = '';
            if (role === 'patient') {
                headerMeta = `
                    <div>
                        <h4 class="appointment-title">${escapeHtml(app.doctor_name)}</h4>
                        <div class="appointment-doctor-name">Specialty: ${escapeHtml(app.doctor_specialty)}</div>
                    </div>
                `;
            } else {
                headerMeta = `
                    <div>
                        <h4 class="appointment-title">Patient: ${escapeHtml(app.patient_name)}</h4>
                        <div class="appointment-doctor-name">Doctor: ${escapeHtml(app.doctor_name)} (${escapeHtml(app.doctor_specialty)})</div>
                    </div>
                `;
            }

            // Quick actions for cancel / approve / complete
            let actionsHtml = '';
            if (role === 'patient') {
                if (app.status === 'pending' || app.status === 'approved') {
                    actionsHtml = `
                        <div class="admin-actions">
                            <button class="btn btn-outline btn-small cancel-btn">Cancel Visit</button>
                        </div>
                    `;
                }
            } else {
                // Admin Actions
                let approveBtn = app.status === 'pending' 
                    ? `<button class="btn btn-primary btn-small approve-btn">Approve</button>` 
                    : '';
                let completeBtn = (app.status === 'approved' || app.status === 'pending') 
                    ? `<button class="btn btn-outline btn-small complete-btn" style="border-color: var(--success); color: var(--success);">Mark Complete</button>` 
                    : '';
                let cancelBtn = (app.status === 'pending' || app.status === 'approved') 
                    ? `<button class="btn btn-outline btn-small admin-cancel-btn">Cancel</button>` 
                    : '';

                if (approveBtn || completeBtn || cancelBtn) {
                    actionsHtml = `
                        <div class="admin-actions">
                            ${approveBtn}
                            ${completeBtn}
                            ${cancelBtn}
                        </div>
                    `;
                }
            }

            card.innerHTML = `
                <div class="appointment-card-header">
                    ${headerMeta}
                    <span class="status-badge status-${app.status}">${app.status}</span>
                </div>
                
                <div class="appointment-details">
                    <div><strong>Scheduled Session:</strong> <span class="appointment-date-slot">${formattedDate} at ${app.time_slot}</span></div>
                    ${symptomsHtml}
                </div>
                
                ${actionsHtml}
            `;

            // Event Listeners for actions
            if (role === 'patient') {
                const cancelBtn = card.querySelector('.cancel-btn');
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', () => updateAppointmentStatus(app.id, 'cancelled', card));
                }
            } else {
                const approveBtn = card.querySelector('.approve-btn');
                const completeBtn = card.querySelector('.complete-btn');
                const cancelBtn = card.querySelector('.admin-cancel-btn');

                if (approveBtn) {
                    approveBtn.addEventListener('click', () => updateAppointmentStatus(app.id, 'approved'));
                }
                if (completeBtn) {
                    completeBtn.addEventListener('click', () => updateAppointmentStatus(app.id, 'completed'));
                }
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', () => updateAppointmentStatus(app.id, 'cancelled'));
                }
            }

            appointmentsList.appendChild(card);
        });
    }

    async function updateAppointmentStatus(id, status, cardElement = null) {
        let confirmMsg = `Are you sure you want to change status to "${status}"?`;
        if (status === 'cancelled') {
            confirmMsg = `Are you sure you want to cancel this appointment?`;
        }

        if (confirm(confirmMsg)) {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);

            try {
                if (cardElement && status === 'cancelled') {
                    cardElement.style.transition = 'opacity 0.3s, transform 0.3s';
                    cardElement.style.opacity = '0';
                    cardElement.style.transform = 'scale(0.9)';
                }

                const response = await fetch('api.php?action=update_appointment', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    setTimeout(() => {
                        fetchAppointments();
                        fetchStats();
                    }, cardElement ? 300 : 0);
                } else {
                    if (cardElement) {
                        cardElement.style.opacity = '1';
                        cardElement.style.transform = 'scale(1)';
                    }
                    alert('Action failed: ' + data.message);
                }
            } catch (error) {
                console.error(error);
                if (cardElement) {
                    cardElement.style.opacity = '1';
                    cardElement.style.transform = 'scale(1)';
                }
                alert('Network connection error.');
            }
        }
    }

    // --- DOCTORS ROSTER TABLE MANAGEMENT (ADMIN ONLY) ---
    const rosterBody = document.getElementById('doctors-roster-body');

    async function fetchDoctorsRoster() {
        if (!rosterBody) return;

        try {
            const response = await fetch('api.php?action=get_doctors');
            const data = await response.json();

            if (data.success) {
                renderDoctorsRoster(data.doctors);
            }
        } catch (error) {
            console.error(error);
        }
    }

    function renderDoctorsRoster(docsList) {
        if (!rosterBody) return;

        if (docsList.length === 0) {
            rosterBody.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align: center; color: var(--text-muted);">
                        No doctors currently registered in roster.
                    </td>
                </tr>
            `;
            return;
        }

        rosterBody.innerHTML = '';
        docsList.forEach(doc => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="roster-name">${escapeHtml(doc.name)}</span></td>
                <td><span class="roster-specialty">${escapeHtml(doc.specialty)}</span></td>
                <td><span class="roster-schedule">${escapeHtml(doc.schedule)}</span></td>
                <td>
                    <div style="font-size: 13px;">📞 ${escapeHtml(doc.phone)}</div>
                    <div style="font-size: 13px; color: var(--text-muted);">✉️ ${escapeHtml(doc.email)}</div>
                </td>
                <td>
                    <button class="btn btn-outline btn-small delete-doc-btn" style="border-color: var(--danger); color: var(--danger);">Remove</button>
                </td>
            `;

            tr.querySelector('.delete-doc-btn').addEventListener('click', () => {
                removeDoctor(doc.id, tr);
            });

            rosterBody.appendChild(tr);
        });
    }

    async function removeDoctor(id, rowElement) {
        if (confirm('Are you sure you want to remove this doctor from active clinic rosters? All associated patient appointments will also be removed.')) {
            const formData = new FormData();
            formData.append('id', id);

            try {
                rowElement.style.opacity = '0.5';
                const response = await fetch('api.php?action=delete_doctor', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    rowElement.remove();
                    fetchDoctorsRoster();
                    fetchStats();
                } else {
                    rowElement.style.opacity = '1';
                    alert('Failed to remove doctor: ' + data.message);
                }
            } catch (error) {
                rowElement.style.opacity = '1';
                console.error(error);
                alert('Connection error.');
            }
        }
    }

    // Add Doctor Form Submit (Admin)
    if (addDoctorForm) {
        addDoctorForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData();
            formData.append('name', document.getElementById('doc-name').value);
            formData.append('specialty', document.getElementById('doc-specialty').value);
            formData.append('email', document.getElementById('doc-email').value);
            formData.append('phone', document.getElementById('doc-phone').value);
            formData.append('schedule', document.getElementById('doc-schedule').value);

            try {
                const response = await fetch('api.php?action=add_doctor', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    closeModal(docModal);
                    addDoctorForm.reset();
                    
                    fetchDoctorsRoster();
                    fetchStats();
                } else {
                    alert('Failed to add doctor: ' + data.message);
                }
            } catch (error) {
                console.error(error);
                alert('Connection error.');
            }
        });
    }

    // Escape helper
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // --- Page Load Execution ---
    fetchStats();
    fetchAppointments();
    if (role === 'admin' || role === 'doctor') {
        fetchDoctorsRoster();
    }
});
