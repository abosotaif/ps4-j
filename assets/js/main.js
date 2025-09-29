// Global Variables
let activeSessions = [];
let settings = {};

// DOM Elements
const navItems = document.querySelectorAll('.nav-item');
const contentSections = document.querySelectorAll('.content-section');
const sessionModal = document.getElementById('sessionModal');
const extendModal = document.getElementById('extendModal');
const closeSessionModal = document.getElementById('closeSessionModal');
const closeExtendModal = document.getElementById('closeExtendModal');
const cancelSession = document.getElementById('cancelSession');
const cancelExtend = document.getElementById('cancelExtend');
const sessionForm = document.getElementById('sessionForm');
const extendForm = document.getElementById('extendForm');
const timeModeRadios = document.querySelectorAll('input[name="timeMode"]');
const durationGroup = document.getElementById('durationGroup');
const adminLoginForm = document.getElementById('adminLoginForm');
const adminPanel = document.getElementById('adminPanel');
const themeToggle = document.getElementById('themeToggle');
const generateReportBtn = document.getElementById('generateReportBtn');

// Initialize App
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    startTimeTracking();
});

// Initialize App
function initializeApp() {
    // Load settings and active sessions from global variables
    if (typeof window.settings !== 'undefined') {
        settings = window.settings;
    }
    if (typeof window.activeSessions !== 'undefined') {
        activeSessions = window.activeSessions;
    }
    
    // Update time mode visibility
    updateTimeModeVisibility();
    
    // Update prices in form
    updatePrices();
}

// Setup Event Listeners
function setupEventListeners() {
    // Navigation
    navItems.forEach(item => {
        item.addEventListener('click', () => {
            const section = item.dataset.section;
            switchSection(section);
        });
    });
    
    // Session Modal
    closeSessionModal.addEventListener('click', closeSessionModalFunc);
    cancelSession.addEventListener('click', closeSessionModalFunc);
    sessionModal.addEventListener('click', (e) => {
        if (e.target === sessionModal) {
            closeSessionModalFunc();
        }
    });
    
    // Extend Modal
    closeExtendModal.addEventListener('click', closeExtendModalFunc);
    cancelExtend.addEventListener('click', closeExtendModalFunc);
    extendModal.addEventListener('click', (e) => {
        if (e.target === extendModal) {
            closeExtendModalFunc();
        }
    });
    
    // Time Mode Change
    timeModeRadios.forEach(radio => {
        radio.addEventListener('change', updateTimeModeVisibility);
    });
    
    // Session Form
    sessionForm.addEventListener('submit', handleSessionSubmit);
    
    // Extend Form
    extendForm.addEventListener('submit', handleExtendSubmit);
    
    // Admin Login
    adminLoginForm.addEventListener('submit', handleAdminLogin);
    
    // Theme Toggle
    themeToggle.addEventListener('click', toggleTheme);
    
    // Generate Report
    generateReportBtn.addEventListener('click', generateReport);
    
    // Start Session Buttons
    document.addEventListener('click', (e) => {
        if (e.target.closest('.btn-start-session')) {
            const deviceId = e.target.closest('.btn-start-session').dataset.deviceId;
            openSessionModal(deviceId);
        }
    });
    
    // Stop Session Buttons
    document.addEventListener('click', (e) => {
        if (e.target.closest('.btn-stop-session')) {
            const sessionId = e.target.closest('.btn-stop-session').dataset.sessionId;
            stopSession(sessionId);
        }
    });
    
    // Extend Session Buttons
    document.addEventListener('click', (e) => {
        if (e.target.closest('.btn-extend-session')) {
            const sessionId = e.target.closest('.btn-extend-session').dataset.sessionId;
            openExtendModal(sessionId);
        }
    });
    
    // Close modals with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (sessionModal.classList.contains('show')) {
                closeSessionModalFunc();
            }
            if (extendModal.classList.contains('show')) {
                closeExtendModalFunc();
            }
        }
    });
}

// Navigation Functions
function switchSection(sectionName) {
    // Update navigation
    navItems.forEach(item => {
        item.classList.remove('active');
        if (item.dataset.section === sectionName) {
            item.classList.add('active');
        }
    });
    
    // Update content sections
    contentSections.forEach(section => {
        section.classList.remove('active');
        if (section.id === sectionName + 'Section') {
            section.classList.add('active');
        }
    });
}

// Session Modal Functions
function openSessionModal(deviceId) {
    document.getElementById('deviceId').value = deviceId;
    sessionModal.classList.add('show');
}

function closeSessionModalFunc() {
    sessionModal.classList.remove('show');
    sessionForm.reset();
    updateTimeModeVisibility();
}

function updateTimeModeVisibility() {
    const limitedRadio = document.querySelector('input[name="timeMode"][value="limited"]');
    if (limitedRadio && limitedRadio.checked) {
        durationGroup.style.display = 'block';
    } else {
        durationGroup.style.display = 'none';
    }
}

