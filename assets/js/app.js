// Smart Library System — Global JS
document.addEventListener('DOMContentLoaded', () => {
  initToastManager();
  initSidebarToggle();
  initStaggeredAnimations();
});

// ── Toast Notification Manager ──
function initToastManager() {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
}

window.showToast = function(message, type = 'success') {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;

  const iconSvg = type === 'success'
    ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="toast-icon"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`
    : `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="toast-icon"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`;

  const titleText = type === 'success' ? 'Success' : 'Error';

  toast.innerHTML = `${iconSvg}<div class="toast-content"><div class="toast-title">${titleText}</div><div class="toast-msg">${message}</div></div>`;
  container.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('show'));
  setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, 4000);
};

// ── Sidebar Toggle ──
function initSidebarToggle() {
  const toggleBtns = document.querySelectorAll('.mobile-nav-toggle');
  const sidebar = document.querySelector('.app-sidebar');
  if (!sidebar) return;
  toggleBtns.forEach(btn => btn.addEventListener('click', () => sidebar.classList.toggle('open')));
  document.addEventListener('click', (e) => {
    if (window.innerWidth > 1024) return;
    if (!sidebar.contains(e.target) && !e.target.closest('.mobile-nav-toggle')) sidebar.classList.remove('open');
  });
}

// ── Staggered Entrance Animations ──
function initStaggeredAnimations() {
  const elements = document.querySelectorAll(
    '[data-animate], .bento-card, .book-card, .catalog-card, .quick-card, .stat-card, .res-item, .res-admin-item'
  );
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
          setTimeout(() => { entry.target.classList.add('animate-fade-up'); entry.target.style.opacity = '1'; }, index * 55);
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.05, rootMargin: '0px 0px -40px 0px' });
    elements.forEach(el => { if (!el.classList.contains('animate-fade-up')) el.style.opacity = '0'; observer.observe(el); });
  } else {
    elements.forEach(el => el.classList.add('animate-fade-up'));
  }
}

// ── Global Modal Handling ──
window.openModal = function(id) { const m = document.getElementById(id); if (m) m.classList.add('show'); };
window.closeModal = function(id) { const m = document.getElementById(id); if (m) m.classList.remove('show'); };
document.addEventListener('click', e => { if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('show'); });
