
document.addEventListener("DOMContentLoaded", () => {

    const productContainer = document.getElementById("featured-products");

    async function loadFeaturedProducts() {

        if (!productContainer) return;

        productContainer.innerHTML =
            '<p class="loading-message">Loading products... / Memuatkan produk...</p>';

        try {

            const response = await fetch("api_products.php");

            if (!response.ok) {
                throw new Error("Unable to retrieve products");
            }

            const result = await response.json();

            // FIX: Products are at the top level of the JSON response
            if (!result.success || !Array.isArray(result.products)) {
                throw new Error("Invalid product data");
            }

            const products = result.products.slice(0, 4);

            if (products.length === 0) {
                productContainer.innerHTML =
                    "<p>No products available / Tiada produk tersedia.</p>";
                return;
            }

            productContainer.innerHTML = products.map(product => {

                const name = escapeHTML(product.product_name);
                const price = Number(product.price).toFixed(2);

                const image = product.image
                    ? "images/" + encodeURIComponent(product.image)
                    : "images/no-image.png";

                return `
                    <article class="product-card">

                        <img src="${image}"
                             alt="${name}"
                             onerror="this.onerror=null; this.style.display='none';">

                        <div class="product-info">

                            <p>${escapeHTML(product.category_name || "")}</p>

                            <h3>${name}</h3>

                            <p class="product-price">RM ${price}</p>

                            <a href="product_details.php?id=${encodeURIComponent(product.product_id)}"
                               class="secondary-button">
                                View Product / Lihat Produk
                            </a>

                        </div>

                    </article>
                `;

            }).join("");

        } catch (error) {

            console.error("Product loading error:", error);

            productContainer.innerHTML =
                '<p class="loading-message">Unable to load products. Please try again later. / Produk gagal dimuatkan.</p>';
        }
    }

    // Prevent HTML injection
    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, character => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[character]);

    }

    loadFeaturedProducts();

});
