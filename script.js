document.addEventListener("DOMContentLoaded", () => {
    // =========================================
    // SNAPNSHOP - DATABASE PRODUCT CATALOG
    // =========================================

    const products = Array.isArray(window.DB_PRODUCTS)
        ? window.DB_PRODUCTS
        : [];

    let cart = [];

    const TAX_RATE = 0.08875;

    // =========================================
    // HTML ELEMENTS
    // =========================================

    const productGrid = document.getElementById("productGrid");
    const searchInput = document.getElementById("searchInput");
    const categoryFilter = document.getElementById("categoryFilter");
    const sortSelect = document.getElementById("sortSelect");

    const cartItems = document.getElementById("cartItems");
    const subtotalElement = document.getElementById("subtotal");
    const taxElement = document.getElementById("tax");
    const totalElement = document.getElementById("total");
    const checkoutBtn = document.getElementById("checkoutBtn");

    const checkoutFormContainer = document.getElementById(
        "checkoutFormContainer"
    );

    const checkoutForm = document.getElementById("checkoutForm");
    const placeOrderBtn = document.getElementById("placeOrderBtn");
    const checkoutMessage = document.getElementById("checkoutMessage");

    // =========================================
    // HELPER FUNCTIONS
    // =========================================

    function escapeHTML(value) {
        return String(value ?? "").replace(/[&<>"']/g, character => {
            const entities = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return entities[character];
        });
    }

    function formatPrice(price) {
        return Number(price).toLocaleString("en-US", {
            style: "currency",
            currency: "USD"
        });
    }

    function getProduct(productId) {
        return products.find(product =>
            Number(product.id) === Number(productId)
        );
    }

    // =========================================
    // DISPLAY PRODUCTS
    // =========================================

    function displayProducts(productList = products) {
        if (!productGrid) return;

        if (productList.length === 0) {
            productGrid.innerHTML = `
                <p class="empty-message">
                    No products found. Please check back soon.
                </p>
            `;
            return;
        }

        productGrid.innerHTML = productList.map(product => {
            const stock = Number(product.stock) || 0;
            const outOfStock = stock <= 0;

            const image = product.image
                ? escapeHTML(product.image)
                : "";

            return `
                <div class="product-card">

                    <img
                        src="${image}"
                        alt="${escapeHTML(product.name)}"
                        class="product-image"
                        loading="lazy"
                        onerror="this.style.display='none'"
                    >

                    <div class="product-info">

                        <p class="product-category">
                            ${escapeHTML(product.category)}
                        </p>

                        <h3>${escapeHTML(product.name)}</h3>

                        <p class="product-description">
                            ${escapeHTML(product.description || "")}
                        </p>

                        <p class="product-price">
                            ${formatPrice(product.price)}
                        </p>

                        <p class="product-stock">
                            ${outOfStock ? "Out of stock" : `${stock} available`}
                        </p>

                        <button
                            type="button"
                            class="add-to-cart"
                            data-action="add"
                            data-id="${Number(product.id)}"
                            ${outOfStock ? "disabled" : ""}
                        >
                            ${outOfStock ? "Out of Stock" : "Add to Cart"}
                        </button>

                    </div>
                </div>
            `;
        }).join("");
    }

    // =========================================
    // SEARCH PRODUCTS
    // =========================================

    function searchProducts() {
        const searchTerm = searchInput
            ? searchInput.value.toLowerCase().trim()
            : "";

        const filteredProducts = products.filter(product => {
            return (
                String(product.name).toLowerCase().includes(searchTerm) ||
                String(product.category).toLowerCase().includes(searchTerm) ||
                String(product.description || "").toLowerCase().includes(searchTerm)
            );
        });

        filterAndSort(filteredProducts);
    }

    // =========================================
    // CATEGORY FILTER AND SORTING
    // =========================================

    function filterAndSort(productList = products) {
        let filteredProducts = [...productList];

        const selectedCategory = categoryFilter
            ? categoryFilter.value
            : "all";

        if (selectedCategory !== "all") {
            filteredProducts = filteredProducts.filter(product =>
                product.category === selectedCategory
            );
        }

        const sortValue = sortSelect ? sortSelect.value : "default";

        switch (sortValue) {
            case "low-to-high":
                filteredProducts.sort((a, b) => a.price - b.price);
                break;

            case "high-to-low":
                filteredProducts.sort((a, b) => b.price - a.price);
                break;

            case "name":
                filteredProducts.sort((a, b) =>
                    a.name.localeCompare(b.name)
                );
                break;
        }

        displayProducts(filteredProducts);
    }

    // =========================================
    // ADD TO CART
    // =========================================

    function addToCart(productId) {
        const product = getProduct(productId);

        if (!product) {
            alert("Product could not be found.");
            return;
        }

        const availableStock = Number(product.stock) || 0;

        if (availableStock <= 0) {
            alert("Sorry, this product is out of stock.");
            return;
        }

        const existingItem = cart.find(item =>
            Number(item.id) === Number(productId)
        );

        if (existingItem) {
            if (existingItem.quantity >= availableStock) {
                alert("You have reached the available stock limit.");
                return;
            }

            existingItem.quantity++;
        } else {
            cart.push({
                id: Number(product.id),
                name: product.name,
                price: Number(product.price),
                image: product.image,
                stock: availableStock,
                quantity: 1
            });
        }

        renderCart();
    }

    // =========================================
    // REMOVE FROM CART
    // =========================================

    function removeFromCart(productId) {
        cart = cart.filter(item =>
            Number(item.id) !== Number(productId)
        );

        renderCart();
    }

    // =========================================
    // UPDATE QUANTITY
    // =========================================

    function updateQuantity(productId, change) {
        const item = cart.find(item =>
            Number(item.id) === Number(productId)
        );

        if (!item) return;

        const newQuantity = item.quantity + change;

        if (newQuantity <= 0) {
            removeFromCart(productId);
            return;
        }

        if (newQuantity > item.stock) {
            alert("You have reached the available stock limit.");
            return;
        }

        item.quantity = newQuantity;

        renderCart();
    }

    // =========================================
    // DISPLAY CART
    // =========================================

    function renderCart() {
        if (!cartItems) return;

        if (cart.length === 0) {
            cartItems.innerHTML = `
                <p>Your cart is currently empty.</p>
            `;

            calculateTotals();
            return;
        }

        cartItems.innerHTML = cart.map(item => `
            <div class="cart-item">

                <div class="cart-item-details">

                    <h4>${escapeHTML(item.name)}</h4>

                    <p>${formatPrice(item.price)}</p>

                    <div class="quantity-controls">

                        <button
                            type="button"
                            data-action="decrease"
                            data-id="${item.id}"
                            aria-label="Decrease quantity"
                        >−</button>

                        <span>${item.quantity}</span>

                        <button
                            type="button"
                            data-action="increase"
                            data-id="${item.id}"
                            aria-label="Increase quantity"
                        >+</button>

                    </div>

                    <p>
                        Item total:
                        ${formatPrice(item.price * item.quantity)}
                    </p>

                </div>

                <button
                    type="button"
                    class="remove-item"
                    data-action="remove"
                    data-id="${item.id}"
                >
                    Remove
                </button>

            </div>
        `).join("");

        calculateTotals();
    }

    // =========================================
    // CALCULATE TOTALS
    // =========================================

    function calculateTotals() {
        const subtotal = cart.reduce((sum, item) => {
            return sum + item.price * item.quantity;
        }, 0);

        const tax = subtotal * TAX_RATE;
        const total = subtotal + tax;

        if (subtotalElement) {
            subtotalElement.textContent = formatPrice(subtotal);
        }

        if (taxElement) {
            taxElement.textContent = formatPrice(tax);
        }

        if (totalElement) {
            totalElement.textContent = formatPrice(total);
        }
    }

    // =========================================
    // PRODUCT BUTTON EVENTS
    // =========================================

    if (productGrid) {
        productGrid.addEventListener("click", event => {
            const button = event.target.closest("[data-action='add']");

            if (!button || button.disabled) return;

            addToCart(Number(button.dataset.id));
        });
    }

    // =========================================
    // CART BUTTON EVENTS
    // =========================================

    if (cartItems) {
        cartItems.addEventListener("click", event => {
            const button = event.target.closest("[data-action]");

            if (!button) return;

            const productId = Number(button.dataset.id);
            const action = button.dataset.action;

            if (action === "increase") {
                updateQuantity(productId, 1);
            }

            if (action === "decrease") {
                updateQuantity(productId, -1);
            }

            if (action === "remove") {
                removeFromCart(productId);
            }
        });
    }

    // =========================================
    // SEARCH, CATEGORY AND SORT EVENTS
    // =========================================

    if (searchInput) {
        searchInput.addEventListener("input", searchProducts);
    }

    if (categoryFilter) {
        categoryFilter.addEventListener("change", searchProducts);
    }

    if (sortSelect) {
        sortSelect.addEventListener("change", searchProducts);
    }

    // =========================================
    // REAL CHECKOUT
    // =========================================

    function checkout() {
        if (cart.length === 0) {
            alert("Your shopping cart is empty!");
            return;
        }

        if (!checkoutFormContainer) {
            alert("Checkout form could not be found.");
            return;
        }

        checkoutFormContainer.hidden = false;

        checkoutFormContainer.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    }

    if (checkoutBtn) {
        checkoutBtn.addEventListener("click", checkout);
    }

    // =========================================
    // SUBMIT CUSTOMER ORDER
    // =========================================

    if (checkoutForm) {
        checkoutForm.addEventListener("submit", async event => {
            event.preventDefault();

            if (cart.length === 0) {
                alert("Your shopping cart is empty!");
                return;
            }

            if (!placeOrderBtn || !checkoutMessage) {
                alert("Checkout form is missing required elements.");
                return;
            }

            placeOrderBtn.disabled = true;
            placeOrderBtn.textContent = "Processing Order...";

            checkoutMessage.textContent = "";
            checkoutMessage.style.color = "";

            const formData = new FormData(checkoutForm);
            const customer = Object.fromEntries(formData.entries());

            const order = {
                customer: customer,
                items: cart.map(item => ({
                    id: Number(item.id),
                    quantity: Number(item.quantity)
                }))
            };

            try {
                const response = await fetch("checkout.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(order)
                });

                let result;

                try {
                    result = await response.json();
                } catch {
                    throw new Error(
                        "The server returned an invalid response. Check checkout.php and db.php."
                    );
                }

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || "Unable to place your order."
                    );
                }

                alert(
                    "Thank you for shopping with SNAPNSHOP!\n\n" +
                    "Order Number: " + result.order_number + "\n" +
                    "Total: " + formatPrice(result.total)
                );

                cart = [];

                checkoutForm.reset();

                checkoutFormContainer.hidden = true;

                renderCart();

                // Reload products to show updated stock.
                window.location.reload();

            } catch (error) {
                checkoutMessage.textContent = error.message;
                checkoutMessage.style.color = "red";

            } finally {
                placeOrderBtn.disabled = false;
                placeOrderBtn.textContent = "Place Order";
            }
        });
    }

    // =========================================
    // INITIALIZE STORE
    // =========================================

    displayProducts();
    renderCart();

    console.log("SNAPNSHOP initialized successfully.");
    console.log("Products loaded from PostgreSQL:", products.length);
});