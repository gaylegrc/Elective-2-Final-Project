// Payroll page: employee search, GROSS/NET INCOME buttons, prompts and Cancel.
(function () {
    var form = document.getElementById("pay_form");
    var focusAfter = null;
    var loadedEmp = form.getAttribute("data-loaded-emp") || "";   // employee number currently shown
    var editing = form.getAttribute("data-editing") === "1";      // a saved payroll record is open

    function byId(id) { return document.getElementById(id); }

    // Number boxes the user types in, split by earnings vs. other deductions
    var INCOME_INPUT_IDS = ["basic_rate", "basic_hours", "honor_rate", "honor_hours", "other_rate", "other_hours"];
    var DEDUCTION_INPUT_IDS = ["sss_loan", "pagibig_loan", "fs_deposit", "fs_loan", "salary_loan", "other_loans"];
    var INPUT_IDS = INCOME_INPUT_IDS.concat(DEDUCTION_INPUT_IDS);

    // Grey boxes that are computed
    var COMPUTED_IDS = ["basic_income", "honor_income", "other_income", "gross_income",
                        "sss", "philhealth", "pagibig", "income_tax", "total_deductions", "net_income"];
    // Employee information boxes (filled by SEARCH)
    var INFO_IDS = ["first_name", "middle_name", "last_name", "civil_status", "qualified_dependents_status",
                    "employee_status", "designation", "department"];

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
    $("#messageModal").on("hidden.bs.modal", function () {
        if (focusAfter) { focusAfter.focus(); }
    });

    function money(n) { return Number(n).toFixed(2); }
    function clearBoxes(ids) { ids.forEach(function (id) { byId(id).value = ""; }); }
    function clearComputed() { clearBoxes(COMPUTED_IDS); }

    // ---- Income / Cut Off = rate x hours (shown while typing) ----
    function showIncome(rateId, hoursId, incomeId) {
        var r = byId(rateId).value, h = byId(hoursId).value;
        byId(incomeId).value = (r !== "" || h !== "") ? money((parseFloat(r) || 0) * (parseFloat(h) || 0)) : "";
    }
    function updateIncomes() {
        showIncome("basic_rate", "basic_hours", "basic_income");
        showIncome("honor_rate", "honor_hours", "honor_income");
        showIncome("other_rate", "other_hours", "other_income");
    }

    // Changing earnings invalidates gross income, statutory contributions, and net income
    INCOME_INPUT_IDS.forEach(function (id) {
        byId(id).addEventListener("input", function () {
            var keep = ["basic_income", "honor_income", "other_income"];
            clearBoxes(COMPUTED_IDS.filter(function (c) { return keep.indexOf(c) === -1; }));
            updateIncomes();
        });
    });

    // Changing loans/other deductions keeps gross income & statutory contributions,
    // clearing only total deductions and net income until NET INCOME is clicked
    DEDUCTION_INPUT_IDS.forEach(function (id) {
        byId(id).addEventListener("input", function () {
            clearBoxes(["total_deductions", "net_income"]);
        });
    });

    // ---- Employee info ----
    function clearEmployee() {
        clearBoxes(INFO_IDS);
        byId("photo_preview").src = byId("photo_preview").getAttribute("data-default");
        loadedEmp = "";
    }
    function fillEmployee(e) {
        INFO_IDS.forEach(function (id) { byId(id).value = e[id] || ""; });
        byId("photo_preview").src = e.photo || byId("photo_preview").getAttribute("data-default");
        loadedEmp = e.employee_number;
        if (byId("paydate").value === "" && e.paydate) { byId("paydate").value = e.paydate; }
    }

    // Typing another employee number forgets the employee shown
    byId("employee_number").addEventListener("input", function () {
        if (byId("employee_number").value.trim() !== loadedEmp) { clearEmployee(); }
    });

    function postForm(url, data) {
        return fetch(url, { method: "POST", body: data, credentials: "same-origin" })
            .then(function (res) { return res.json(); });
    }

    // ---- SEARCH button ----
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

    // ---- GROSS INCOME / NET INCOME buttons ----
    function compute(showNet) {
        var data = new FormData();
        INPUT_IDS.forEach(function (id) { data.append(id, byId(id).value); });
        postForm("../php/payroll_compute.php", data)
            .then(function (res) {
                if (!res.ok) {
                    showMessage(res.message || "The payroll could not be computed.", "error");
                    return;
                }
                var v = res.values;
                if (v.gross_income <= 0) {
                    showMessage("Please enter at least one income (rate per hour and number of hours).", "error", byId("basic_rate"));
                    return;
                }
                byId("basic_income").value = money(v.basic_income);
                byId("honor_income").value = money(v.honorarium_income);
                byId("other_income").value = money(v.other_income);
                byId("gross_income").value = money(v.gross_income);
                byId("sss").value = money(v.sss);
                byId("philhealth").value = money(v.philhealth);
                byId("pagibig").value = money(v.pagibig);
                byId("income_tax").value = money(v.income_tax);
                if (showNet) {
                    byId("total_deductions").value = money(v.total_deductions);
                    byId("net_income").value = money(v.net_income);
                    if (v.net_income < 0) {
                        showMessage("The total deductions are more than the gross income.", "error");
                    }
                }
            })
            .catch(function () {
                showMessage("Could not reach the server. Please try again.", "error");
            });
    }
    byId("gross_button").addEventListener("click", function () { compute(false); });
    byId("net_button").addEventListener("click", function () { compute(true); });

    // ---- SAVE / UPDATE: check everything before the form is sent ----
    function problemBeforeSending() {
        if (!loadedEmp) { return ["Please search for an employee first.", byId("employee_number")]; }
        if (byId("paydate").value === "") { return ["Please enter the pay date.", byId("paydate")]; }
        if (byId("net_income").value === "") {
            return ["Please click GROSS INCOME and NET INCOME to compute the payroll first.", null];
        }
        if (parseFloat(byId("net_income").value) < 0) {
            return ["The total deductions cannot be more than the gross income.", null];
        }
        return null;
    }
    byId("save_button").addEventListener("click", function (e) {
        var problem = null;
        if (editing) {
            problem = ["This payroll record is already saved. Click UPDATE to change it, or CANCEL to start a new payroll.", null];
        } else {
            problem = problemBeforeSending();
        }
        if (problem) { e.preventDefault(); showMessage(problem[0], "error", problem[1]); }
    });
    byId("update_button").addEventListener("click", function (e) {
        var problem = null;
        if (!editing) {
            problem = ["Open a saved payroll record from the Payroll Report first, then click UPDATE.", null];
        } else {
            problem = problemBeforeSending();
        }
        if (problem) { e.preventDefault(); showMessage(problem[0], "error", problem[1]); }
    });

    // ---- CANCEL: clear all boxes (nothing is saved) ----
    byId("cancel_button").addEventListener("click", function () {
        var box = byId("employee_number");
        box.value = "";
        box.removeAttribute("readonly");
        byId("paydate").value = "";
        byId("record_id").value = "";
        INPUT_IDS.forEach(function (id) { byId(id).value = ""; });
        clearComputed();
        clearEmployee();
        editing = false;
        var notice = document.querySelector(".edit_notice");
        if (notice) { notice.parentNode.removeChild(notice); }
        if (window.history && history.replaceState) { history.replaceState(null, "", "payroll.php"); }
        box.focus();
    });

    // ---- Message from the server (Saved successfully / errors) ----
    var serverMsg = byId("page_message");
    if (serverMsg && serverMsg.dataset.message) {
        showMessage(serverMsg.dataset.message, serverMsg.dataset.type);
    } else if (!editing) {
        byId("employee_number").focus();
    }
})();