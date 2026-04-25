function initRoleFields() {
    const roleSelect = document.getElementById('roleSelect');
    if (!roleSelect) return;

    const farmerFields = document.getElementById('farmerFields');
    const supplierFields = document.getElementById('supplierFields');
    const advisorFields = document.getElementById('advisorFields');
    if (!farmerFields || !supplierFields || !advisorFields) return;

    function toggleRoleFields() {
        const role = roleSelect.value;

        farmerFields.classList.add('hidden');
        supplierFields.classList.add('hidden');
        advisorFields.classList.add('hidden');

        if (role === 'farmer') farmerFields.classList.remove('hidden');
        if (role === 'supplier') supplierFields.classList.remove('hidden');
        if (role === 'advisor') advisorFields.classList.remove('hidden');
    }

    roleSelect.addEventListener('change', toggleRoleFields);
    toggleRoleFields();
}

function initWeatherWidget() {
    const widget = document.querySelector('[data-weather-widget]');
    if (!widget) return;

    const endpoint = widget.getAttribute('data-endpoint');
    const form = widget.querySelector('[data-weather-form]');
    const cityInput = widget.querySelector('[data-weather-city]');
    const result = widget.querySelector('[data-weather-result]');
    if (!endpoint || !form || !cityInput || !result) return;

    function renderError(message) {
        result.innerHTML = '<span class="weather-error">' + message + '</span>';
    }

    function renderWeather(data, sourceLabel) {
        const location = data.country ? data.city + ', ' + data.country : data.city;
        const iconUrl = 'https://openweathermap.org/img/wn/' + data.icon + '@2x.png';
        const badge = sourceLabel ? '<span class="weather-badge">' + sourceLabel + '</span>' : '';
        result.innerHTML =
            '<div class="weather-main">' +
            '<img class="weather-icon" src="' + iconUrl + '" alt="Weather icon">' +
            '<div><strong>' + location + '</strong> ' + badge + '<br>' + data.description + '</div>' +
            '</div>' +
            '<div class="weather-stats">' +
            '<span>' + data.temp + ' C</span>' +
            '<span>Feels ' + data.feels_like + ' C</span>' +
            '<span>Humidity ' + data.humidity + '%</span>' +
            '<span>Wind ' + data.wind + ' m/s</span>' +
            '</div>';
    }

    async function fetchWeatherByCity(city) {
        result.textContent = 'Loading weather...';
        try {
            const response = await fetch(endpoint + '?city=' + encodeURIComponent(city));
            const data = await response.json();

            if (!response.ok || !data.ok) {
                renderError(data.error || 'Unable to fetch weather.');
                return;
            }

            renderWeather(data, 'City Search');

            try {
                localStorage.setItem('mf_weather_city', city);
            } catch (e) {
                // localStorage may be blocked in strict browser settings.
            }
        } catch (error) {
            renderError('Unable to fetch weather right now.');
        }
    }

    async function fetchWeatherByCoords(lat, lon) {
        result.textContent = 'Loading weather from your location...';
        try {
            const response = await fetch(endpoint + '?lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon));
            const data = await response.json();

            if (!response.ok || !data.ok) {
                renderError(data.error || 'Unable to fetch weather.');
                return false;
            }

            renderWeather(data, 'Your Location');
            cityInput.value = data.city || cityInput.value;

            try {
                localStorage.setItem('mf_weather_city', cityInput.value.trim());
            } catch (e) {
                // localStorage may be blocked in strict browser settings.
            }

            return true;
        } catch (error) {
            renderError('Unable to fetch weather right now.');
            return false;
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        const city = cityInput.value.trim();
        if (city === '') {
            renderError('Please enter a city name.');
            return;
        }
        fetchWeatherByCity(city);
    });

    let initialCity = cityInput.value.trim();
    let hasSavedCity = false;
    try {
        const saved = localStorage.getItem('mf_weather_city');
        if (saved && saved.trim() !== '') {
            initialCity = saved.trim();
            cityInput.value = initialCity;
            hasSavedCity = true;
        }
    } catch (e) {
        // Ignore localStorage read errors.
    }

    if (hasSavedCity) {
        fetchWeatherByCity(initialCity);
        return;
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                fetchWeatherByCoords(position.coords.latitude, position.coords.longitude).then(function (ok) {
                    if (!ok) {
                        fetchWeatherByCity(initialCity || 'Lahore');
                    }
                });
            },
            function () {
                fetchWeatherByCity(initialCity || 'Lahore');
            },
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 600000 }
        );
    } else {
        fetchWeatherByCity(initialCity || 'Lahore');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    initRoleFields();
    initWeatherWidget();
    initMobileMenu();
    initSearchBar();
    initTopbarScrollBehavior();
    initAiChatbot();
    updateCartBadge();
});