function updatePrices() {
    const couplePrice = settings.couple_price || 50;
    const quadPrice = settings.quad_price || 80;
    
    const coupleLabel = document.querySelector('input[name="playMode"][value="couple"]').nextElementSibling.nextElementSibling;
    const quadLabel = document.querySelector('input[name="playMode"][value="quad"]').nextElementSibling.nextElementSibling;
    
    coupleLabel.textContent = `زوجي - ${parseFloat(couplePrice).toFixed(2)} ريال`;
    quadLabel.textContent = `رباعي - ${parseFloat(quadPrice).toFixed(2)} ريال`;
}

// Session Form Submit
function handleSessionSubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(sessionForm);
    const deviceId = formData.get('deviceId');
    const playMode = formData.get('playMode');
    const timeMode = formData.get('timeMode');
    const duration = formData.get('duration');
    
    // Calculate price
    const price = playMode === 'couple' ? settings.couple_price : settings.quad_price;
    
    // Prepare data
    const sessionData = {
        device_id: deviceId,
        play_mode: playMode,
        time_mode: timeMode,
        duration_minutes: timeMode === 'limited' ? parseInt(duration) : null,
        price: price
    };
    
    // Send request
    fetch('api/start_session.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(sessionData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم بدء الجلسة بنجاح!', 'success');
            closeSessionModalFunc();
            location.reload(); // Refresh to show updated data
        } else {
            showToast(data.message || 'حدث خطأ في بدء الجلسة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال', 'error');
    });
}

// Extend Modal Functions
function openExtendModal(sessionId) {
    document.getElementById('extendSessionId').value = sessionId;
    extendModal.classList.add('show');
}

function closeExtendModalFunc() {
    extendModal.classList.remove('show');
    extendForm.reset();
}

function handleExtendSubmit(e) {
    e.preventDefault();
    
    const formData = new FormData(extendForm);
    const sessionId = formData.get('sessionId');
    const extendDuration = parseInt(formData.get('extendDuration'));
    
    // Send request
    fetch('api/extend_session.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            session_id: sessionId,
            extend_duration: extendDuration
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم تمديد الوقت بنجاح!', 'success');
            closeExtendModalFunc();
            location.reload(); // Refresh to show updated data
        } else {
            showToast(data.message || 'حدث خطأ في تمديد الوقت', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال', 'error');
    });
}

// Stop Session
function stopSession(sessionId) {
    if (confirm('هل أنت متأكد من إيقاف هذه الجلسة؟')) {
        fetch('api/stop_session.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ session_id: sessionId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('تم إيقاف الجلسة بنجاح!', 'success');
                location.reload(); // Refresh to show updated data
            } else {
                showToast(data.message || 'حدث خطأ في إيقاف الجلسة', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('حدث خطأ في الاتصال', 'error');
        });
    }
}

// Admin Functions
function handleAdminLogin(e) {
    e.preventDefault();
    
    const formData = new FormData(adminLoginForm);
    const adminPassword = formData.get('adminPassword');
    
    fetch('api/admin_login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ admin_password: adminPassword })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم الدخول للإدارة بنجاح!', 'success');
            loadAdminPanel();
        } else {
            showToast(data.message || 'كلمة المرور غير صحيحة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال', 'error');
    });
}

function loadAdminPanel() {
    fetch('api/get_admin_panel.php')
    .then(response => response.text())
    .then(html => {
        adminPanel.innerHTML = html;
        adminPanel.classList.remove('hidden');
        setupAdminEventListeners();
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في تحميل لوحة الإدارة', 'error');
    });
}

function setupAdminEventListeners() {
    // Price update form
    const priceForm = document.getElementById('priceForm');
    if (priceForm) {
        priceForm.addEventListener('submit', handlePriceUpdate);
    }
    
    // Device management
    const addDeviceForm = document.getElementById('addDeviceForm');
    if (addDeviceForm) {
        addDeviceForm.addEventListener('submit', handleAddDevice);
    }
    
    // Delete device buttons
    document.addEventListener('click', (e) => {
        if (e.target.closest('.btn-delete-device')) {
            const deviceId = e.target.closest('.btn-delete-device').dataset.deviceId;
            deleteDevice(deviceId);
        }
    });
    
    // Set maintenance buttons
    document.addEventListener('click', (e) => {
        if (e.target.closest('.btn-set-maintenance')) {
            const deviceId = e.target.closest('.btn-set-maintenance').dataset.deviceId;
            setDeviceMaintenance(deviceId);
        }
    });
    
    // Clear reports button
    const clearReportsBtn = document.getElementById('clearReportsBtn');
    if (clearReportsBtn) {
        clearReportsBtn.addEventListener('click', clearReports);
    }
}

