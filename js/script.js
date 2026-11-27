document.addEventListener("DOMContentLoaded", function () {

    // 1. Form validation
    const forms = document.querySelectorAll("form[data-validate]");

    forms.forEach(function (form) {
        form.addEventListener("submit", function (event) {

            const inputs = form.querySelectorAll(
                "input[required], textarea[required]"
            );

            let valid = true;

            inputs.forEach(function (input) {

                if (input.value.trim() === "") {
                    valid = false;
                    input.style.border = "2px solid red";
                } else {
                    input.style.border = "";
                }

                if (input.type === "email" && input.value.trim() !== "") {
                    if (!input.checkValidity()) {
                        valid = false;
                        input.style.border = "2px solid red";
                    }
                }

                if (input.type === "password" && input.value.length < 6) {
                    valid = false;
                    input.style.border = "2px solid red";
                }
            });

            if (!valid) {
                event.preventDefault();
                alert("Please complete all fields correctly.");
            }
        });
    });


    // 2. Show and hide password
    const passwordButtons = document.querySelectorAll(
        "[data-toggle-password]"
    );

    passwordButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const input = document.querySelector(
                button.getAttribute("data-toggle-password")
            );

            if (!input) return;

            if (input.type === "password") {
                input.type = "text";
                button.textContent = "Hide";
            } else {
                input.type = "password";
                button.textContent = "Show";
            }
        });
    });


    // 3. Delete and leave group confirmation
    const confirmForms = document.querySelectorAll(
        "form[data-confirm]"
    );

    confirmForms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const message = form.getAttribute("data-confirm");

            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });


    // 4. Search validation
    const searchForms = document.querySelectorAll(
        "form[data-search]"
    );

    searchForms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const searchInput = form.querySelector(
                'input[name="search"]'
            );

            if (searchInput && searchInput.value.trim() === "") {
                event.preventDefault();
                alert("Please enter a group name or subject to search.");
                searchInput.focus();
            }
        });
    });


    // 5. Remove red border when user corrects input
    document.querySelectorAll("input, textarea").forEach(function (input) {

        input.addEventListener("input", function () {
            input.style.border = "";
        });
    });

});
