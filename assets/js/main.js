// Main JavaScript File
// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessage = document.getElementById('flashMessage');
    if (flashMessage) {
        setTimeout(function() {
            flashMessage.style.opacity = '0';
            setTimeout(function() {
                flashMessage.style.display = 'none';
            }, 500);
        }, 5000);
    }
});

// Autocomplete search functionality
function setupAutocomplete(inputId, resultsId, searchUrl) {
    const input = document.getElementById(inputId);
    const results = document.getElementById(resultsId);
    
    if (!input || !results) return;
    
    let timeout = null;
    
    input.addEventListener('input', function() {
        clearTimeout(timeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            results.classList.remove('show');
            results.innerHTML = '';
            return;
        }
        
        timeout = setTimeout(function() {
            fetch(searchUrl + '?query=' + encodeURIComponent(query) + '&ajax=1')
                .then(response => response.json())
                .then(data => {
                    displayAutocompleteResults(data, results, input);
                })
                .catch(error => {
                    console.error('Autocomplete error:', error);
                });
        }, 300);
    });
    
    // Close results when clicking outside
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.remove('show');
        }
    });
}

function displayAutocompleteResults(data, resultsContainer, inputElement) {
    if (!data || data.length === 0) {
        resultsContainer.innerHTML = '<div class="autocomplete-item">No results found</div>';
        resultsContainer.classList.add('show');
        return;
    }
    
    let html = '';
    data.forEach(item => {
        html += `
            <div class="autocomplete-item" onclick="selectAutocompleteItem('${item.name}')">
                <strong>${item.name}</strong> - ${item.price}
                <br><small>${item.description.substring(0, 60)}...</small>
            </div>
        `;
    });
    
    resultsContainer.innerHTML = html;
    resultsContainer.classList.add('show');
}

function selectAutocompleteItem(itemName) {
    const input = document.getElementById('searchInput');
    if (input) {
        input.value = itemName;
        const results = document.getElementById('autocompleteResults');
        if (results) {
            results.classList.remove('show');
        }
    }
}

// Add to cart with Ajax
function addToCart(itemId, itemName) {
    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', itemName + ' added to cart!');
            updateCartBadge(data.cart_count);
        } else {
            showNotification('error', data.message || 'Failed to add item to cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('error', 'An error occurred');
    });
}

// Update cart quantity with Ajax
function updateCartQuantity(itemId, quantity) {
    fetch('ajax/update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId + '&quantity=' + quantity
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload(); // Reload to update totals
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Remove from cart with Ajax
function removeFromCart(itemId) {
    if (!confirm('Remove this item from cart?')) return;
    
    fetch('ajax/remove_from_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', 'Item removed from cart');
            updateCartBadge(data.cart_count);
            location.reload();
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Live form validation
function validateEmailLive(email, feedbackElementId) {
    const feedbackElement = document.getElementById(feedbackElementId);
    
    if (!email || email.length < 3) {
        feedbackElement.textContent = '';
        return;
    }
    
    fetch('ajax/validate_email.php?email=' + encodeURIComponent(email))
        .then(response => response.json())
        .then(data => {
            if (data.valid) {
                feedbackElement.textContent = '✓ Email is valid';
                feedbackElement.style.color = 'green';
            } else {
                feedbackElement.textContent = '✗ ' + data.message;
                feedbackElement.style.color = 'red';
            }
        })
        .catch(error => {
            console.error('Validation error:', error);
        });
}

function validateUsernameLive(username, feedbackElementId) {
    const feedbackElement = document.getElementById(feedbackElementId);
    
    if (!username || username.length < 3) {
        feedbackElement.textContent = '';
        return;
    }
    
    fetch('ajax/validate_username.php?username=' + encodeURIComponent(username))
        .then(response => response.json())
        .then(data => {
            if (data.available) {
                feedbackElement.textContent = '✓ Username is available';
                feedbackElement.style.color = 'green';
            } else {
                feedbackElement.textContent = '✗ Username already taken';
                feedbackElement.style.color = 'red';
            }
        })
        .catch(error => {
            console.error('Validation error:', error);
        });
}

// Update cart badge
function updateCartBadge(count) {
    const badge = document.querySelector('.cart-badge');
    if (badge) {
        badge.textContent = count;
        if (count === 0) {
            badge.style.display = 'none';
        } else {
            badge.style.display = 'inline';
        }
    }
}

// Show notification
function showNotification(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type;
    alertDiv.innerHTML = message + '<span class="close-alert" onclick="this.parentElement.remove()">&times;</span>';
    
    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        
        setTimeout(function() {
            alertDiv.style.opacity = '0';
            setTimeout(function() {
                alertDiv.remove();
            }, 500);
        }, 3000);
    }
}

// Confirm delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Filter menu items by category
function filterByCategory(category) {
    const items = document.querySelectorAll('.menu-item');
    
    items.forEach(item => {
        if (category === 'all' || item.dataset.category === category) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Price range filter
function filterByPrice(minPrice, maxPrice) {
    const items = document.querySelectorAll('.menu-item');
    
    items.forEach(item => {
        const price = parseFloat(item.dataset.price);
        
        if (price >= minPrice && price <= maxPrice) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.style.borderColor = 'red';
            isValid = false;
        } else {
            field.style.borderColor = '';
        }
    });
    
    if (!isValid) {
        showNotification('error', 'Please fill in all required fields');
    }
    
    return isValid;
}
