document.addEventListener("DOMContentLoaded", () => {
    // Initialize Lucide icons
    lucide.createIcons();

    // DOM Elements
    const userLoginBtn = document.getElementById("user-login-btn");
    const adminLoginBtn = document.getElementById("admin-login-btn");
    const userLoginForm = document.getElementById("user-login-form");
    const adminLoginForm = document.getElementById("admin-login-form");
    const userSignupForm = document.getElementById("user-signup-form");
    const adminSignupForm = document.getElementById("admin-signup-form");
    const passwordResetForm = document.getElementById("password-reset-form");

    // Utility Functions
    const switchTabs = (activeBtn, otherBtn, showForm, hideForm) => {
        activeBtn?.classList.add("active");
        otherBtn?.classList.remove("active");
        showForm?.classList.add("active");
        hideForm?.classList.remove("active");
    };

    const showError = (element, message) => {
        if (element) {
            element.textContent = message;
            element.style.display = "block";
        }
    };

    const clearForm = (formId) => {
        const form = document.getElementById(formId);
        if (form) form.reset();
    };

    const togglePasswordVisibility = (toggle) => {
        const input = toggle.parentElement.querySelector("input");
        if (input) {
            input.type = input.type === "password" ? "text" : "password";
            toggle.innerHTML = input.type === "password" 
                ? '<i data-lucide="eye"></i>' 
                : '<i data-lucide="eye-off"></i>';
            lucide.createIcons();
        }
    };

    // Event Listeners
    if (userLoginBtn && adminLoginBtn) {
        userLoginBtn.addEventListener("click", (e) => {
            e.preventDefault();
            switchTabs(userLoginBtn, adminLoginBtn, userLoginForm, adminLoginForm);
            userSignupForm?.classList.remove("active");
            adminSignupForm?.classList.remove("active");
            passwordResetForm?.classList.remove("active");
        });

        adminLoginBtn.addEventListener("click", (e) => {
            e.preventDefault();
            switchTabs(adminLoginBtn, userLoginBtn, adminLoginForm, userLoginForm);
            userSignupForm?.classList.remove("active");
            adminSignupForm?.classList.remove("active");
            passwordResetForm?.classList.remove("active");
        });
    }

    // Password visibility toggle
    document.querySelectorAll(".password-toggle").forEach(toggle => {
        toggle.addEventListener("click", (e) => {
            e.preventDefault();
            togglePasswordVisibility(toggle);
        });
    });

    // Form navigation
    document.getElementById("show-user-signup")?.addEventListener("click", (e) => {
        e.preventDefault();
        userLoginForm?.classList.remove("active");
        userSignupForm?.classList.add("active");
    });

    document.getElementById("show-admin-signup")?.addEventListener("click", (e) => {
        e.preventDefault();
        adminLoginForm?.classList.remove("active");
        adminSignupForm?.classList.add("active");
    });

    document.getElementById("back-to-user-login")?.addEventListener("click", (e) => {
        e.preventDefault();
        userSignupForm?.classList.remove("active");
        userLoginForm?.classList.add("active");
    });

    document.getElementById("back-to-admin-login")?.addEventListener("click", (e) => {
        e.preventDefault();
        adminSignupForm?.classList.remove("active");
        adminLoginForm?.classList.add("active");
    });

    document.getElementById("user-forgot-password")?.addEventListener("click", (e) => {
        e.preventDefault();
        userLoginForm?.classList.remove("active");
        passwordResetForm?.classList.add("active");
    });

    document.getElementById("admin-forgot-password")?.addEventListener("click", (e) => {
        e.preventDefault();
        adminLoginForm?.classList.remove("active");
        passwordResetForm?.classList.add("active");
    });

    document.getElementById("back-to-login-from-reset")?.addEventListener("click", (e) => {
        e.preventDefault();
        passwordResetForm?.classList.remove("active");
        userLoginForm?.classList.add("active");
    });

    // Form submissions
    document.getElementById("user-register-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const username = document.getElementById("user-signup-name")?.value;
        const email = document.getElementById("user-signup-email")?.value;
        const password = document.getElementById("user-signup-password")?.value;
        const confirmPassword = document.getElementById("user-signup-confirm-password")?.value;
        const errorElement = document.getElementById("user-signup-error");
        
        // Validation
        if (!username || !email || !password || !confirmPassword) {
            showError(errorElement, "All fields are required");
            return;
        }

        if (password !== confirmPassword) {
            showError(errorElement, "Passwords do not match");
            return;
        }

        if (password.length < 6) {
            showError(errorElement, "Password must be at least 6 characters");
            return;
        }

        // Show loading state
        const submitBtn = e.target.querySelector("button[type='submit']");
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Registering...';
        }

        try {
            const response = await fetch("register_user.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ username, email, password })
            });

            const result = await response.text();
            
            if (result.trim() === "success") {
                alert("Registration successful!");
                clearForm("user-register-form");
                userSignupForm?.classList.remove("active");
                userLoginForm?.classList.add("active");
            } else {
                showError(errorElement, result || "Registration failed");
            }
        } catch (error) {
            showError(errorElement, "Network error. Please try again.");
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Register as User";
            }
        }
    });

    document.getElementById("user-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const username = document.getElementById("user-username")?.value.trim();
        const password = document.getElementById("user-password")?.value;
        const errorElement = document.getElementById("user-error");

        // Validation
        if (!username || !password) {
            showError(errorElement, "Please fill in all fields");
            return;
        }

        // Show loading state
        const submitBtn = e.target.querySelector("button[type='submit']");
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Logging in...';
        }

        try {
            const response = await fetch("login_user.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ username, password })
            });

            const result = await response.text();
            
            if (result.trim() === "success") {
                window.location.href = "user_dashboard.php";
            } else {
                showError(errorElement, result || "Login failed");
            }
        } catch (error) {
            showError(errorElement, "Network error. Please try again.");
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Login as User";
            }
        }
    });

    document.getElementById("admin-register-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const name = document.getElementById("admin-signup-name")?.value;
        const email = document.getElementById("admin-signup-email")?.value;
        const password = document.getElementById("admin-signup-password")?.value;
        const confirmPassword = document.getElementById("admin-signup-confirm-password")?.value;
        const position = document.getElementById("admin-signup-position")?.value;
        const authCode = document.getElementById("admin-signup-code")?.value;
        const errorElement = document.getElementById("admin-signup-error");

        // Validation
                // Validation
        if (!name || !email || !password || !confirmPassword || !position || !authCode) {
            showError(errorElement, "All fields are required");
            return;
        }

        if (authCode !== "ADMIN123") {
            showError(errorElement, "Invalid authentication code");
            return;
        }

        if (password !== confirmPassword) {
            showError(errorElement, "Passwords do not match");
            return;
        }

        if (password.length < 8) {
            showError(errorElement, "Password must be at least 8 characters");
            return;
        }


        // Show loading state
        const submitBtn = e.target.querySelector("button[type='submit']");
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
        }

        try {
            const response = await fetch("admin_register.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ name, email, password, position, auth_code: authCode })
            });

            const result = await response.text();
            
            if (result.trim() === "success") {
                alert("Admin registration request submitted!");
                clearForm("admin-register-form");
                adminSignupForm?.classList.remove("active");
                adminLoginForm?.classList.add("active");
            } else {
                showError(errorElement, result || "Registration failed");
            }
        } catch (error) {
            showError(errorElement, "Network error. Please try again.");
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Request Admin Access";
            }
        }
    });

    document.getElementById("admin-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const email = document.getElementById("admin-email")?.value;
        const password = document.getElementById("admin-password")?.value;
        const errorElement = document.getElementById("admin-error");

        // Validation
        if (!email || !password) {
            showError(errorElement, "Please fill in all fields");
            return;
        }

        // Show loading state
        const submitBtn = e.target.querySelector("button[type='submit']");
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Logging in...';
        }

        try {
            const response = await fetch("admin_login.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ email, password })
            });

            const result = await response.text();
            
            if (result.trim() === "success") {
                window.location.href = "admin_dashboard.html";
            } else {
                showError(errorElement, result || "Login failed");
            }
        } catch (error) {
            showError(errorElement, "Network error. Please try again.");
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Login as Admin";
            }
        }
    });

    document.getElementById("reset-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const email = document.getElementById("reset-email")?.value;
        const errorElement = document.getElementById("reset-error");
        const successElement = document.getElementById("reset-success");

        // Validation
        if (!email || !email.includes("@")) {
            showError(errorElement, "Please enter a valid email");
            return;
        }

        // Show loading state
        const submitBtn = e.target.querySelector("button[type='submit']");
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Sending...';
        }

        try {
            // Simulate password reset request
            await new Promise(resolve => setTimeout(resolve, 1500));
            
            if (errorElement) errorElement.style.display = "none";
            if (successElement) {
                successElement.textContent = "Password reset link sent to your email";
                successElement.style.display = "block";
            }
            
            clearForm("reset-form");
        } catch (error) {
            showError(errorElement, "Failed to send reset link");
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Send Reset Link";
            }
        }
    });
});