function handlePriceUpdate(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const couplePrice = formData.get('couple_price');
    const quadPrice = formData.get('quad_price');
    
    fetch('api/update_prices.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            couple_price: couplePrice,
            quad_price: quadPrice
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم تحديث الأسعار بنجاح!', 'success');
            settings.couple_price = couplePrice;
            settings.quad_price = quadPrice;
            updatePrices();
        } else {
            showToast(data.message || 'حدث خطأ في تحديث الأسعار', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال', 'error');
    });
}

function handleAddDevice(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const deviceName = formData.get('device_name');
    
    fetch('api/add_device.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ device_name: deviceName })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم إضافة الجهاز بنجاح!', 'success');
            loadAdminPanel(); // Reload admin panel
        } else {
            showToast(data.message || 'حدث خطأ في إضافة الجهاز', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال', 'error');
    });
}

function deleteDevice(deviceId) {
    if (confirm('هل أنت متأكد من حذف هذا الجهاز؟')) {
        fetch('api/delete_device.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ device_id: deviceId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('تم حذف الجهاز بنجاح!', 'success');
                loadAdminPanel(); // Reload admin panel
            } else {
                showToast(data.message || 'حدث خطأ في حذف الجهاز', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('حدث خطأ في الاتصال', 'error');
        });
    }
}

function setDeviceMaintenance(deviceId) {
    if (confirm('هل تريد وضع هذا الجهاز تحت الصيانة؟')) {
        fetch('api/set_maintenance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ device_id: deviceId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('تم وضع الجهاز تحت الصيانة!', 'success');
                loadAdminPanel(); // Reload admin panel
            } else {
                showToast(data.message || 'حدث خطأ في تحديث حالة الجهاز', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('حدث خطأ في الاتصال', 'error');
        });
    }
}

function clearReports() {
    if (confirm('هل أنت متأكد من حذف جميع التقارير؟ هذا الإجراء لا يمكن التراجع عنه.')) {
        if (confirm('تأكيد نهائي: هل تريد حذف جميع التقارير؟')) {
            fetch('api/clear_reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('تم حذف جميع التقارير بنجاح!', 'success');
                } else {
                    showToast(data.message || 'حدث خطأ في حذف التقارير', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('حدث خطأ في الاتصال', 'error');
            });
        }
    }
}

// Theme Functions
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    
    // Update theme icon
    const icon = themeToggle.querySelector('i');
    icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    
    // Save theme preference
    fetch('api/update_theme.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ theme: newTheme })
    })
    .catch(error => console.error('Error saving theme:', error));
}

// Report Functions
function generateReport() {
    const reportType = prompt('اختر نوع التقرير:\n1 - PDF\n2 - HTML\n\nأدخل الرقم (1 أو 2):');
    
    if (reportType === '1') {
        window.open('api/generate_report.php?type=pdf', '_blank');
    } else if (reportType === '2') {
        window.open('api/generate_report.php?type=html', '_blank');
    }
}

// Time Tracking
function startTimeTracking() {
    // Update time remaining for limited sessions every minute
    setInterval(updateTimeRemaining, 60000);
    updateTimeRemaining(); // Initial update
}

function updateTimeRemaining() {
    const timeElements = document.querySelectorAll('[id^="time-"]');
    
    timeElements.forEach(element => {
        const sessionId = element.id.replace('time-', '');
        const session = activeSessions.find(s => s.id == sessionId);
        
        if (session && session.time_mode === 'limited' && session.duration_minutes) {
            const startTime = new Date(session.start_time);
            const endTime = new Date(startTime.getTime() + (session.duration_minutes * 60000));
            const now = new Date();
            const remaining = endTime - now;
            
            if (remaining > 0) {
                const minutes = Math.floor(remaining / 60000);
                const seconds = Math.floor((remaining % 60000) / 1000);
                element.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            } else {
                element.textContent = 'انتهى الوقت';
                // Show notification for time up
                showTimeUpNotification(sessionId);
            }
        }
    });
}

function showTimeUpNotification(sessionId) {
    const session = activeSessions.find(s => s.id == sessionId);
    if (session) {
        const action = confirm(`انتهى وقت الجلسة على ${session.device_name}!\n\nاختر الإجراء:\nموافق - إيقاف الجلسة\nإلغاء - تمديد الوقت`);
        
        if (action) {
            stopSession(sessionId);
        } else {
            openExtendModal(sessionId);
        }
    }
}

// Toast Notifications
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container');
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icon = getToastIcon(type);
    toast.innerHTML = `
        <i class="${icon}"></i>
        <span>${message}</span>
    `;
    
    toastContainer.appendChild(toast);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 5000);
}

function getToastIcon(type) {
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle',
        info: 'fas fa-info-circle'
    };
    return icons[type] || icons.info;
}
