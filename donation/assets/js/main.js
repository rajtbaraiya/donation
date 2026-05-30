/**
 * Share&Care Main Utility JavaScript File
 */

document.addEventListener("DOMContentLoaded", function () {
    // 1. Theme Management (Dark / Light Mode)
    const toggleSwitch = document.querySelector('.theme-switch input[type="checkbox"]');
    const currentTheme = localStorage.getItem('theme');

    if (currentTheme) {
        document.documentElement.setAttribute('data-theme', currentTheme);
        if (currentTheme === 'dark' && toggleSwitch) {
            toggleSwitch.checked = true;
        }
    }

    if (toggleSwitch) {
        toggleSwitch.addEventListener('change', function (e) {
            if (e.target.checked) {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
                localStorage.setItem('theme', 'light');
            }
        });
    }

    // 2. Dashboard Sidebar Collapsing
    const sidebarCollapseBtn = document.getElementById('sidebarCollapse');
    const sidebar = document.getElementById('sidebar');
    if (sidebarCollapseBtn && sidebar) {
        sidebarCollapseBtn.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('active');
        });
    }

    // Close sidebar on mobile clicking background
    document.addEventListener('click', function (e) {
        if (sidebar && window.innerWidth < 992) {
            if (!sidebar.contains(e.target) && !sidebarCollapseBtn.contains(e.target) && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        }
    });

    // 3. Init AOS (Animate On Scroll) if loaded
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            mirror: false
        });
    }

    // 4. Skeleton Loader Toggler Helper
    // Add dynamic timer simulation for premium loading experience if cards exist
    const skeletons = document.querySelectorAll('.skeleton-wrapper');
    const contentGrids = document.querySelectorAll('.dynamic-content-grid');

    if (skeletons.length > 0) {
        setTimeout(() => {
            skeletons.forEach(el => el.classList.add('d-none'));
            contentGrids.forEach(el => {
                el.classList.remove('d-none');
                // Re-trigger AOS to animate newly appeared items
                if (typeof AOS !== 'undefined') {
                    AOS.refresh();
                }
            });
        }, 800); // 800ms loading simulator for professional feel
    }
});

/**
 * Detect User Geolocation for "Nearby Donations" Feature
 * @param {Function} successCallback - Call when location acquired
 * @param {Function} errorCallback - Call when location fails
 */
function detectUserLocation(successCallback, errorCallback) {
    if (!navigator.geolocation) {
        if (errorCallback) errorCallback("Geolocation is not supported by your browser");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            if (successCallback) successCallback(lat, lon);
        },
        (error) => {
            let msg = "Unable to retrieve your location";
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    msg = "Location permission denied by user.";
                    break;
                case error.POSITION_UNAVAILABLE:
                    msg = "Location information is unavailable.";
                    break;
                case error.TIMEOUT:
                    msg = "The request to get user location timed out.";
                    break;
            }
            if (errorCallback) errorCallback(msg);
        },
        { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
    );
}

/**
 * Convert lat/lon coordinates to city name using reverse geocoding lookup
 * (Using open OSM Nominatim API - Client Side only)
 */
function getCityFromCoordinates(lat, lon, callback) {
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&zoom=10`)
        .then(response => response.json())
        .then(data => {
            if (data && data.address) {
                const city = data.address.city || data.address.town || data.address.village || data.address.county || "";
                callback(null, city);
            } else {
                callback("No address found", null);
            }
        })
        .catch(err => {
            callback(err.message, null);
        });
}
