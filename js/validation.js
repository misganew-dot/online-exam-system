document.addEventListener("DOMContentLoaded", () => {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const studentCodeRegex = /^STU-\d{4}-\d{3,}$/;

    function clearErrors(form) {
        form.querySelectorAll(".field-error").forEach((el) => el.remove());
        form.querySelectorAll(".input-error").forEach((el) => el.classList.remove("input-error"));
    }

    function showFieldError(input, message) {
        if (!input) return;
        input.classList.add("input-error");
        const errorSpan = document.createElement("span");
        errorSpan.className = "field-error";
        errorSpan.textContent = message;
        input.insertAdjacentElement("afterend", errorSpan);
    }

    function isBlank(value) {
        return !value || value.trim().length === 0;
    }

    function validatePasswordStrength(password) {
        return (
            typeof password === "string" &&
            password.length >= 8 &&
            /[A-Z]/.test(password) &&
            /[a-z]/.test(password) &&
            /\d/.test(password)
        );
    }

    // Login Form Validation
    const loginForm = document.getElementById("loginForm");
    if (loginForm) {
        loginForm.addEventListener("submit", (e) => {
            clearErrors(loginForm);
            let valid = true;

            const emailInput = loginForm.querySelector('[name="email"]');
            const passwordInput = loginForm.querySelector('[name="password"]');

            if (isBlank(emailInput?.value) || !emailRegex.test(emailInput.value.trim())) {
                showFieldError(emailInput, "Please enter a valid email address.");
                valid = false;
            }

            if (isBlank(passwordInput?.value)) {
                showFieldError(passwordInput, "Please enter your password.");
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
            }
        });
    }

    // Student Registration Form Validation
    const registerForm = document.getElementById("registerForm");
    if (registerForm) {
        registerForm.addEventListener("submit", (e) => {
            clearErrors(registerForm);
            let valid = true;

            const fullNameInput = registerForm.querySelector('[name="full_name"]');
            const emailInput = registerForm.querySelector('[name="email"]');
            const codeInput = registerForm.querySelector('[name="student_code"]');
            const passwordInput = registerForm.querySelector('[name="password"]');
            const confirmInput = registerForm.querySelector('[name="confirm_password"]');

            if (isBlank(fullNameInput?.value) || fullNameInput.value.trim().length < 2) {
                showFieldError(fullNameInput, "Full name must be at least 2 characters.");
                valid = false;
            }

            if (isBlank(emailInput?.value) || !emailRegex.test(emailInput.value.trim())) {
                showFieldError(emailInput, "Please enter a valid email address.");
                valid = false;
            }

            const normalizedCode = (codeInput?.value || "").trim().toUpperCase();
            if (!studentCodeRegex.test(normalizedCode)) {
                showFieldError(codeInput, "Use format STU-YYYY-NNN (e.g., STU-2026-001).");
                valid = false;
            }

            if (!validatePasswordStrength(passwordInput?.value || "")) {
                showFieldError(
                    passwordInput,
                    "Password must be at least 8 characters with uppercase, lowercase, and a number."
                );
                valid = false;
            }

            if ((passwordInput?.value || "") !== (confirmInput?.value || "")) {
                showFieldError(confirmInput, "Passwords do not match.");
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
            }
        });
    }

    // Exam Form Validation
    const examForm = document.getElementById("examForm");
    if (examForm) {
        examForm.addEventListener("submit", (e) => {
            clearErrors(examForm);
            let valid = true;

            const titleInput = examForm.querySelector('[name="title"]');
            const dateInput = examForm.querySelector('[name="exam_date"]');
            const durationInput = examForm.querySelector('[name="duration_minutes"]');
            const passMarksInput = examForm.querySelector('[name="pass_marks"]');

            if (isBlank(titleInput?.value)) {
                showFieldError(titleInput, "Exam title is required.");
                valid = false;
            }

            if (isBlank(dateInput?.value)) {
                showFieldError(dateInput, "Exam date is required.");
                valid = false;
            }

            const duration = Number(durationInput?.value);
            if (!Number.isFinite(duration) || duration < 1) {
                showFieldError(durationInput, "Duration must be at least 1 minute.");
                valid = false;
            }

            const passMarks = Number(passMarksInput?.value);
            if (!Number.isFinite(passMarks) || passMarks < 0) {
                showFieldError(passMarksInput, "Pass marks cannot be negative.");
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
            }
        });
    }

    // Question Form Validation
    const questionForm = document.getElementById("questionForm");
    if (questionForm) {
        questionForm.addEventListener("submit", (e) => {
            clearErrors(questionForm);
            let valid = true;

            const qTextInput = questionForm.querySelector('[name="question_text"]');
            const optA = questionForm.querySelector('[name="option_a"]');
            const optB = questionForm.querySelector('[name="option_b"]');
            const optC = questionForm.querySelector('[name="option_c"]');
            const optD = questionForm.querySelector('[name="option_d"]');
            const marksInput = questionForm.querySelector('[name="marks"]');
            const correctInput = questionForm.querySelector('[name="correct_option"]');

            if (isBlank(qTextInput?.value)) {
                showFieldError(qTextInput, "Question text is required.");
                valid = false;
            }

            const optionInputs = [optA, optB, optC, optD];
            const normalizedOptions = [];

            optionInputs.forEach((optEl) => {
                const val = (optEl?.value || "").trim();
                if (!val) {
                    showFieldError(optEl, "This option is required.");
                    valid = false;
                } else {
                    normalizedOptions.push(val.toLowerCase());
                }
            });

            const uniqueOptions = new Set(normalizedOptions);
            if (normalizedOptions.length === 4 && uniqueOptions.size < 4) {
                showFieldError(optD, "All four options (A, B, C, D) must be distinct.");
                valid = false;
            }

            const marks = Number(marksInput?.value);
            if (!Number.isFinite(marks) || marks <= 0) {
                showFieldError(marksInput, "Marks must be greater than 0.");
                valid = false;
            }

            if (!["A", "B", "C", "D"].includes((correctInput?.value || "").toUpperCase())) {
                showFieldError(correctInput, "Please select the correct option (A-D).");
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
            }
        });
    }
});