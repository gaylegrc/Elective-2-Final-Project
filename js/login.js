// Login page behavior: message box prompts for each object.
(function () {
    // If the session expired while a page was open inside the Admin display area,
    // show the Login page full-screen instead of inside the frame.
    if (window.top !== window.self) {
        window.top.location.href = window.location.href;
        return;
    }

    var form = document.getElementById("login_form");
    var userBox = document.getElementById("username");
    var passBox = document.getElementById("password");
    var serverMsg = document.getElementById("login_message");
    var focusAfter = null;

    function showMessage(text, focusEl) {
        document.getElementById("message_text").textContent = text;
        focusAfter = focusEl || null;
        $("#messageModal").modal("show");
    }

    // Put the cursor back in the right box when the message box closes
    $("#messageModal").on("hidden.bs.modal", function () {
        if (focusAfter) { focusAfter.focus(); }
    });

    // Empty-field prompts before the form is sent
    form.addEventListener("submit", function (e) {
        if (userBox.value.trim() === "") {
            e.preventDefault();
            showMessage("Please enter your username.", userBox);
        } else if (passBox.value === "") {
            e.preventDefault();
            showMessage("Please enter your password.", passBox);
        }
    });

    // Forgot Password? link
    document.getElementById("forgot_link").addEventListener("click", function (e) {
        e.preventDefault();
        showMessage("Please contact the system administrator to reset your password.", userBox);
    });

    // Message coming back from the server (wrong login, inactive account)
    if (serverMsg && serverMsg.dataset.message) {
        showMessage(serverMsg.dataset.message, userBox);
    } else {
        userBox.focus();
    }
})();
