
document.addEventListener('DOMContentLoaded', () => {

    // HTML elements
    const productGrid = document.getElementById('product-grid');
    const productCount = document.getElementById('product-count');
    const pagination = document.getElementById('pagination');

    const searchInput = document.getElementById('search-input');
    const categoryFilter = document.getElementById('category-filter');
    const minPriceInput = document.getElementById('min-price');
    const maxPriceInput = document.getElementById('max-price');
    const sortFilter = document.getElementById('sort-filter');

    let currentPage = 1;
    const productsPerPage = 8;
    let searchTimer;

    // Prevent HTML injection when displaying database values
    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    // Populate category dropdown
    function displayCategories(categories) {

        const selectedCategory = categoryFilter.value;

        categoryFilter.innerHTML =
            '<option value="">All Categories / Semua Kategori</option>';

        categories.forEach(category => {

            const option = document.createElement('option');

            option.value = category.category_id;
            option.textContent = category.category_name;

            categoryFilter.appendChild(option);
        });

        categoryFilter.value = selectedCategory;
    }

    // Display products
    function displayProducts(products) {

        if (!products || products.length === 0) {
            productGrid.innerHTML = `
                <p class="no-products">
                    No products found. / Tiada produk dijumpai.
                </p>
            `;
            return;
        }

        productGrid.innerHTML = products.map(product => {

            const productId = encodeURIComponent(product.product_id);
            const imageName = String(product.image ?? '')
                .replace(/^.*[\\/]/, '');

            const imageHTML = imageName
                ? `
                    <img
                        src="images/${encodeURIComponent(imageName)}"
                        alt="${escapeHTML(product.product_name)}"
                        class="product-image"
                        onerror="this.style.display='none'"
                    >
                `
                : '<div class="product-image-placeholder">No Image</div>';

            return `
                <div class="product-card">

                    <a href="product_details.php?id=${productId}">
                        ${imageHTML}
                    </a>

                    <p class="product-category">
                        ${escapeHTML(product.category_name)}
                    </p>

                    <h3 class="product-name">
                        ${escapeHTML(product.product_name)}
                    </h3>

                    <p class="product-price">
                        RM ${Number(product.price).toFixed(2)}
                    </p>

                    <p class="product-stock">
                        Stock / Stok: ${Number(product.stock)}
                    </p>

                    <a
                        href="product_details.php?id=${productId}"
                        class="product-button"
                    >
                        View Product / Lihat Produk
                    </a>

                </div>
            `;

        }).join('');
    }

    // Display pagination
    function displayPagination(current, total) {

        pagination.innerHTML = '';

        if (total <= 1) {
            return;
        }

        const createButton = (label, page, disabled, active = false) => {

            const button = document.createElement('button');

            button.textContent = label;
            button.disabled = disabled;

            if (active) {
                button.classList.add('active');
            }

            button.addEventListener('click', () => {
                currentPage = page;
                loadProducts();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            pagination.appendChild(button);
        };

        createButton('← Previous', current - 1, current === 1);

        for (let page = 1; page <= total; page++) {
            createButton(
                String(page),
                page,
                page === current,
                page === current
            );
        }

        createButton('Next →', current + 1, current === total);
    }

    // Fetch products without refreshing the page
    async function loadProducts() {

        productGrid.innerHTML =
            '<p>Loading products... / Memuatkan produk...</p>';

        try {

            // Determine sorting
        const selectedSort = sortFilter.value;

        let sort = 'name';
        let direction = 'ASC';

    switch (selectedSort) {
    case 'price_asc':
        sort = 'price';
        direction = 'ASC';
        break;

    case 'price_desc':
        sort = 'price';
        direction = 'DESC';
        break;

    case 'newest':
        sort = 'newest';
        direction = 'DESC';
        break;

    default:
        sort = 'name';
        direction = 'ASC';
}

        // Send filters to PHP API
        const params = new URLSearchParams({
         keyword: searchInput.value.trim(),
            category_id: categoryFilter.value,
        min_price: minPriceInput.value,
        max_price: maxPriceInput.value,
        sort: sort,
        direction: direction,
        page: currentPage,
        per_page: productsPerPage
                });

            const response = await fetch(
                `api_products.php?${params.toString()}`,
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to load products.');
            }

            // Update categories
            displayCategories(data.categories);

            // Update product cards
            displayProducts(data.products);

            // Update product count
            productCount.textContent =
                `Showing ${data.total_products} products / Memaparkan produk`;

            // Update pagination
            displayPagination(
                data.current_page,
                data.total_pages
            );

        } catch (error) {

            console.error('Product loading error:', error);

            productGrid.innerHTML = `
                <p class="error-message">
                    ${escapeHTML(error.message)}
                </p>
            `;

            productCount.textContent = '';
            pagination.innerHTML = '';
        }
    }

    // Search products with a short delay
    searchInput.addEventListener('input', () => {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            currentPage = 1;
            loadProducts();
        }, 400);

    });

    // Category filtering
    categoryFilter.addEventListener('change', () => {
        currentPage = 1;
        loadProducts();
    });

    // Price filtering
    minPriceInput.addEventListener('change', () => {
        currentPage = 1;
        loadProducts();
    });

    maxPriceInput.addEventListener('change', () => {
        currentPage = 1;
        loadProducts();
    });

    // Sorting
    sortFilter.addEventListener('change', () => {
        currentPage = 1;
        loadProducts();
    });

    // Initial product loading
    loadProducts();

});
