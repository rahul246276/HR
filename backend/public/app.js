    // HR CRM - Main Application JS
const API_BASE = (() => {
    const path = window.location.pathname;
    const directory = path.substring(0, path.lastIndexOf('/') + 1);
    const protocol = window.location.protocol;
    const host = window.location.host;
    // Direct API files - no routing!
    return `${protocol}//${host}${directory}`;
})();

// API endpoint mapping - NO LEADING SLASH!
const API_ENDPOINTS = {
    'auth/login': 'login-api.php',
    'employees': 'employees-api.php',
    'attendance': 'attendance-api.php',
    'leaves': 'leaves-api.php',
    'jobs': 'jobs-api.php',
    'candidates': 'candidates-api.php',
    'applications': 'applications-api.php',
    'interviews': 'interviews-api.php',
    'offers': 'offers-api.php',
    'users': 'users-api.php',
    'roles': 'roles-api.php',
    'permissions': 'permissions-api.php',
    'payroll-items': 'payroll-api.php',
    'payroll-runs': 'payroll-runs-api.php',
    'reports/summary': 'reports-api.php',
    'reports': 'reports-api.php',
    'projects': 'projects-api.php',
    'dashboard': 'dashboard-api.php'
};

let session = null;

// Initialize session on load
session = (function() {
    const saved = localStorage.getItem('hr_session');
    if (!saved) return null;
    try {
        return JSON.parse(saved);
    } catch {
        return null;
    }
})();

// Session Management
function loadSession() {
    const saved = localStorage.getItem('hr_session');
    if (!saved) return null;
    try {
        const parsed = JSON.parse(saved);
        session = parsed; // Update global session
        return parsed;
    } catch {
        session = null;
        return null;
    }
}

function saveSession(data) {
    localStorage.setItem('hr_session', JSON.stringify(data));
    session = data;
}

function clearSession() {
    localStorage.removeItem('hr_session');
    session = null;
}

function checkAuth() {
    session = loadSession();
    if (!session || !session.access_token || !session.user) {
        clearSession();
        return false;
    }
    return true;
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        clearSession();
        window.location.href = 'login.html';
    }
}

// API Calls
async function apiCall(path, options = {}) {
    // Always reload session from localStorage before API call
    session = loadSession();
    
    if (!session || !session.access_token || !session.user) {
        console.error('No valid session for API call:', path);
        clearSession();
        window.location.replace('login.html');
        return null;
    }
    
    const headers = {
        'Authorization': `Bearer ${session.access_token}`,
        'Content-Type': 'application/json',
        ...options.headers
    };
    
    try {
        // Remove leading slash if present
        const cleanPath = path.startsWith('/') ? path.substring(1) : path;
        
        // Extract base path and ID if present (e.g., "users/123" -> "users", "123")
        const pathParts = cleanPath.split('/');
        const basePath = pathParts[0];
        const pathId = pathParts.length > 1 ? pathParts[1] : null;
        
        // Map API path to direct PHP file
        const endpoint = API_ENDPOINTS[basePath] || (basePath + '-api.php');
        let url = API_BASE + endpoint;
        
        // Append ID to URL if present (for DELETE, PUT requests)
        if (pathId && (options.method === 'DELETE' || options.method === 'PUT')) {
            url += '/' + pathId;
        }
        
        console.log('API Call:', { path, cleanPath, basePath, pathId, endpoint, url });
        
        const response = await fetch(url, {
            ...options,
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined
        });
        
        if (response.status === 401) {
            console.error('API returned 401 Unauthorized:', path);
            clearSession();
            window.location.replace('login.html');
            return null;
        }
        
        // Check if response is actually JSON before parsing
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('API returned non-JSON response:', text.substring(0, 200));
            throw new Error('Server returned invalid response. Please check if backend is configured correctly.');
        }
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.error || `HTTP ${response.status}`);
        }
        
        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// UI Helpers
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function showLoading(element) {
    if (typeof element === 'string') {
        element = document.getElementById(element);
    }
    if (element) {
        element.innerHTML = '<div class="loading"><div class="spinner"></div><p>Loading...</p></div>';
    }
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString();
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString();
}

function formatCurrency(amount, currency = 'USD') {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency
    }).format(amount || 0);
}

// Modal Helpers
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Form Helpers
function getFormData(formId) {
    const form = document.getElementById(formId);
    if (!form) return {};
    
    const formData = new FormData(form);
    const data = {};
    
    for (const [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    return data;
}

function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
    }
}

// Initialize user info in header
function initUserInfo() {
    if (!session || !session.user) return;
    
    const userEmail = document.getElementById('userEmail');
    const userAvatar = document.getElementById('userAvatar');
    
    if (userEmail) {
        userEmail.textContent = session.user.email;
    }
    
    if (userAvatar) {
        const initials = session.user.email.substring(0, 2).toUpperCase();
        userAvatar.textContent = initials;
    }
}

// Export for use in other scripts
window.HR = {
    checkAuth,
    logout,
    apiCall,
    showToast,
    showLoading,
    formatDate,
    formatDateTime,
    formatCurrency,
    openModal,
    closeModal,
    getFormData,
    resetForm,
    initUserInfo,
    session: () => session
};

