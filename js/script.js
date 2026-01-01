
// Global Variables
const API_BASE_URL = 'https://api.tvmaze.com';
let savedMovies = [];


// DOM Elements
const hamburgerBtn = document.getElementById('hamburgerBtn');
const mainNav = document.getElementById('mainNav');
const searchInput = document.getElementById('movieSearch');
const searchResults = document.getElementById('searchResults');
const resultsGrid = document.getElementById('resultsGrid');
const moviesGrid = document.getElementById('moviesGrid');
const contactForm = document.getElementById('contactForm');
const formSuccess = document.getElementById('formSuccess');


// Hamburger Menu Toggle
if (hamburgerBtn && mainNav) {
    hamburgerBtn.addEventListener('click', () => {
        hamburgerBtn.classList.toggle('active');
        mainNav.classList.toggle('active');
    });

    // Close menu when clicking nav links
    document.querySelectorAll('.nav-list a').forEach(link => {
        link.addEventListener('click', () => {
            hamburgerBtn.classList.remove('active');
            mainNav.classList.remove('active');
        });
    });

    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
        if (!hamburgerBtn.contains(e.target) && !mainNav.contains(e.target)) {
            hamburgerBtn.classList.remove('active');
            mainNav.classList.remove('active');
        }
    });
}


// Movie Search Functionality
let searchTimeout;

searchInput.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    const query = searchInput.value.trim();
    
    if (query.length > 2) {
        searchTimeout = setTimeout(() => searchMovies(), 500);
    } else if (query.length === 0) {
        searchResults.style.display = 'none';
    }
});

searchInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        clearTimeout(searchTimeout);
        searchMovies();
    }
});

async function searchMovies() {
    const query = searchInput.value.trim();
    
    if (query === '') {
        searchResults.style.display = 'none';
        return;
    }
    
    try {
        // Show loading state
        resultsGrid.innerHTML = '<div class="loading">Searching...</div>';
        searchResults.style.display = 'block';
        
        // Fetch data from TVMaze API
        const response = await fetch(`${API_BASE_URL}/search/shows?q=${encodeURIComponent(query)}`);
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        const data = await response.json();
        
        if (data.length === 0) {
            resultsGrid.innerHTML = '<p style="padding: 20px; text-align: center;">No results found. Try another search.</p>';
            return;
        }
        
        // Display results
        displaySearchResults(data);
        
    } catch (error) {
        console.error('Error fetching movies:', error);
        resultsGrid.innerHTML = '<p style="padding: 20px; text-align: center; color: red;">Error loading results. Please try again.</p>';
    }
}

function displaySearchResults(results) {
    resultsGrid.innerHTML = '';
    
    results.slice(0, 12).forEach(item => {
        const show = item.show;
        const movieCard = createMovieCard(show, true);
        resultsGrid.appendChild(movieCard);
    });
}


