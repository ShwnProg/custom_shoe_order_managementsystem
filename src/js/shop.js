(function () {
    "use strict";

    const shop = document.querySelector(".shop-page");
    if (!shop) return;

    shop.querySelectorAll(".product-card__cart").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const link = form
                .closest(".product-card")
                .querySelector(".product-card__name a");
            if (link) window.location.href = link.href;
        });
    });

    const filters = Array.from(shop.querySelectorAll("[data-category-filter]"));
    const searchForm = shop.querySelector(".shop-search");
    const searchInput = shop.querySelector(".shop-search input[type='search']");
    const products = Array.from(
        shop.querySelectorAll(".product-card[data-category]"),
    );
    const count = shop.querySelector(".ready-pairs__count");

    if (!filters.length || !searchInput || !products.length) return;

    function normalize(value) {
        return String(value || "")
            .trim()
            .toLowerCase()
            .replace(/[-_]+/g, " ")
            .replace(/\s+/g, " ");
    }

    const supportedCategories = new Set(
        filters.map(function (filter) {
            return normalize(filter.dataset.categoryFilter);
        }),
    );
    const params = new URLSearchParams(window.location.search);
    const requestedCategory = normalize(params.get("category") || "all");
    let activeCategory = supportedCategories.has(requestedCategory)
        ? requestedCategory
        : "all";

    searchInput.value = params.get("q") || searchInput.value;

    function productSearchText(product) {
        const name =
            product.querySelector(".product-card__name")?.textContent || "";
        const category =
            product.querySelector(".product-card__meta > span:first-child")
                ?.textContent || "";
        return normalize(`${name} ${category}`);
    }

    function applyFilters(syncUrl = false) {
        const query = normalize(searchInput.value);
        let visibleCount = 0;

        products.forEach(function (product) {
            const productCategory = normalize(product.dataset.category);
            const matchesCategory =
                activeCategory === "all" || productCategory === activeCategory;
            const matchesSearch =
                !query || productSearchText(product).includes(query);
            const isVisible = matchesCategory && matchesSearch;

            product.hidden = !isVisible;
            if (isVisible) visibleCount += 1;
        });

        filters.forEach(function (filter) {
            const isActive =
                normalize(filter.dataset.categoryFilter) === activeCategory;
            filter.classList.toggle("is-active", isActive);
            if (isActive) {
                filter.setAttribute("aria-current", "page");
            } else {
                filter.removeAttribute("aria-current");
            }
            const destination = new URL(filter.href, window.location.href);
            destination.searchParams.set(
                "category",
                filter.dataset.categoryFilter,
            );
            if (searchInput.value)
                destination.searchParams.set("q", searchInput.value);
            else destination.searchParams.delete("q");
            filter.href = destination.href;
        });

        const categoryInput = searchForm?.querySelector(
            'input[name="category"]',
        );
        if (categoryInput)
            categoryInput.value = activeCategory.replace(/ /g, "-");
        if (syncUrl) {
            const url = new URL(window.location.href);
            url.searchParams.set("category", activeCategory.replace(/ /g, "-"));
            if (searchInput.value) url.searchParams.set("q", searchInput.value);
            else url.searchParams.delete("q");
            window.history.replaceState(null, "", url.href);
        }

        if (count)
            count.textContent = `${visibleCount} ${visibleCount === 1 ? "pair" : "pairs"}`;
    }

    filters.forEach(function (filter) {
        filter.addEventListener("click", function (event) {
            event.preventDefault();
            activeCategory = normalize(filter.dataset.categoryFilter) || "all";
            applyFilters(true);
        });
    });

    searchInput.addEventListener("input", () => applyFilters(true));
    searchForm?.addEventListener("submit", function (event) {
        event.preventDefault();
        applyFilters(true);
    });

    applyFilters();
})();
