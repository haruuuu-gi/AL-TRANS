document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-toggle-password]").forEach((button) => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;

        let hideTimer;
        const hint = button.closest(".mb-3")?.querySelector(".password-hint");

        const hidePassword = () => {
            input.type = "password";
            button.setAttribute("aria-pressed", "false");
            button.setAttribute("aria-label", "Afficher le mot de passe pendant 5 secondes");
            if (hint) hint.textContent = "";
            clearTimeout(hideTimer);
        };

        button.addEventListener("click", () => {
            if (input.type === "text") {
                hidePassword();
                return;
            }

            input.type = "text";
            button.setAttribute("aria-pressed", "true");
            button.setAttribute("aria-label", "Masquer le mot de passe maintenant");
            if (hint) hint.textContent = "Le mot de passe sera masqué automatiquement dans 5 secondes.";
            clearTimeout(hideTimer);
            hideTimer = setTimeout(hidePassword, 5000);
        });

        input.addEventListener("input", () => {
            if (input.type === "text") {
                clearTimeout(hideTimer);
                hideTimer = setTimeout(hidePassword, 5000);
            }
        });

        input.form?.addEventListener("submit", hidePassword);
    });
});
