// Employee Registration page: message boxes, field prompts, photo preview, Cancel.
(function () {
    var form = document.getElementById("emp_form");
    var photoInput = document.getElementById("photo");
    var photoPreview = document.getElementById("photo_preview");
    var picturePathBox = document.getElementById("picture_path");
    var serverMsg = document.getElementById("page_message");
    var focusAfter = null;

    var MAX_PHOTO_BYTES = 2 * 1024 * 1024;
    var PHOTO_TYPES = ["image/jpeg", "image/png", "image/gif", "image/webp"];

    function byId(id) { return document.getElementById(id); }

    // ---- Message box (green "Success" or red "Warning") ----
    function showMessage(text, type, focusEl) {
        var ok = (type === "success");
        byId("message_header").className = "modal-header text-white " + (ok ? "bg-success" : "bg-danger");
        byId("message_title").textContent = ok ? "\u2714 Success" : "\u26A0 Warning";
        byId("message_ok").className = "btn " + (ok ? "btn-success" : "btn-danger");
        byId("message_text").textContent = text;
        focusAfter = focusEl || null;
        $("#messageModal").modal("show");
    }

    // Put the cursor back in the right box when the message box closes
    $("#messageModal").on("hidden.bs.modal", function () {
        if (focusAfter) { focusAfter.focus(); }
    });

    // ---- Field checks, in the same order as the page (same rules as the PHP) ----
    var nameRe = /^[\p{L} .'-]+$/u;
    var checks = [
        { id: "first_name",      required: "Please enter the first name.",
          test: function (v) { return nameRe.test(v) ? "" : "The first name may only contain letters, spaces, periods, apostrophes and hyphens."; } },
        { id: "middle_name",
          test: function (v) { return nameRe.test(v) ? "" : "The middle name may only contain letters, spaces, periods, apostrophes and hyphens."; } },
        { id: "last_name",       required: "Please enter the last name.",
          test: function (v) { return nameRe.test(v) ? "" : "The last name may only contain letters, spaces, periods, apostrophes and hyphens."; } },
        { id: "suffix",
          test: function (v) { return /^[A-Za-z0-9.]+$/.test(v) ? "" : "The suffix is not valid (example: Jr., Sr., III)."; } },
        { id: "date_of_birth",
          test: function (v) {
              var today = new Date();
              var iso = today.getFullYear() + "-" + ("0" + (today.getMonth() + 1)).slice(-2) + "-" + ("0" + today.getDate()).slice(-2);
              return v > iso ? "The date of birth cannot be in the future." : "";
          } },
        { id: "civil_status",    required: "Please select the civil status." },
        { id: "department",      required: "Please enter the department." },
        { id: "designation",     required: "Please enter the designation." },
        { id: "employee_status", required: "Please enter the employee status." },
        { id: "employee_number", required: "Please enter the employee number.",
          test: function (v) { return /^[A-Za-z0-9-]+$/.test(v) ? "" : "The employee number may only contain letters, numbers and hyphens."; } },
        { id: "contact_no",
          test: function (v) { return /^[0-9+()\- ]{7,20}$/.test(v) ? "" : "Please enter a valid contact number."; } },
        { id: "email",
          test: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? "" : "Please enter a valid email address."; } },
        { id: "zip_code",
          test: function (v) { return /^[A-Za-z0-9 -]{3,10}$/.test(v) ? "" : "Please enter a valid zip code."; } }
    ];

    form.addEventListener("submit", function (e) {
        for (var i = 0; i < checks.length; i++) {
            var c = checks[i];
            var el = byId(c.id);
            var v = el.value.trim();
            var msg = "";
            if (v === "") {
                if (c.required) { msg = c.required; }
            } else if (c.test) {
                msg = c.test(v);
            }
            if (msg) {
                e.preventDefault();
                showMessage(msg, "error", el);
                return;
            }
        }
    });

    // ---- Photo: check type/size and show a preview ----
    photoInput.addEventListener("change", function () {
        var file = photoInput.files && photoInput.files[0];
        if (!file) { return; }
        var problem = "";
        if (PHOTO_TYPES.indexOf(file.type) === -1) {
            problem = "Please choose a JPG, PNG, GIF or WEBP image.";
        } else if (file.size > MAX_PHOTO_BYTES) {
            problem = "The photo must be 2 MB or smaller.";
        }
        if (problem) {
            photoInput.value = "";
            showMessage(problem, "error", photoInput);
            return;
        }
        photoPreview.src = URL.createObjectURL(file);
        picturePathBox.value = "New photo: " + file.name + " (saved when you click Save)";
    });

    // ---- Cancel: clear every field (nothing is saved) ----
    function clearForm() {
        Array.prototype.forEach.call(form.elements, function (el) {
            if (el.name === "csrf" || el.type === "button" || el.type === "submit") { return; }
            if (el.tagName === "SELECT") {
                el.value = el.getAttribute("data-default") || "";
            } else {
                el.value = "";            // text, email, date, file and the hidden record id
            }
        });
        picturePathBox.value = "";
        photoPreview.src = photoPreview.getAttribute("data-default");
        // Forget which employee was open, so a page refresh starts with a blank form
        if (window.history && history.replaceState) {
            history.replaceState(null, "", "employee_registration.php");
        }
        byId("first_name").focus();
    }
    byId("cancel_button").addEventListener("click", clearForm);

    // ---- Message coming back from the server (Saved successfully / errors) ----
    if (serverMsg && serverMsg.dataset.message) {
        var type = serverMsg.dataset.type;
        showMessage(serverMsg.dataset.message, type, type === "success" ? byId("first_name") : null);
    } else {
        byId("first_name").focus();
    }
})();
