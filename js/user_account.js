// User Account page: employee search, prompts for each box, Delete confirmation, Cancel.
(function () {
    var form = document.getElementById("acct_form");
    var focusAfter = null;
    var loadedEmp = form.getAttribute("data-loaded-emp") || "";   // employee number currently shown
    var editing = form.getAttribute("data-editing") === "1";      // a saved account is open

    function byId(id) { return document.getElementById(id); }

    var INFO_IDS = ["first_name", "middle_name", "last_name", "suffix", "department", "designation"];
    var TYPE_BOXES = ["username", "password", "confirm_password"];

    // ---- Message box: green "Success", red "Warning" or blue "Info" ----
    function showMessage(text, type, focusEl) {
        var styles = {
            success: { header: "bg-success", button: "btn-success", title: "\u2714 Success" },
            info:    { header: "bg-info",    button: "btn-info",    title: "\u2139 Info" },
            error:   { header: "bg-danger",  button: "btn-danger",  title: "\u26A0 Warning" }
        };
        var s = styles[type] || styles.error;
        byId("message_header").className = "modal-header text-white " + s.header;
        byId("message_title").textContent = s.title;
        byId("message_ok").className = "btn " + s.button;
        byId("message_text").textContent = text;
        focusAfter = focusEl || null;
        $("#messageModal").modal("show");
    }
    $("#messageModal").on("hidden.bs.modal", function () {
        if (focusAfter) { focusAfter.focus(); }
    });

    // ---- Employee information ----
    function clearEmployee() {
        INFO_IDS.forEach(function (id) { byId(id).value = ""; });
        byId("photo_preview").src = byId("photo_preview").getAttribute("data-default");
        loadedEmp = "";
    }
    function fillEmployee(e) {
        INFO_IDS.forEach(function (id) { byId(id).value = e[id] || ""; });
        byId("photo_preview").src = e.photo || byId("photo_preview").getAttribute("data-default");
        loadedEmp = e.employee_number;
    }
    // Typing another employee number forgets the employee shown
    byId("employee_number").addEventListener("input", function () {
        if (byId("employee_number").value.trim() !== loadedEmp) { clearEmployee(); }
    });

    // ---- SEARCH button (also Enter in the employee number box) ----
    function searchEmployee() {
        var box = byId("employee_number");
        var no = box.value.trim();
        if (no === "") {
            showMessage("Please enter the employee number.", "error", box);
            return;
        }
        fetch("../php/payroll_lookup.php?emp=" + encodeURIComponent(no), { credentials: "same-origin" })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (box.value.trim() !== no) { return; }       // the box changed meanwhile: ignore this answer
                if (data.found) {
                    fillEmployee(data.employee);
                } else {
                    clearEmployee();
                    showMessage(data.message || "Employee not found.", "error", box);
                }
            })
            .catch(function () {
                showMessage("Could not reach the server. Please try again.", "error", box);
            });
    }
    byId("search_button").addEventListener("click", searchEmployee);
    byId("employee_number").addEventListener("keydown", function (e) {
        if (e.key === "Enter") { e.preventDefault(); searchEmployee(); }   // Enter = SEARCH, not Save
    });

    // ---- Checks before the form is sent (same order and rules as the server) ----
    function problemBeforeSaving() {
        var username = byId("username").value.trim();
        var pw = byId("password").value, pw2 = byId("confirm_password").value;
        if (!loadedEmp) {
            return ["Please enter the employee number and click SEARCH to load the employee.", byId("employee_number")];
        }
        if (username === "") { return ["Please enter the username.", byId("username")]; }
        if (!/^[A-Za-z0-9._-]{3,50}$/.test(username)) {
            return ["The username must be 3 to 50 characters: letters, numbers, dots, underscores or hyphens.", byId("username")];
        }
        if (!editing && pw === "") { return ["Please enter the password.", byId("password")]; }
        if (pw !== "" && (pw.length < 8 || pw.length > 72)) { return ["The password must be 8 to 72 characters.", byId("password")]; }
        if ((!editing || pw !== "" || pw2 !== "") && pw2 === "") { return ["Please confirm the password.", byId("confirm_password")]; }
        if ((!editing || pw !== "" || pw2 !== "") && pw !== pw2) { return ["The passwords do not match.", byId("confirm_password")]; }
        if (byId("user_type").value === "") { return ["Please select the user type.", byId("user_type")]; }
        if (byId("user_status").value === "") { return ["Please select the user status.", byId("user_status")]; }
        return null;
    }
    byId("save_button").addEventListener("click", function (e) {
        var problem = problemBeforeSaving();
        if (problem) { e.preventDefault(); showMessage(problem[0], "error", problem[1]); }
    });

    // ---- DELETE: needs an open account and a confirmation ----
    byId("delete_button").addEventListener("click", function (e) {
        if (!editing) {
            e.preventDefault();
            showMessage("Open a saved account from the User Account Report first, then click DELETE.", "error");
            return;
        }
        if (!window.confirm("Are you sure you want to delete the account \"" + byId("username").value + "\"?")) {
            e.preventDefault();
        }
    });

    // ---- CANCEL: clear every field (nothing is saved) ----
    byId("cancel_button").addEventListener("click", function () {
        var box = byId("employee_number");
        box.value = "";
        box.removeAttribute("readonly");
        TYPE_BOXES.forEach(function (id) { byId(id).value = ""; });
        byId("user_type").value = byId("user_type").getAttribute("data-default") || "";
        byId("user_status").value = byId("user_status").getAttribute("data-default") || "";
        byId("record_id").value = "";
        clearEmployee();
        editing = false;
        var notice = document.querySelector(".edit_notice");
        if (notice) { notice.parentNode.removeChild(notice); }
        if (window.history && history.replaceState) { history.replaceState(null, "", "user_account.php"); }
        showMessage("All fields have been cleared.", "info", box);
    });

    // ---- Message from the server (Saved / Updated / Deleted successfully, or an error) ----
    var serverMsg = byId("page_message");
    if (serverMsg && serverMsg.dataset.message) {
        showMessage(serverMsg.dataset.message, serverMsg.dataset.type);
    } else if (!editing) {
        byId("username").focus();
    }
})();
