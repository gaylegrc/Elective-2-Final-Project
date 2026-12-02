// Shared by the Employee, Payroll, POS Sales and User Account reports: clicking a row opens that
// record on its own page; the search box gets the cursor when it is empty.
(function () {
    var rows = document.querySelectorAll(".emp_row");

    Array.prototype.forEach.call(rows, function (row) {
        function openEmployee() {
            window.location.href = row.getAttribute("data-href");
        }
        row.addEventListener("click", function (e) {
            // The employee number is a real link: let the browser handle it
            if (e.target.closest && e.target.closest("a")) { return; }
            openEmployee();
        });
        row.addEventListener("keydown", function (e) {
            if (e.key === "Enter") { openEmployee(); }
        });
    });

    // Cursor in the search box when the report has no search text yet
    var box = document.querySelector(".search_form input[type=\"text\"]");
    if (box && box.value === "") { box.focus(); }
})();