// Create Movie Card
function createMovieCard(movie, isSearchResult = false) {
    const card = document.createElement('div');
    card.className = 'movie-card';
    card.dataset.movieId = movie.id;
    
    // Get image or use placeholder
    const imageUrl = movie.image?.medium || movie.image?.original || 'https://via.placeholder.com/210x295?text=No+Image';
    
    // Get summary and remove HTML tags
    let summary = movie.summary ? movie.summary.replace(/<[^>]*>/g, '') : 'No description available.';
    if (summary.length > 150) {
        summary = summary.substring(0, 150) + '...';
    }
    
    // Escape quotes for onclick
    const escapedName = movie.name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
    const escapedImage = imageUrl.replace(/'/g, "\\'");
    const escapedSummary = summary.replace(/'/g, "\\'").replace(/"/g, '&quot;');
    
    card.innerHTML = `
        <img src="${imageUrl}" alt="${movie.name}" class="movie-image" onerror="this.src='https://via.placeholder.com/210x295?text=No+Image'">
        <div class="movie-content">
            <h3 class="movie-title">${movie.name}</h3>
            <p class="movie-description">${summary}</p>
        </div>
        ${isSearchResult ? 
            `<button class="add-btn" onclick="addToFavorites(${movie.id}, '${escapedName}', '${escapedImage}', '${escapedSummary}')">Add</button>` : 
            `<button class="remove-btn" onclick="removeFromFavorites(${movie.id})">×</button>`
        }
    `;
    
    return card;
}


// Add/Remove Movies from Favorites
function addToFavorites(id, name, image, description) {
    // Check if already added
    if (savedMovies.some(movie => movie.id === id)) {
        alert('This movie is already in your favorites!');
        return;
    }
    
    const movie = { id, name, image, description };
    savedMovies.push(movie);
    
    // Add to grid
    const movieCard = createMovieCard(movie, false);
    moviesGrid.appendChild(movieCard);
    
    // Save to localStorage
    localStorage.setItem('savedMovies', JSON.stringify(savedMovies));
    
    // Hide search results
    searchResults.style.display = 'none';
    searchInput.value = '';
    
    // Show success feedback
    showNotification(`"${name}" added to your favorites!`);
}

function removeFromFavorites(id) {
    if (confirm('Are you sure you want to remove this movie?')) {
        // Remove from array
        savedMovies = savedMovies.filter(movie => movie.id !== id);
        
        // Remove from DOM
        const card = document.querySelector(`[data-movie-id="${id}"]`);
        if (card && !card.querySelector('.add-btn')) {
            card.remove();
        }
        
        // Update localStorage
        localStorage.setItem('savedMovies', JSON.stringify(savedMovies));
        
        showNotification('Movie removed from favorites');
    }
}


// Notification System
function showNotification(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #F5A623;
        color: white;
        padding: 15px 25px;
        border-radius: 5px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}


// Load Saved Movies on Page Load
function loadSavedMovies() {
    const saved = localStorage.getItem('savedMovies');
    if (saved) {
        try {
            savedMovies = JSON.parse(saved);
            savedMovies.forEach(movie => {
                const movieCard = createMovieCard(movie, false);
                moviesGrid.appendChild(movieCard);
            });
        } catch (error) {
            console.error('Error loading saved movies:', error);
            localStorage.removeItem('savedMovies');
        }
    }
}


// Form Validation
const validators = {
    firstName: {
        required: true,
        minLength: 2,
        pattern: /^[a-zA-Z\s]+$/,
        errorMessages: {
            required: 'First name is required',
            minLength: 'First name must be at least 2 characters',
            pattern: 'First name can only contain letters'
        }
    },
    lastName: {
        required: true,
        minLength: 2,
        pattern: /^[a-zA-Z\s]+$/,
        errorMessages: {
            required: 'Last name is required',
            minLength: 'Last name must be at least 2 characters',
            pattern: 'Last name can only contain letters'
        }
    },
    email: {
        required: true,
        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        errorMessages: {
            required: 'Email is required',
            pattern: 'Please enter a valid email address'
        }
    },
    phone: {
        required: false,
        pattern: /^[\d\s\-\+\(\)]+$/,
        errorMessages: {
            pattern: 'Please enter a valid phone number'
        }
    },
    comments: {
        required: true,
        minLength: 10,
        errorMessages: {
            required: 'Message is required',
            minLength: 'Message must be at least 10 characters'
        }
    }
};

function validateField(fieldName, value) {
    const rules = validators[fieldName];
    if (!rules) return { isValid: true };
    
    // Skip validation for optional empty fields
    if (!rules.required && !value.trim()) {
        return { isValid: true };
    }
    
    // Check required
    if (rules.required && !value.trim()) {
        return {
            isValid: false,
            message: rules.errorMessages.required
        };
    }
    
    // Check minLength
    if (rules.minLength && value.trim().length < rules.minLength) {
        return {
            isValid: false,
            message: rules.errorMessages.minLength
        };
    }
    
    // Check pattern
    if (rules.pattern && value.trim() && !rules.pattern.test(value)) {
        return {
            isValid: false,
            message: rules.errorMessages.pattern
        };
    }
    
    return { isValid: true };
}

function showError(fieldName, message) {
    const field = document.getElementById(fieldName);
    const errorElement = document.getElementById(`${fieldName}Error`);
    
    if (field && errorElement) {
        field.classList.add('error');
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
}

function clearError(fieldName) {
    const field = document.getElementById(fieldName);
    const errorElement = document.getElementById(`${fieldName}Error`);
    
    if (field && errorElement) {
        field.classList.remove('error');
        errorElement.textContent = '';
        errorElement.style.display = 'none';
    }
}

// Real-time validation
['firstName', 'lastName', 'email', 'phone', 'comments'].forEach(fieldName => {
    const field = document.getElementById(fieldName);
    
    if (field) {
        field.addEventListener('blur', () => {
            const validation = validateField(fieldName, field.value);
            if (!validation.isValid) {
                showError(fieldName, validation.message);
            } else {
                clearError(fieldName);
            }
        });
        
        field.addEventListener('input', () => {
            if (field.classList.contains('error')) {
                const validation = validateField(fieldName, field.value);
                if (validation.isValid) {
                    clearError(fieldName);
                }
            }
        });
    }
});


// Form Submission
if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Clear all previous errors
        ['firstName', 'lastName', 'email', 'phone', 'comments'].forEach(clearError);
        
        // Get form data
        const formData = {
            firstName: document.getElementById('firstName').value.trim(),
            lastName: document.getElementById('lastName').value.trim(),
            email: document.getElementById('email').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            comments: document.getElementById('comments').value.trim()
        };
        
        // Validate all fields
        let isValid = true;
        Object.keys(formData).forEach(fieldName => {
            const validation = validateField(fieldName, formData[fieldName]);
            if (!validation.isValid) {
                showError(fieldName, validation.message);
                isValid = false;
            }
        });
        
        // Check terms checkbox
        const termsCheckbox = document.getElementById('terms');
        if (termsCheckbox && !termsCheckbox.checked) {
            alert('Please agree to the Terms & Conditions');
            isValid = false;
        }
        
        if (!isValid) {
            return;
        }
        
        // Disable submit button
        const submitBtn = contactForm.querySelector('.submit-btn');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'SENDING...';
        
        try {
            // Send to PHP backend
            const response = await fetch('php/form-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Show success message
                contactForm.style.display = 'none';
                formSuccess.style.display = 'block';
                formSuccess.innerHTML = '<p>✓ Thank you! Your message has been sent successfully.</p>';
                
                // Reset form after 5 seconds
                setTimeout(() => {
                    contactForm.reset();
                    contactForm.style.display = 'block';
                    formSuccess.style.display = 'none';
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }, 5000);
            } else {
                // Show error details
                if (result.errors && Object.keys(result.errors).length > 0) {
                    Object.keys(result.errors).forEach(fieldName => {
                        showError(fieldName, result.errors[fieldName]);
                    });
                } else {
                    alert('Error: ' + (result.message || 'Failed to submit form'));
                }
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
            
        } catch (error) {
            console.error('Error submitting form:', error);
            alert('Error submitting form. Please try again or contact us directly.');
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
}


// Smooth Scroll for Navigation
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href === '#') return;
        
        e.preventDefault();
        const target = document.querySelector(href);
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});


// Initialize on Page Load
document.addEventListener('DOMContentLoaded', () => {
    loadSavedMovies();
    
    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
    
    console.log('Movie Library initialized successfully!');
});