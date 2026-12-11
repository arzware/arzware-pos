document.addEventListener("DOMContentLoaded", function () {
    // Item names are user-entered: never insert them as HTML.
    const escapeHtml = (value) =>
        String(value ?? "").replace(/[&<>"']/g, (c) => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
        }[c]));
    const appBase = typeof baseURL !== "undefined" ? baseURL : "";

    const updateBadge = async () => {
        try {
            const response = await fetch(
                appBase + "/item/low-stock-count?ts=" + Date.now()
            );

            if (!response.ok)
                throw new Error(`HTTP error! status: ${response.status}`);

            const data = await response.json();

            document
                .querySelectorAll(".notification-badge")
                .forEach((badge) => {
                    badge.textContent = data.count;
                    badge.style.display = data.count > 0 ? "flex" : "none";
                    badge.style.animation = "none";
                    void badge.offsetHeight;
                    badge.style.animation = null;
                });

            const lowStockItems = data.items
                .slice(0, 3)
                .map(
                    (item) =>
                        `<li class="dropdown-item border-bottom">${escapeHtml(item.name)}</li>`
                )
                .join("");

            document.querySelector("#low-stock-items").innerHTML =
                lowStockItems;
        } catch (error) {
            console.error("Error:", error);
            document
                .querySelectorAll(".notification-badge")
                .forEach((badge) => {
                    badge.textContent = "!";
                    badge.style.display = "flex";
                });
        }
    };

    updateBadge();
    setInterval(updateBadge, 15000);
    document.addEventListener("visibilitychange", updateBadge);
    window.addEventListener("focus", updateBadge);
});
