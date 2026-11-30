document.addEventListener("DOMContentLoaded", () => {
    const examForm = document.getElementById("examForm");
    const timerDisplay = document.getElementById("examTimer");
    const answeredCountEl = document.getElementById("answeredCount");
    const submitBtn = document.getElementById("submitExamBtn");

    if (!examForm || !timerDisplay) return;

    const totalQuestions = Number(examForm.dataset.totalQuestions || 0);
    let remainingSeconds = Number(timerDisplay.dataset.remainingSeconds || 0);
    let isSubmitting = false;

    function formatTime(sec) {
        const safeSec = Math.max(0, Math.floor(sec));
        const mins = Math.floor(safeSec / 60);
        const secs = safeSec % 60;
        return `${String(mins).padStart(2, "0")}:${String(secs).padStart(2, "0")}`;
    }

    function updateProgress() {
        const questionCards = examForm.querySelectorAll(".question-card");
        let answered = 0;

        questionCards.forEach((card) => {
            const qId = card.dataset.questionId;
            const checked = card.querySelector('input[type="radio"]:checked');
            const pill = document.getElementById(`pill-${qId}`);

            if (checked) {
                answered += 1;
                if (pill) pill.classList.add("answered");
            } else if (pill) {
                pill.classList.remove("answered");
            }
        });

        if (answeredCountEl) {
            answeredCountEl.textContent = `${answered} of ${totalQuestions} questions answered`;
        }
        return answered;
    }

    function performSubmit(isAuto = false) {
        if (isSubmitting) return;
        isSubmitting = true;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = isAuto ? "Time Up — Submitting..." : "Submitting...";
        }

        if (typeof examForm.requestSubmit === "function") {
            examForm.requestSubmit();
        } else {
            examForm.submit();
        }
    }

    examForm.querySelectorAll('input[type="radio"]').forEach((radio) => {
        radio.addEventListener("change", updateProgress);
    });

    examForm.addEventListener("submit", (e) => {
        if (isSubmitting) {
            return;
        }

        if (remainingSeconds > 0 && totalQuestions > 0) {
            const answered = updateProgress();
            const unanswered = totalQuestions - answered;
            if (unanswered > 0) {
                const ok = window.confirm(
                    `You still have ${unanswered} unanswered question(s). Are you sure you want to submit your exam now?`
                );
                if (!ok) {
                    e.preventDefault();
                    return;
                }
            }
        }

        isSubmitting = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = "Submitting...";
        }
    });

    function tick() {
        timerDisplay.textContent = formatTime(remainingSeconds);

        if (remainingSeconds <= 120) {
            timerDisplay.classList.add("timer-warning");
        } else {
            timerDisplay.classList.remove("timer-warning");
        }

        if (remainingSeconds <= 0) {
            clearInterval(intervalId);
            performSubmit(true);
            return;
        }

        remainingSeconds -= 1;
    }

    updateProgress();
    tick();
    const intervalId = setInterval(tick, 1000);
});