function initTopbarScrollBehavior() {
    const topbar = document.querySelector('.topbar');
    if (!topbar) return;

    let lastY = window.scrollY || 0;
    let ticking = false;
    let overlayActive = false;
    let downTravel = 0;
    let upTravel = 0;

    function applyState() {
        const currentY = window.scrollY || 0;
        const delta = currentY - lastY;

        if (window.innerWidth <= 720 || currentY < 20) {
            topbar.classList.remove('weather-overlay');
            overlayActive = false;
            downTravel = 0;
            upTravel = 0;
            lastY = currentY;
            ticking = false;
            return;
        }

        if (delta > 0) {
            downTravel += delta;
            upTravel = 0;
        } else if (delta < 0) {
            upTravel += Math.abs(delta);
            downTravel = 0;
        }

        if (!overlayActive && currentY > 90 && downTravel > 20) {
            topbar.classList.add('weather-overlay');
            overlayActive = true;
            downTravel = 0;
            upTravel = 0;
        } else if (overlayActive && (currentY < 50 || upTravel > 20)) {
            topbar.classList.remove('weather-overlay');
            overlayActive = false;
            downTravel = 0;
            upTravel = 0;
        }

        lastY = currentY;
        ticking = false;
    }

    window.addEventListener('scroll', function () {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(applyState);
    }, { passive: true });

    window.addEventListener('resize', function () {
        if (window.innerWidth <= 720) {
            topbar.classList.remove('weather-overlay');
        }
    });
}

function initMobileMenu() {
    const toggle = document.getElementById('mobileMenuToggle');
    const searchBar = document.querySelector('.search-bar');
    const searchInput = document.querySelector('.search-input');
    
    if (!toggle) return;

    toggle.addEventListener('click', function () {
        if (searchBar) {
            searchBar.classList.toggle('mobile-open');
            if (searchBar.classList.contains('mobile-open') && searchInput) {
                searchInput.focus();
            }
        }
    });

    // Close search bar when clicking outside
    document.addEventListener('click', function (e) {
        if (searchBar && !searchBar.contains(e.target) && !toggle.contains(e.target)) {
            searchBar.classList.remove('mobile-open');
        }
    });
}

function initSearchBar() {
    const searchForm = document.querySelector('.search-bar');
    if (!searchForm) return;

    const searchInput = document.querySelector('.search-input');
    if (!searchInput) return;

    const isSearchPage = window.location.pathname.toLowerCase().endsWith('/search.php');
    if (isSearchPage && window.innerWidth <= 720) {
        searchForm.classList.add('mobile-open');
    }

    // Keep native form action so BASE_URL works in subfolder installs.
    searchForm.addEventListener('submit', function (e) {
        const query = searchInput.value.trim();
        if (query.length < 2) {
            e.preventDefault();
            searchInput.setCustomValidity('Enter at least 2 characters to search.');
            searchInput.reportValidity();
            return;
        }

        searchInput.setCustomValidity('');
    });

    searchInput.addEventListener('input', function () {
        searchInput.setCustomValidity('');
    });
}

