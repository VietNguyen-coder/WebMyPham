// =========================================
// MPAdmin - Admin Panel JavaScript Functions
// =========================================

// ---------- Utils ----------
function debounce(fn, delay = 250) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn.apply(null, args), delay);
  };
}

// ---------- Alerts ----------
function showAlert(message, type = 'info') {
  const alertDiv = document.createElement('div');
  alertDiv.className = `alert alert-${type}`;
  alertDiv.textContent = message;
  alertDiv.style.cssText = 'padding:10px;margin-bottom:15px;border-radius:5px;';

  const content = document.querySelector('.content') || document.querySelector('.main-container') || document.body;
  content.insertBefore(alertDiv, content.firstChild);

  // Auto-hide
  setTimeout(() => {
    alertDiv.style.opacity = '0';
    setTimeout(() => alertDiv.remove(), 300);
  }, 5000);
}

function autoHideExistingAlerts() {
  const alerts = document.querySelectorAll('.alert');
  alerts.forEach((alert) => {
    setTimeout(() => {
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 300);
    }, 5000);
  });
}

// ---------- Tooltips ----------
function initializeTooltips() {
  const statusBadges = document.querySelectorAll('.status-badge');
  statusBadges.forEach((badge) => {
    badge.addEventListener('mouseenter', function () {
      showTooltip(this, getStatusDescription(this.className));
    });
    badge.addEventListener('mouseleave', hideTooltip);
  });
}

function getStatusDescription(className) {
  const descriptions = {
    'status-pending': 'Đơn hàng đang chờ xử lý',
    'status-processing': 'Đơn hàng đang được xử lý',
    'status-shipped': 'Đơn hàng đã được giao',
    'status-delivered': 'Khách hàng đã nhận hàng',
    'status-cancelled': 'Đơn hàng đã bị hủy',
  };
  for (let key in descriptions) {
    if (className.includes(key)) return descriptions[key];
  }
  return '';
}

function showTooltip(element, text) {
  hideTooltip();
  if (!text) return;

  const tooltip = document.createElement('div');
  tooltip.className = 'tooltip';
  tooltip.textContent = text;
  tooltip.style.cssText = `
    position: fixed;
    background: #333;
    color: #fff;
    padding: 6px 10px;
    border-radius: 4px;
    font-size: 12px;
    z-index: 1000;
    pointer-events: none;
    transform: translate(-50%, -8px);
    white-space: nowrap;
  `;
  document.body.appendChild(tooltip);

  const rect = element.getBoundingClientRect();
  const left = rect.left + rect.width / 2;
  const top = rect.top - 8;
  tooltip.style.left = `${left}px`;
  tooltip.style.top = `${top}px`;
}

function hideTooltip() {
  const tooltip = document.querySelector('.tooltip');
  if (tooltip) tooltip.remove();
}

// ---------- Form validations ----------
function initializeFormValidations() {
  // Password confirmation validation (if exists on page)
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', function (e) {
      const password = this.querySelector('input[name="new_password"]');
      const confirmPassword = this.querySelector('input[name="confirm_password"]');
      if (password && confirmPassword && password.value !== confirmPassword.value) {
        e.preventDefault();
        showAlert('Mật khẩu xác nhận không khớp!', 'error');
      }
    });
  });

  // Email validation
  document.querySelectorAll('input[type="email"]').forEach((input) => {
    input.addEventListener(
      'blur',
      () => {
        if (input.value && !isValidEmail(input.value)) {
          showFieldError(input, 'Email không hợp lệ');
        } else {
          clearFieldError(input);
        }
      },
      true
    );
  });

  // Required fields
  document
    .querySelectorAll('input[required], select[required], textarea[required]')
    .forEach((input) => {
      input.addEventListener('blur', () => {
        if (!input.value.trim()) showFieldError(input, 'Trường này là bắt buộc');
        else clearFieldError(input);
      });
    });
}

function isValidEmail(email) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email);
}

function showFieldError(field, message) {
  clearFieldError(field);
  field.style.borderColor = '#dc3545';

  const errorDiv = document.createElement('div');
  errorDiv.className = 'field-error';
  errorDiv.textContent = message;
  errorDiv.style.cssText = 'color:#dc3545;font-size:12px;margin-top:5px;';
  field.parentNode.appendChild(errorDiv);
}

