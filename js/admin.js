// Admin page: highlight the active menu item and confirm logout.
(function () {
    var frame = document.getElementById("display_area");
    var links = document.querySelectorAll(".menu a[data-files]");

    function setActive(link) {
        links.forEach(function (l) { l.classList.remove("active"); });
        if (link) { link.classList.add("active"); }
    }

    // Clicking a menu item loads its page in the display area (target="display_area")
    links.forEach(function (link) {
        link.addEventListener("click", function () { setActive(link); });
    });

    // Keep the highlight correct when the page inside the display area changes
    // by itself (e.g. clicking a report row opens Employee Registration,
    // or choosing another group on a POS page).
    frame.addEventListener("load", function () {
        try {
            var loc = frame.contentWindow.location;
            var file = loc.pathname.split("/").pop();
            var label = new URLSearchParams(loc.search).get("page");
            var found = null;
            links.forEach(function (l) {
                var match = (file === "coming_soon.php")
                    ? l.dataset.label === label
                    : l.dataset.files.split(",").indexOf(file) !== -1;
                if (match) { found = l; }
            });
            if (found) { setActive(found); }
        } catch (e) { /* page not readable: keep current highlight */ }
    });

    document.getElementById("logout_link").addEventListener("click", function (e) {
        if (!confirm("Are you sure you want to log out?")) { e.preventDefault(); }
    });
})();