function updateCartBadge() {
    const cartIcon = document.getElementById('cartIcon');
    const badge = document.getElementById('cartBadge');

    if (!cartIcon || !badge) return;

    // Get BASE_URL from page URL
    const baseUrl = window.location.origin;

    // Fetch cart count via AJAX
    fetch(baseUrl + '/api/cart-count.php')
        .then(response => response.json())
        .then(data => {
            if (data.count && data.count > 0) {
                badge.textContent = data.count;
                badge.classList.add('show');
            } else {
                badge.classList.remove('show');
            }
        })
        .catch(error => console.log('Error fetching cart count:', error));
}

function initAiChatbot() {
    const widget = document.querySelector('[data-ai-chatbot]');
    if (!widget) return;

    const endpoint = widget.getAttribute('data-endpoint');
    const toggle = widget.querySelector('[data-ai-toggle]');
    const closeBtn = widget.querySelector('[data-ai-close]');
    const panel = widget.querySelector('[data-ai-panel]');
    const messages = widget.querySelector('[data-ai-messages]');
    const form = widget.querySelector('[data-ai-form]');
    const input = widget.querySelector('[data-ai-input]');
    const imageContext = widget.querySelector('[data-ai-image-context]');
    const imageLabel = widget.querySelector('[data-ai-image-label]');
    const clearImageBtn = widget.querySelector('[data-ai-clear-image]');
    if (!endpoint || !toggle || !closeBtn || !panel || !messages || !form || !input || !imageContext || !imageLabel || !clearImageBtn) return;

    let selectedImagePath = '';
    let selectedImageText = '';

    function addBubble(text, role) {
        const bubble = document.createElement('div');
        bubble.className = 'ai-chat-bubble ' + (role === 'user' ? 'user' : 'ai');
        bubble.textContent = text;
        messages.appendChild(bubble);
        messages.scrollTop = messages.scrollHeight;
    }

    function setOpen(open) {
        panel.hidden = !open;
        if (open) {
            input.focus();
        }
    }

    function renderImageContext() {
        if (selectedImagePath === '') {
            imageContext.hidden = true;
            imageLabel.textContent = 'Talking about selected image';
            return;
        }

        imageContext.hidden = false;
        imageLabel.textContent = 'Image context: ' + selectedImageText;
    }

    function setImageContext(path, labelText) {
        selectedImagePath = path || '';
        selectedImageText = labelText || 'Selected uploaded image';
        renderImageContext();
    }

    renderImageContext();

    toggle.addEventListener('click', function () {
        setOpen(panel.hidden);
    });

    closeBtn.addEventListener('click', function () {
        setOpen(false);
    });

    clearImageBtn.addEventListener('click', function () {
        setImageContext('', '');
        addBubble('Image context cleared. Ask a general question now.', 'ai');
    });

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-ai-image-talk]');
        if (!trigger) {
            return;
        }

        const path = trigger.getAttribute('data-image-path') || '';
        const label = trigger.getAttribute('data-image-label') || 'Selected uploaded image';
        if (path === '') {
            return;
        }

        setImageContext(path, label);
        setOpen(true);
        addBubble('Image selected. Ask anything about this uploaded field image.', 'ai');
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const message = input.value.trim();
        if (message.length < 2) {
            input.setCustomValidity('Enter at least 2 characters.');
            input.reportValidity();
            return;
        }

        input.setCustomValidity('');
        addBubble(message, 'user');
        input.value = '';

        const loading = document.createElement('div');
        loading.className = 'ai-chat-bubble ai loading';
        loading.textContent = 'Thinking...';
        messages.appendChild(loading);
        messages.scrollTop = messages.scrollHeight;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    message: message,
                    imagePath: selectedImagePath || undefined
                })
            });

            const data = await response.json();
            loading.remove();

            if (!response.ok || !data.ok) {
                addBubble(data.error || 'Assistant is unavailable right now.', 'ai');
                return;
            }

            addBubble(data.reply || 'No response received.', 'ai');
        } catch (error) {
            loading.remove();
            addBubble('Unable to contact AI assistant right now.', 'ai');
        }
    });
}
