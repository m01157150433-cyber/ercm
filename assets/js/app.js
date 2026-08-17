/**
 * e-RPH shared UI scripts
 */
(function () {
  'use strict';

  function switchTheme() {
    var html = document.documentElement;
    var next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    try { localStorage.setItem('theme', next); } catch (e) {}
  }

  function restoreTheme() {
    try {
      var v = localStorage.getItem('theme');
      if (v) document.documentElement.setAttribute('data-theme', v);
    } catch (e) {}
  }

  function toggleSidebar() {
    var sidebar = document.querySelector('.sidebar');
    var mainContainer = document.querySelector('.main-container');
    var overlay = document.querySelector('.sidebar-overlay');
    var toggleBtn = document.querySelector('.sidebar-toggle');
    if (!sidebar) return;

    var isMobile = window.innerWidth <= 768;

    if (isMobile) {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('open');
      return;
    }

    sidebar.classList.toggle('collapsed');
    if (mainContainer) mainContainer.classList.toggle('sidebar-collapsed');

    if (toggleBtn) {
      var icon = toggleBtn.querySelector('.toggle-icon');
      var text = toggleBtn.querySelector('.toggle-text');
      var collapsed = sidebar.classList.contains('collapsed');
      if (icon) icon.textContent = collapsed ? '☰' : '✕';
      if (text) text.textContent = collapsed
        ? (toggleBtn.dataset.expandText || 'Expand')
        : (toggleBtn.dataset.collapseText || 'Collapse');
    }

    try {
      localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    } catch (e) {}
  }

  function restoreSidebarState() {
    try {
      if (window.innerWidth <= 768) return;
      var isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
      var sidebar = document.querySelector('.sidebar');
      var mainContainer = document.querySelector('.main-container');
      var toggleBtn = document.querySelector('.sidebar-toggle');
      if (!sidebar || !isCollapsed) return;

      sidebar.classList.add('collapsed');
      if (mainContainer) mainContainer.classList.add('sidebar-collapsed');
      if (toggleBtn) {
        var icon = toggleBtn.querySelector('.toggle-icon');
        var text = toggleBtn.querySelector('.toggle-text');
        if (icon) icon.textContent = '☰';
        if (text) text.textContent = toggleBtn.dataset.expandText || 'Expand';
      }
    } catch (e) {}
  }

  function closeMobileSidebar() {
    var sidebar = document.querySelector('.sidebar');
    var overlay = document.querySelector('.sidebar-overlay');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
  }

  function switchLang(code) {
    var url = new URL(window.location.href);
    url.searchParams.set('lang', code);
    window.location.href = url.toString();
  }

  function initModals() {
    window.onclick = function (event) {
      if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
      }
    };
  }

  window.switchTheme = switchTheme;
  window.toggleSidebar = toggleSidebar;
  window.switchLang = switchLang;
  window.closeMobileSidebar = closeMobileSidebar;

  document.addEventListener('DOMContentLoaded', function () {
    restoreTheme();
    restoreSidebarState();
    initModals();
  });
})();
