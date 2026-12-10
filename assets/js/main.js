
// =====================================
// VELORA - MAIN JAVASCRIPT
// =====================================

document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // HELPERS
    // =====================================

    const select = (selector, parent = document) =>
        parent.querySelector(selector);

    const selectAll = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];


    // =====================================
    // MOBILE NAVIGATION
    // =====================================

    const menuToggle = select(".menu-toggle");
    const nav = select(".nav");

    const closeMenu = () => {
        if (!menuToggle || !nav) return;

        menuToggle.classList.remove("is-open");
        nav.classList.remove("is-open");

        menuToggle.setAttribute("aria-expanded", "false");
        menuToggle.setAttribute("aria-label", "Open menu");
    };

    if (menuToggle && nav) {

        menuToggle.addEventListener("click", () => {

            const isOpen = menuToggle.classList.toggle("is-open");

            nav.classList.toggle("is-open", isOpen);

            menuToggle.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

            menuToggle.setAttribute(
                "aria-label",
                isOpen ? "Close menu" : "Open menu"
            );

        });

        selectAll(".nav-link", nav).forEach(link => {
            link.addEventListener("click", closeMenu);
        });

        document.addEventListener("keydown", event => {
            if (event.key === "Escape") closeMenu();
        });

    }


    // =====================================
    // PRODUCT FILTERS
    // =====================================

    const filterButtons = selectAll(".category-btn");
    const productCards = selectAll(".product-card");

    filterButtons.forEach(button => {

        button.addEventListener("click", () => {

            const filter = button.dataset.filter;

            filterButtons.forEach(item => {
                item.classList.toggle("active", item === button);
            });

            productCards.forEach(card => {

                const category = card.dataset.category;

                const isVisible =
                    filter === "all" || category === filter;

                card.classList.toggle("is-hidden", !isVisible);

            });

        });

    });


    // =====================================
    // FAVORITES
    // =====================================

    const FAVORITES_KEY = "velora_favorites";

    const getFavorites = () => {

        try {
            const saved = JSON.parse(
                localStorage.getItem(FAVORITES_KEY) || "[]"
            );

            return Array.isArray(saved) ? saved : [];

        } catch {
            return [];
        }

    };

    const saveFavorites = favorites => {
        localStorage.setItem(
            FAVORITES_KEY,
            JSON.stringify(favorites)
        );
    };

    const updateFavoriteButtons = () => {

        const favorites = getFavorites();

        selectAll(".product-card").forEach(card => {

            const button = select(".favorite-btn", card);
            const productId = select(".add-cart", card)?.dataset.productId;

            if (!button || !productId) return;

            const isFavorite = favorites.includes(productId);

            button.classList.toggle("is-favorite", isFavorite);

            button.textContent = isFavorite ? "♥" : "♡";

            button.setAttribute(
                "aria-label",
                isFavorite
                    ? "Remove from favorites"
                    : "Add to favorites"
            );

        });

    };

    selectAll(".favorite-btn").forEach(button => {

        button.addEventListener("click", () => {

            const card = button.closest(".product-card");

            const productId = select(".add-cart", card)?.dataset.productId;

            if (!productId) return;

            let favorites = getFavorites();

            if (favorites.includes(productId)) {

                favorites = favorites.filter(id => id !== productId);

            } else {

                favorites.push(productId);

            }

            saveFavorites(favorites);
            updateFavoriteButtons();

        });

    });

    updateFavoriteButtons();


    // =====================================
    // SHOPPING BAG - PHP SESSION
    // =====================================

    selectAll(".add-cart").forEach(button => {

        button.addEventListener("click", () => {

            const productId = button.dataset.productId;

            if (!productId) return;

            const form = document.createElement("form");

            form.method = "POST";
            form.action = "cart.php";
            form.hidden = true;

            const fields = {
                action: "add",
                product_id: productId
            };

            Object.entries(fields).forEach(([name, value]) => {

                const input = document.createElement("input");

                input.type = "hidden";
                input.name = name;
                input.value = value;

                form.appendChild(input);

            });

            document.body.appendChild(form);

            form.submit();

        });

    });


    // =====================================
    // NEWSLETTER
    // =====================================

    const newsletterForm = select("#newsletter-form");
    const newsletterMessage = select(".newsletter-message");

    if (newsletterForm && newsletterMessage) {

        newsletterForm.addEventListener("submit", event => {

            event.preventDefault();

            const emailInput = select(
                'input[name="email"]',
                newsletterForm
            );

            if (!emailInput || !emailInput.checkValidity()) {
                emailInput?.reportValidity();
                return;
            }

            newsletterMessage.textContent =
                "Thank you for joining the VELORA letter.";

            newsletterForm.reset();

        });

    }


    // =====================================
    // SMOOTH SCROLL
    // =====================================

    selectAll('a[href^="#"]').forEach(link => {

        link.addEventListener("click", event => {

            const targetId = link.getAttribute("href");

            if (!targetId || targetId === "#") return;

            const target = select(targetId);

            if (!target) return;

            event.preventDefault();

            target.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

        });

    });


    // =====================================
    // FOOTER YEAR
    // =====================================

    console.log("VELORA initialized successfully.");

});
