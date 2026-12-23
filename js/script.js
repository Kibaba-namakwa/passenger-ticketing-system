document.addEventListener("DOMContentLoaded", () => {
    const dateInput = document.getElementById("travel_date");
    const todayBtn = document.getElementById("setToday");
    const tomBtn = document.getElementById("setTomorrow");

    const formatDate = (dateObj) => {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, "0");
        const d = String(dateObj.getDate()).padStart(2, "0");
        return `${y}-${m}-${d}`;
    };

    if (dateInput) {
        const today = new Date();
        if (!dateInput.value) {
            dateInput.value = formatDate(today);
        }

        if (todayBtn) {
            todayBtn.addEventListener("click", () => {
                dateInput.value = formatDate(new Date());
            });
        }

        if (tomBtn) {
            tomBtn.addEventListener("click", () => {
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                dateInput.value = formatDate(tomorrow);
            });
        }
    }

    const searchForm = document.getElementById("coachSearchForm");
    if (searchForm) {
        searchForm.addEventListener("submit", (e) => {
            const origin = document.getElementById("origin").value;
            const destination = document.getElementById("destination").value;
            if (origin === destination) {
                alert("Origin and destination towns cannot be the same.");
                e.preventDefault();
            }
        });
    }

    // Toggle M-Pesa fields on seat selection page
    const paymentSelect = document.getElementById("payment_method");
    const mpesaSection = document.getElementById("mpesaSection");
    const mpesaCodeInput = document.getElementById("mpesa_code");

    if (paymentSelect && mpesaSection) {
        const toggleMpesa = () => {
            const isMpesa = paymentSelect.value === "Lipa na M-Pesa";
            mpesaSection.style.display = isMpesa ? "block" : "none";
            if (mpesaCodeInput) {
                mpesaCodeInput.required = isMpesa;
            }
        };
        paymentSelect.addEventListener("change", toggleMpesa);
        toggleMpesa();
    }
});
