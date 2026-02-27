// Global Variables
let electionData = {};
let userVotes = {};

// Document Ready
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    loadElectionData();
    startCountdown();
});

// Initialize Application
function initializeApp() {
    // Check if user is logged in
    checkAuthStatus();
    
    // Load animations
    animateElements();
    
    // Setup form validation
    setupFormValidation();
}

// Check Authentication Status
function checkAuthStatus() {
    const token = localStorage.getItem('auth_token');
    const userType = localStorage.getItem('user_type');
    
    if (token) {
        updateUIForAuthenticatedUser(userType);
    }
}

// Update UI for Authenticated User
function updateUIForAuthenticatedUser(userType) {
    const loginBtn = document.querySelector('.login-btn');
    const registerBtn = document.querySelector('.register-btn');
    
    if (loginBtn && registerBtn) {
        loginBtn.style.display = 'none';
        registerBtn.style.display = 'none';
        
        // Add logout button
        const nav = document.querySelector('nav ul');
        if (nav) {
            const logoutLi = document.createElement('li');
            logoutLi.innerHTML = '<a href="#" onclick="logout()">Logout</a>';
            nav.appendChild(logoutLi);
        }
    }
}

// Logout Function
function logout() {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user_type');
    localStorage.removeItem('user_data');
    
    showToast('Logged out successfully', 'success');
    
    setTimeout(() => {
        window.location.href = 'index.html';
    }, 1500);
}

// Load Election Data
function loadElectionData() {
    fetch('api/get-election-data.php')
        .then(response => response.json())
        .then(data => {
            electionData = data;
            updateElectionUI();
        })
        .catch(error => {
            console.error('Error loading election data:', error);
            showToast('Failed to load election data', 'error');
        });
}

// Update Election UI
function updateElectionUI() {
    // Update election title
    const titleElement = document.querySelector('.election-title');
    if (titleElement) {
        titleElement.textContent = electionData.title || 'Election 2026';
    }
    
    // Update countdown
    if (electionData.end_date) {
        startCountdown(electionData.end_date);
    }
}

// Countdown Timer
function startCountdown(endDate) {
    const countdownElements = {
        days: document.getElementById('days'),
        hours: document.getElementById('hours'),
        minutes: document.getElementById('minutes'),
        seconds: document.getElementById('seconds')
    };
    
    if (!countdownElements.days) return;
    
    const targetDate = endDate ? new Date(endDate) : new Date('2026-03-05T17:00:00');
    
    function updateCountdown() {
        const now = new Date().getTime();
        const distance = targetDate - now;
        
        if (distance < 0) {
            // Election ended
            countdownElements.days.textContent = '0';
            countdownElements.hours.textContent = '0';
            countdownElements.minutes.textContent = '0';
            countdownElements.seconds.textContent = '0';
            
            showToast('Election has ended!', 'info');
            return;
        }
        
        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        countdownElements.days.textContent = days;
        countdownElements.hours.textContent = hours;
        countdownElements.minutes.textContent = minutes;
        countdownElements.seconds.textContent = seconds;
    }
    
    updateCountdown();
    setInterval(updateCountdown, 1000);
}

// Animate Elements on Scroll
function animateElements() {
    const elements = document.querySelectorAll('.animate-on-scroll');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
                entry.target.style.animation = 'fadeIn 1s ease';
            }
        });
    });
    
    elements.forEach(element => observer.observe(element));
}

// Form Validation
function setupFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm(this)) {
                submitForm(this);
            }
        });
    });
}

// Validate Form
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            isValid = false;
            showInputError(input, 'This field is required');
        } else {
            clearInputError(input);
        }
        
        // Email validation
        if (input.type === 'email' && input.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(input.value)) {
                isValid = false;
                showInputError(input, 'Please enter a valid email');
            }
        }
        
        // Student ID validation
        if (input.name === 'student_id' && input.value) {
            const idRegex = /^[A-Z0-9]+$/;
            if (!idRegex.test(input.value)) {
                isValid = false;
                showInputError(input, 'Student ID should contain only letters and numbers');
            }
        }
    });
    
    return isValid;
}

// Show Input Error
function showInputError(input, message) {
    const formGroup = input.closest('.form-group');
    const existingError = formGroup.querySelector('.error-message');
    
    if (existingError) {
        existingError.textContent = message;
    } else {
        const error = document.createElement('div');
        error.className = 'error-message';
        error.style.color = '#dc3545';
        error.style.fontSize = '0.85rem';
        error.style.marginTop = '0.25rem';
        error.textContent = message;
        formGroup.appendChild(error);
    }
    
    input.style.borderColor = '#dc3545';
}

// Clear Input Error
function clearInputError(input) {
    const formGroup = input.closest('.form-group');
    const error = formGroup.querySelector('.error-message');
    
    if (error) {
        error.remove();
    }
    
    input.style.borderColor = '#e0e0e0';
}