function clearFieldError(field) {
  field.style.borderColor = '';
  const errorDiv = field.parentNode.querySelector('.field-error');
  if (errorDiv) errorDiv.remove();
}

// ---------- Modals ----------
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
  }
}

window.addEventListener('click', function (event) {
  if (event.target.classList.contains('modal')) {
    event.target.style.display = 'none';
    document.body.style.overflow = 'auto';
  }
});

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    document.querySelectorAll('.modal').forEach((modal) => {
      if (modal.style.display === 'block') {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
      }
    });
  }
});

// ---------- Tables & UI helpers ----------
function highlightTableRows() {
  const tableRows = document.querySelectorAll('.data-table tbody tr');
  tableRows.forEach((row) => {
    row.addEventListener('mouseenter', function () {
      this.style.backgroundColor = '#f8f9fa';
    });
    row.addEventListener('mouseleave', function () {
      this.style.backgroundColor = '';
    });
  });
}

function initializeSearch() {
  const searchInputs = document.querySelectorAll('input[type="search"], input[name="search"]');
  searchInputs.forEach((input) => {
    input.addEventListener(
      'input',
      debounce(function () {
        const searchTerm = (input.value || '').toLowerCase();
        const table =
          input.closest('.filters')?.nextElementSibling?.querySelector('.data-table') ||
          document.querySelector('.data-table');

        if (table) {
          const rows = table.querySelectorAll('tbody tr');
          rows.forEach((row) => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
          });
        }
      }, 150)
    );
  });
}

function enhancePagination() {
  const pagination = document.querySelector('.pagination');
  if (!pagination) return;

  const links = pagination.querySelectorAll('a');
  links.forEach((link) => {
    link.addEventListener('click', function () {
      const content = document.querySelector('.content') || document.querySelector('.main-container');
      if (content) {
        content.style.opacity = '0.7';
        content.style.pointerEvents = 'none';
      }
    });
  });
}

// ---------- Formatting ----------
function formatCurrency(amount) {
  try {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
  } catch (_) {
    // Fallback
    const n = Number(amount) || 0;
    return n.toLocaleString('vi-VN') + ' ₫';
  }
}

function formatDate(dateString) {
  const date = new Date(dateString);
  if (isNaN(date)) return '';
  return date.toLocaleDateString('vi-VN', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
}

// ---------- Product helpers (phục vụ products.php) ----------
function resetProductForm() {
  const title = document.getElementById('modalTitle');
  const formAction = document.getElementById('formAction');
  const productId = document.getElementById('productId');
  const form = document.getElementById('productForm');

  if (title) title.textContent = 'Thêm sản phẩm';
  if (formAction) formAction.value = 'add';
  if (productId) productId.value = '';
  if (form) form.reset();

  // Clear field errors nếu còn
  document.querySelectorAll('#productForm .field-error').forEach((e) => e.remove());
  document.querySelectorAll('#productForm input, #productForm textarea').forEach((el) => (el.style.borderColor = ''));
}

function editProduct(id, name, price, description, stock) {
  const title = document.getElementById('modalTitle');
  const formAction = document.getElementById('formAction');
  const productId = document.getElementById('productId');

  if (title) title.textContent = 'Sửa sản phẩm';
  if (formAction) formAction.value = 'edit';
  if (productId) productId.value = id;

  const nameEl = document.getElementById('name');
  const priceEl = document.getElementById('price');
  const descEl = document.getElementById('description');
  const stockEl = document.getElementById('stock');

  if (nameEl) nameEl.value = name ?? '';
  if (priceEl) priceEl.value = price ?? '';
  if (descEl) descEl.value = description ?? '';
  if (stockEl) stockEl.value = stock ?? 0;

  openModal('productModal');
}

function prepareDelete(id) {
  const delId = document.getElementById('deleteId');
  if (delId) delId.value = id;
  openModal('deleteModal');
}

// ---------- Init ----------
document.addEventListener('DOMContentLoaded', function () {
  autoHideExistingAlerts();
  initializeTooltips();
  initializeFormValidations();
  highlightTableRows();
  initializeSearch();
  enhancePagination();
});

// ---------- Exports ----------
window.AdminPanel = {
  showAlert,
  openModal,
  closeModal,
  formatCurrency,
  formatDate,
  resetProductForm,
  editProduct,
  prepareDelete,
};
