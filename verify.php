<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code - Phoneopia</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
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
        </div>
        <div class="right-panel" style="text-align: center;">
            <div class="welcome-text">
                <h2>Enter the code</h2>
                <p>Sent to <?php echo htmlspecialchars($_GET['phone'] ?? '+923001234567'); ?></p>
            </div>

            <form id="verifyForm">
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d*" required>
                </div>

                <button type="submit" class="btn-primary" id="verifyBtn">
                    Verify Code →
                </button>
            </form>

            <div class="timer-text" style="margin-top: 32px;">
                Resend code in <span id="timer">55s</span> · <a href="index.php" class="resend-link">Change number</a>
            </div>
        </div>
    </div>

    <script>
        const inputs = document.querySelectorAll('.otp-input');
        inputs.forEach((input, index) => {
            input.oninput = (e) => {
                if (e.target.value.length > 0 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            };
            input.onkeydown = (e) => {
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    inputs[index - 1].focus();
                }
            };
        });

        let timeLeft = 55;
        const timerSpan = document.getElementById('timer');
        const interval = setInterval(() => {
            timeLeft--;
            timerSpan.innerText = `${timeLeft}s`;
            if (timeLeft <= 0) {
                clearInterval(interval);
                timerSpan.parentElement.innerHTML = '<a href="#" onclick="location.reload()" class="resend-link">Resend Code</a> · <a href="index.php" class="resend-link">Change number</a>';
            }
        }, 1000);

        document.getElementById('verifyForm').onsubmit = async (e) => {
            e.preventDefault();
            const otp = Array.from(inputs).map(i => i.value).join('');
            const phone = "<?php echo $_GET['phone'] ?? ''; ?>";
            const btn = document.getElementById('verifyBtn');

            btn.disabled = true;
            btn.innerText = 'Verifying...';

            const res = await fetch('api/verify_otp.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `phone=${phone}&otp=${otp}`
            });

            const data = await res.json();
            if (data.success) {
                window.location.href = 'app.php';
            } else {
                alert(data.message);
                btn.disabled = false;
                btn.innerText = 'Verify Code →';
            }
        };
    </script>
</body>

</html>