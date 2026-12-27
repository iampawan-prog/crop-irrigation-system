document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.product-autocomplete').forEach(function (widget) {
    var input = widget.querySelector('[data-product-input]');
    var productId = widget.querySelector('[data-product-id]');
    var suggestions = widget.querySelector('.product-suggestions');
    var status = widget.querySelector('[data-product-status]');
    var form = widget.closest('form');
    var categoryInput = form.querySelector('[data-category-input]');
    var type = widget.getAttribute('data-type');
    var endpoint = widget.getAttribute('data-suggestions-url');
    var requestController = null;
    var requestNumber = 0;

    function hideSuggestions() {
      suggestions.hidden = true;
      input.setAttribute('aria-expanded', 'false');
    }

    function showMessage(message) {
      suggestions.replaceChildren();
      var item = document.createElement('div');
      item.className = 'product-suggestion-message';
      item.textContent = message;
      suggestions.appendChild(item);
      suggestions.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function selectProduct(product) {
      input.value = product.product_name;
      productId.value = product.product_id;
      input.setAttribute('data-selected-id', product.product_id);
      status.textContent = 'Product selected.';
      hideSuggestions();
    }

    function addCustomProduct(name, button) {
      button.disabled = true;
      status.textContent = 'Saving custom product...';
      var body = new FormData(form);
      body.set('type', type);
      body.set('product_name', name);
      if (type === 'sale') {
        body.set('category', 'Produce');
      }

      fetch(endpoint, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (response) {
          return response.json().then(function (payload) {
            if (!response.ok) {
              throw new Error(payload.error || 'Could not save the product.');
            }
            return payload;
          });
        })
        .then(function (payload) {
          selectProduct(payload.product);
        })
        .catch(function (error) {
          status.textContent = error.message || 'Could not save the product. Please try again.';
          button.disabled = false;
        });
    }

    function renderProducts(products, query) {
      suggestions.replaceChildren();
      if (!products.length) {
        var message = document.createElement('div');
        message.className = 'product-suggestion-message';
        message.textContent = 'No matching products found.';
        suggestions.appendChild(message);

        var addButton = document.createElement('button');
        addButton.type = 'button';
        addButton.className = 'product-suggestion-add';
        addButton.textContent = 'Add "' + query + '" as a custom product';
        addButton.addEventListener('click', function () {
          addCustomProduct(query, addButton);
        });
        suggestions.appendChild(addButton);
        status.textContent = 'No products found. You can save this as a custom product.';
        suggestions.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        return;
      }

      products.forEach(function (product) {
        var option = document.createElement('button');
        option.type = 'button';
        option.className = 'product-suggestion-option';
        option.setAttribute('role', 'option');
        option.textContent = product.product_name;
        option.addEventListener('click', function () {
          selectProduct(product);
        });
        suggestions.appendChild(option);
      });
      status.textContent = products.length + ' product suggestion' + (products.length === 1 ? '' : 's') + '.';
      suggestions.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    input.addEventListener('input', function () {
      productId.value = '';
      input.removeAttribute('data-selected-id');
      var query = input.value.trim();
      if (requestController) {
        requestController.abort();
      }
      if (!query) {
        hideSuggestions();
        status.textContent = type === 'purchase'
          ? 'Select a category to search saved products.'
          : 'Type to search saved products.';
        return;
      }
      if (type === 'purchase' && !categoryInput.value) {
        showMessage('Select a category to search products.');
        return;
      }

      requestController = new AbortController();
      var currentRequest = ++requestNumber;
      status.textContent = 'Searching products...';
      var params = new URLSearchParams({ type: type, q: query });
      if (categoryInput && type === 'purchase') {
        params.set('category', categoryInput.value);
      }
      fetch(endpoint + '?' + params.toString(), {
        credentials: 'same-origin',
        signal: requestController.signal
      })
        .then(function (response) {
          return response.json().then(function (payload) {
            if (!response.ok) {
              throw new Error(payload.error || 'Could not load product suggestions.');
            }
            return payload;
          });
        })
        .then(function (payload) {
          if (currentRequest === requestNumber) {
            renderProducts(payload.products, query);
          }
        })
        .catch(function (error) {
          if (error.name !== 'AbortError' && currentRequest === requestNumber) {
            hideSuggestions();
            status.textContent = error.message || 'Could not load product suggestions.';
          }
        });
    });

    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        hideSuggestions();
      } else if (event.key === 'ArrowDown' && !suggestions.hidden) {
        var firstOption = suggestions.querySelector('button');
        if (firstOption) {
          event.preventDefault();
          firstOption.focus();
        }
      }
    });

    document.addEventListener('click', function (event) {
      if (!widget.contains(event.target)) {
        hideSuggestions();
      }
    });

    if (categoryInput) {
      categoryInput.addEventListener('change', function () {
        if (requestController) {
          requestController.abort();
          requestNumber += 1;
        }
        input.value = '';
        productId.value = '';
        input.removeAttribute('data-selected-id');
        hideSuggestions();
        status.textContent = categoryInput.value
          ? 'Type to search products in this category.'
          : 'Select a category to search saved products.';
      });
    }
  });

  function formatAmount(value) {
    return Number.isFinite(value) ? value.toFixed(2) : '0.00';
  }

  function numericValue(selector) {
    var field = document.querySelector(selector);
    return field && field.value !== '' ? Number(field.value) : 0;
  }

  var quantity = numericValue('[data-calc-quantity]');
  var costPrice = numericValue('[data-calc-cost]');
  var sellingPrice = numericValue('[data-calc-selling]');
  var purchasePrice = numericValue('[data-calc-price]');

  function updateSaleTotals() {
    var cost = quantity * costPrice;
    var revenue = quantity * sellingPrice;
    var profit = revenue - cost;
    var totalCost = document.querySelector('[data-total-cost]');
    var totalRevenue = document.querySelector('[data-total-revenue]');
    var totalProfit = document.querySelector('[data-total-profit]');
    if (!totalCost || !totalRevenue || !totalProfit) {
      return;
    }
    totalCost.textContent = formatAmount(cost);
    totalRevenue.textContent = formatAmount(revenue);
    totalProfit.textContent = formatAmount(profit);
    totalProfit.classList.toggle('text-success', profit >= 0);
    totalProfit.classList.toggle('text-danger', profit < 0);
  }

  function updatePurchaseTotal() {
    var total = document.querySelector('[data-total-amount]');
    if (total) {
      total.textContent = formatAmount(quantity * purchasePrice);
    }
  }

  var quantityField = document.querySelector('[data-calc-quantity]');
  var costField = document.querySelector('[data-calc-cost]');
  var sellingField = document.querySelector('[data-calc-selling]');
  var purchasePriceField = document.querySelector('[data-calc-price]');
  if (quantityField) {
    quantityField.addEventListener('input', function () {
      quantity = numericValue('[data-calc-quantity]');
      updateSaleTotals();
      updatePurchaseTotal();
    });
  }
  if (costField) {
    costField.addEventListener('input', function () {
      costPrice = numericValue('[data-calc-cost]');
      updateSaleTotals();
    });
  }
  if (sellingField) {
    sellingField.addEventListener('input', function () {
      sellingPrice = numericValue('[data-calc-selling]');
      updateSaleTotals();
    });
  }
  if (purchasePriceField) {
    purchasePriceField.addEventListener('input', function () {
      purchasePrice = numericValue('[data-calc-price]');
      updatePurchaseTotal();
    });
  }

  updateSaleTotals();
  updatePurchaseTotal();
});
