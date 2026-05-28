<?php
// Force HTTPS for secure calling (WebRTC requires HTTPS)
if ((empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === "off") && $_SERVER['HTTP_HOST'] !== 'localhost') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}
require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phoneopia - Connect. Share. Belong.</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <script src="https://kit.fontawesome.com/your-code.js" crossorigin="anonymous"></script>
</head>

<body class="auth-body">
    <div class="main-container">
        <div class="left-panel">
            <div class="logo-area">
                <div class="logo-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="white">
                        <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" />
                    </svg>
                </div>
                <h1 class="brand-name">Phoneopia</h1>
            </div>
            <p class="tagline">Connect. Share. Belong.</p>

            <div class="feature-list">
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                            <path
                                d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 6c1.4 0 2.8 1.1 2.8 2.5V11c.6 0 1.2.6 1.2 1.2v3.5c0 .7-.6 1.3-1.2 1.3H9.2c-.6 0-1.2-.6-1.2-1.2v-3.5c0-.7.6-1.3 1.2-1.3V9.5C9.2 8.1 10.6 7 12 7zm0 1.2c-.7 0-1.3.6-1.3 1.3V11h2.5V9.5c0-.7-.6-1.3-1.2-1.3z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <h4>Private & Secure</h4>
                        <p>End-to-end encrypted messages</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                            <path d="M7 2v11h3v9l7-12h-4l4-8z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <h4>Lightning Fast</h4>
                        <p>Real-time delivery, zero delays</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon-box">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                            <path
                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zM19.88 9h-3.11c.2-.66.33-1.36.41-2.09l2.7 2.09zm-3.11 6h3.11l-2.7 2.09c-.08-.73-.21-1.43-.41-2.09z" />
                        </svg>
                    </div>
                    <div class="feature-text">
                        <h4>Global Reach</h4>
                        <p>Connect with anyone, anywhere</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="right-panel">
            <div class="welcome-text" id="welcomeText">
                <h2>Join Phoneopia</h2>
                <p>Select an option to get started</p>
            </div>

            <div class="auth-toggle">
                <button class="toggle-btn active" onclick="showAuth('signup')">Sign Up</button>
                <button class="toggle-btn" onclick="showAuth('login')">Login</button>
            </div>

            <!-- Sign Up Form -->
            <form id="signupForm" class="form-container">
                <div class="input-group-modern">
                    <label>Full Name</label>
                    <input type="text" id="signupName" placeholder="Enter your full name" required>
                </div>
                <div class="input-group-modern">
                    <label>Username</label>
                    <input type="text" id="signupUsername" placeholder="Choose a username" required>
                </div>
                <div class="input-group-modern">
                    <label>Email Address</label>
                    <input type="email" id="signupEmail" placeholder="Enter your email" required>
                </div>
                <div class="input-group-modern">
                    <label>Phone Number</label>
                    <div class="input-group">
                        <div class="country-select" id="selectCountrySignup">
                            <span id="countryFlagSignup">PK</span>
                            <span id="countryCodeSignup">+92</span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M7 10l5 5 5-5z" />
                            </svg>
                        </div>
                        <input type="tel" class="phone-input" id="signupPhone" placeholder="3001234567" required>
                    </div>
                </div>
                <div class="input-group-modern">
                    <label>Password</label>
                    <input type="password" id="signupPassword" placeholder="Create a password" required>
                </div>
                <div class="input-group-modern">
                    <label>Confirm Password</label>
                    <input type="password" id="signupConfirmPassword" placeholder="Confirm your password" required>
                </div>
                <button type="submit" class="btn-primary">
                    <span>Create Account</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <!-- Login Form -->
            <form id="loginForm" class="form-container" style="display:none;">
                <div class="input-group-modern">
                    <label>Username or Email</label>
                    <input type="text" id="loginIdentifier" placeholder="Username or Email" required>
                </div>
                <div class="input-group-modern">
                    <label>Phone Number</label>
                    <div class="input-group">
                        <div class="country-select" id="selectCountryLogin">
                            <span id="countryFlagLogin">PK</span>
                            <span id="countryCodeLogin">+92</span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M7 10l5 5 5-5z" />
                            </svg>
                        </div>
                        <input type="tel" class="phone-input" id="loginPhone" placeholder="3001234567" required>
                    </div>
                </div>
                <div class="input-group-modern">
                    <label>Password</label>
                    <input type="password" id="loginPassword" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-primary">
                    <span>Login</span>
                    <i class="fas fa-sign-in-alt"></i>
                </button>
            </form>

            <!-- Country Dropdown (Shared) -->
            <div class="country-dropdown" id="countryDropdown">
                <div class="search-box">
                    <input type="text" class="search-input" id="countrySearch" placeholder="Search country...">
                </div>
                <div class="country-list" id="countryList">
                    <!-- Items added by JS -->
                </div>
            </div>
        </div>
    </div>

    <script>
        const countries = [
            { name: 'Pakistan', code: '+92', flag: '🇵🇰' },
            { name: 'United States', code: '+1', flag: '🇺🇸' },
            { name: 'United Kingdom', code: '+44', flag: '🇬🇧' },
            { name: 'India', code: '+91', flag: '🇮🇳' },
            { name: 'UAE', code: '+971', flag: '🇦🇪' },
            { name: 'Saudi Arabia', code: '+966', flag: '🇸🇦' },
            { name: 'Canada', code: '+1', flag: '🇨🇦' },
            { name: 'Australia', code: '+61', flag: '🇦🇺' }
        ];

        const countryDropdown = document.getElementById('countryDropdown');
        const countryList = document.getElementById('countryList');
        const countrySearch = document.getElementById('countrySearch');
        let activeTarget = 'Signup';

        function showAuth(type) {
            document.getElementById('signupForm').style.display = type === 'signup' ? 'block' : 'none';
            document.getElementById('loginForm').style.display = type === 'login' ? 'block' : 'none';

            const btns = document.querySelectorAll('.toggle-btn');
            btns[0].classList.toggle('active', type === 'signup');
            btns[1].classList.toggle('active', type === 'login');

            const welcome = document.getElementById('welcomeText');
            if (type === 'signup') {
                welcome.querySelector('h2').innerText = 'Join Phoneopia';
                welcome.querySelector('p').innerText = 'Create an account to get started';
            } else {
                welcome.querySelector('h2').innerText = 'Welcome Back';
                welcome.querySelector('p').innerText = 'Login to your account';
            }
        }

        function renderCountries(filter = '') {
            countryList.innerHTML = '';
            countries.filter(c => c.name.toLowerCase().includes(filter.toLowerCase())).forEach(c => {
                const div = document.createElement('div');
                div.className = 'country-item';
                div.innerHTML = `<span>${c.flag} ${c.name}</span><span>${c.code}</span>`;
                div.onclick = (e) => {
                    e.stopPropagation();
                    document.getElementById(`countryFlag${activeTarget}`).innerText = c.flag;
                    document.getElementById(`countryCode${activeTarget}`).innerText = c.code;
                    countryDropdown.style.display = 'none';
                };
                countryList.appendChild(div);
            });
        }

        const handleSelectClick = (target) => (e) => {
            e.stopPropagation();
            activeTarget = target;
            const isVisible = countryDropdown.style.display === 'flex';
            countryDropdown.style.display = isVisible ? 'none' : 'flex';
            if (!isVisible) {
                renderCountries();
                countrySearch.focus();
            }
        };

        document.getElementById('selectCountrySignup').onclick = handleSelectClick('Signup');
        document.getElementById('selectCountryLogin').onclick = handleSelectClick('Login');

        countrySearch.onclick = (e) => e.stopPropagation();
        countrySearch.oninput = (e) => renderCountries(e.target.value);

        window.onclick = () => {
            countryDropdown.style.display = 'none';
        };

        // Form Handlers
        document.getElementById('signupForm').onsubmit = async (e) => {
            e.preventDefault();
            const name = document.getElementById('signupName').value;
            const username = document.getElementById('signupUsername').value;
            const email = document.getElementById('signupEmail').value;
            const phone = document.getElementById('signupPhone').value;
            const password = document.getElementById('signupPassword').value;
            const confirmPassword = document.getElementById('signupConfirmPassword').value;
            const code = document.getElementById('countryCodeSignup').innerText;

            if (password !== confirmPassword) {
                alert('Passwords do not match');
                return;
            }

            handleAuth('signup', { name, username, email, phone, code, password });
        };

        document.getElementById('loginForm').onsubmit = async (e) => {
            e.preventDefault();
            const identifier = document.getElementById('loginIdentifier').value;
            const phone = document.getElementById('loginPhone').value;
            const password = document.getElementById('loginPassword').value;
            const code = document.getElementById('countryCodeLogin').innerText;

            handleAuth('login', { identifier, phone, code, password });
        };

        async function handleAuth(type, data) {
            const btn = document.querySelector(type === 'signup' ? '#signupForm button' : '#loginForm button');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span>Processing...</span>';

            const formData = new URLSearchParams();
            formData.append('action', type);
            for (const key in data) {
                formData.append(key, data[key]);
            }

            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData.toString()
                });

                const result = await res.json();
                if (result.success) {
                    window.location.href = 'app.php';
                } else {
                    alert(result.message);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (e) {
                alert('Connection error');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
    </script>
</body>

</html>