// Submit Form via AJAX
function submitForm(form) {
    const formData = new FormData(form);
    const url = form.getAttribute('action') || window.location.href;
    
    showLoading();
    
    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showToast(data.message || 'Form submitted successfully', 'success');
            
            // Redirect if specified
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            }
        } else {
            showToast(data.message || 'An error occurred', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

// Voting Functions
function selectCandidate(positionId, candidateId) {
    const cards = document.querySelectorAll(`.candidate-card[data-position="${positionId}"]`);
    
    cards.forEach(card => {
        card.classList.remove('selected');
    });
    
    const selectedCard = document.querySelector(`.candidate-card[data-candidate="${candidateId}"]`);
    if (selectedCard) {
        selectedCard.classList.add('selected');
    }
    
    userVotes[positionId] = candidateId;
    
    // Enable submit button if all positions have votes
    checkVoteCompletion();
}

function checkVoteCompletion() {
    const positions = document.querySelectorAll('.position-section');
    const submitBtn = document.getElementById('submit-vote');
    
    if (submitBtn) {
        if (Object.keys(userVotes).length === positions.length) {
            submitBtn.disabled = false;
            submitBtn.classList.add('btn-primary');
        } else {
            submitBtn.disabled = true;
            submitBtn.classList.remove('btn-primary');
        }
    }
}

function submitVote() {
    if (Object.keys(userVotes).length === 0) {
        showToast('Please select candidates for all positions', 'error');
        return;
    }
    
    if (!confirm('Are you sure you want to submit your vote? You cannot change it later.')) {
        return;
    }
    
    showLoading();
    
    fetch('api/submit-vote.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            votes: userVotes,
            token: localStorage.getItem('auth_token')
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showToast('Vote submitted successfully!', 'success');
            
            setTimeout(() => {
                window.location.href = 'results.html';
            }, 2000);
        } else {
            showToast(data.message || 'Failed to submit vote', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
    });
}

// Results Functions
function loadResults() {
    fetch('api/get-results.php')
        .then(response => response.json())
        .then(data => {
            displayResults(data);
        })
        .catch(error => {
            console.error('Error loading results:', error);
            showToast('Failed to load results', 'error');
        });
}

function displayResults(results) {
    const container = document.getElementById('results-container');
    if (!container) return;
    
    let html = '';
    
    results.forEach(position => {
        html += `
            <div class="result-item">
                <h3 class="result-position">${position.name}</h3>
                ${position.candidates.map(candidate => `
                    <div class="result-bar">
                        <div class="result-progress" style="width: ${candidate.percentage}%">
                            ${candidate.name}: ${candidate.votes} votes (${candidate.percentage}%)
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    });
    
    container.innerHTML = html;
    
    // Create charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        createResultCharts(results);
    }
}

function createResultCharts(results) {
    results.forEach((position, index) => {
        const ctx = document.getElementById(`chart-${index}`);
        if (!ctx) return;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: position.candidates.map(c => c.name),
                datasets: [{
                    label: 'Votes',
                    data: position.candidates.map(c => c.votes),
                    backgroundColor: 'rgba(0, 100, 0, 0.7)',
                    borderColor: 'rgba(255, 215, 0, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">
            ${getToastIcon(type)}
        </div>
        <div class="toast-message">${message}</div>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 5000);
}

function getToastIcon(type) {
    switch(type) {
        case 'success':
            return '✓';
        case 'error':
            return '✗';
        case 'warning':
            return '⚠';
        default:
            return 'ℹ';
    }
}

// Loading Indicator
function showLoading() {
    const loader = document.createElement('div');
    loader.className = 'loading-overlay';
    loader.innerHTML = `
        <div class="spinner"></div>
        <p>Loading...</p>
    `;
    loader.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    `;
    
    document.body.appendChild(loader);
}

function hideLoading() {
    const loader = document.querySelector('.loading-overlay');
    if (loader) {
        loader.remove();
    }
}

// Search and Filter Functions
function searchCandidates(searchTerm) {
    const cards = document.querySelectorAll('.candidate-card');
    
    cards.forEach(card => {
        const name = card.querySelector('.candidate-name').textContent.toLowerCase();
        const message = card.querySelector('.candidate-message').textContent.toLowerCase();
        
        if (name.includes(searchTerm.toLowerCase()) || message.includes(searchTerm.toLowerCase())) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Export Results
function exportResults() {
    const results = document.getElementById('results-container').innerHTML;
    const style = document.querySelector('style').innerHTML;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Election Results</title>
                <style>${style}</style>
            </head>
            <body>
                <div class="results-container">
                    ${results}
                </div>
            </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.print();
}

// Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+S to save/submit
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        const submitBtn = document.getElementById('submit-vote');
        if (submitBtn && !submitBtn.disabled) {
            submitVote();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        closeModals();
    }
});

function closeModals() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.style.display = 'none';
    });
}