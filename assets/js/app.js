/*
===============================
SLFS - Scholarship Management System
Main JavaScript File
===============================
*/

(function() {
    'use strict';

    // ===== THEME MANAGEMENT =====
    class ThemeManager {
        constructor() {
            this.currentTheme = this.getStoredTheme() || this.getPreferredTheme();
            this.init();
        }

        init() {
            this.setTheme(this.currentTheme);
            this.bindEvents();
        }

        getStoredTheme() {
            return localStorage.getItem('slfs-theme');
        }

        getPreferredTheme() {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }

        setTheme(theme) {
            document.documentElement.classList.toggle('dark-mode', theme === 'dark');
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('slfs-theme', theme);
            this.currentTheme = theme;
            this.updateToggleButton();
        }

        toggleTheme() {
            const newTheme = this.currentTheme === 'dark' ? 'light' : 'dark';
            this.setTheme(newTheme);
        }

        updateToggleButton() {
            const toggleBtn = document.querySelector('[data-theme-toggle]');
            if (toggleBtn) {
                const icon = toggleBtn.querySelector('i');
                if (icon) {
                    icon.className = this.currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                }
                toggleBtn.setAttribute('aria-label', `Switch to ${this.currentTheme === 'dark' ? 'light' : 'dark'} mode`);
            }
        }

        bindEvents() {
            // Theme toggle button
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-theme-toggle]')) {
                    e.preventDefault();
                    this.toggleTheme();
                }
            });

            // Listen for system theme changes
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!this.getStoredTheme()) {
                    this.setTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    }

    // ===== SIDEBAR MANAGEMENT =====
    class SidebarManager {
        constructor() {
            this.sidebar = document.querySelector('.sidebar');
            this.toggleBtn = document.querySelector('[data-sidebar-toggle]');
            this.backdrop = null;
            this.isOpen = false;
            this.init();
        }

        init() {
            if (!this.sidebar) return;
            
            this.createBackdrop();
            this.bindEvents();
            this.handleResize();
        }

        createBackdrop() {
            this.backdrop = document.createElement('div');
            this.backdrop.className = 'sidebar-backdrop';
            document.body.appendChild(this.backdrop);
        }

        toggleSidebar() {
            this.isOpen = !this.isOpen;
            this.sidebar.classList.toggle('open', this.isOpen);
            this.backdrop.classList.toggle('active', this.isOpen);
            document.body.style.overflow = this.isOpen ? 'hidden' : '';
        }

        closeSidebar() {
            this.isOpen = false;
            this.sidebar.classList.remove('open');
            this.backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }

        bindEvents() {
            // Toggle button
            if (this.toggleBtn) {
                this.toggleBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.toggleSidebar();
                });
            }

            // Mobile menu toggle (if different from sidebar toggle)
            document.addEventListener('click', (e) => {
                const mobileToggle = e.target.closest('.mobile-menu-toggle, #mobile-menu-toggle');
                if (mobileToggle) {
                    e.preventDefault();
                    this.toggleSidebar();
                }
            });

            // Backdrop click
            if (this.backdrop) {
                this.backdrop.addEventListener('click', () => {
                    this.closeSidebar();
                });
            }

            // Close on escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.closeSidebar();
                }
            });

            // Handle window resize
            window.addEventListener('resize', () => {
                this.handleResize();
            });
        }

        handleResize() {
            if (window.innerWidth >= 768) {
                this.closeSidebar();
            }
        }
    }

    // ===== MODAL MANAGEMENT =====
    class ModalManager {
        constructor() {
            this.activeModal = null;
            this.init();
        }

        init() {
            this.bindEvents();
        }

        openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;

            this.closeModal(); // Close any existing modal
            
            this.activeModal = modal;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Focus management
            const firstFocusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (firstFocusable) {
                firstFocusable.focus();
            }

            // Trap focus within modal
            this.trapFocus(modal);
        }

        closeModal() {
            if (!this.activeModal) return;

            this.activeModal.classList.remove('active');
            document.body.style.overflow = '';
            this.activeModal = null;
        }

        trapFocus(modal) {
            const focusableElements = modal.querySelectorAll(
                'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
            );
            
            if (focusableElements.length === 0) return;

            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];

            modal.addEventListener('keydown', (e) => {
                if (e.key === 'Tab') {
                    if (e.shiftKey) {
                        if (document.activeElement === firstElement) {
                            e.preventDefault();
                            lastElement.focus();
                        }
                    } else {
                        if (document.activeElement === lastElement) {
                            e.preventDefault();
                            firstElement.focus();
                        }
                    }
                }
            });
        }

        bindEvents() {
            // Modal triggers
            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-modal-trigger]');
                if (trigger) {
                    e.preventDefault();
                    const modalId = trigger.getAttribute('data-modal-trigger');
                    this.openModal(modalId);
                }
            });

            // Modal close buttons
            document.addEventListener('click', (e) => {
                const closeBtn = e.target.closest('[data-modal-close], .modal-close');
                if (closeBtn) {
                    e.preventDefault();
                    this.closeModal();
                }
            });

            // Modal overlay click
            document.addEventListener('click', (e) => {
                if (e.target.classList.contains('modal-overlay')) {
                    this.closeModal();
                }
            });

            // Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.activeModal) {
                    this.closeModal();
                }
            });
        }
    }

    // ===== TAB MANAGEMENT =====
    class TabManager {
        constructor() {
            this.init();
        }

        init() {
            this.bindEvents();
            this.initializeTabs();
        }

        initializeTabs() {
            document.querySelectorAll('.tabs').forEach(tabContainer => {
                const firstTab = tabContainer.querySelector('.tabs-nav-item');
                if (firstTab) {
                    this.showTab(firstTab, tabContainer);
                }
            });
        }

        showTab(tabButton, tabContainer) {
            const targetId = tabButton.getAttribute('data-tab');
            
            // Remove active class from all tabs and panels in this container
            tabContainer.querySelectorAll('.tabs-nav-item').forEach(tab => {
                tab.classList.remove('active');
            });
            tabContainer.querySelectorAll('.tabs-panel').forEach(panel => {
                panel.classList.remove('active');
            });

            // Add active class to clicked tab and corresponding panel
            tabButton.classList.add('active');
            const targetPanel = tabContainer.querySelector(`#${targetId}`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        }

        bindEvents() {
            document.addEventListener('click', (e) => {
                const tabButton = e.target.closest('.tabs-nav-item[data-tab]');
                if (tabButton) {
                    e.preventDefault();
                    const tabContainer = tabButton.closest('.tabs');
                    this.showTab(tabButton, tabContainer);
                }
            });
        }
    }

    // ===== ALERT MANAGEMENT =====
    class AlertManager {
        constructor() {
            this.init();
        }

        init() {
            this.bindEvents();
            this.autoDismissAlerts();
        }

        dismissAlert(alert) {
            alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                alert.remove();
            }, 300);
        }

        autoDismissAlerts() {
            document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
                const delay = parseInt(alert.getAttribute('data-auto-dismiss')) || 5000;
                setTimeout(() => {
                    this.dismissAlert(alert);
                }, delay);
            });
        }

        createAlert(type, message, autoDismiss = true) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible`;
            if (autoDismiss) {
                alert.setAttribute('data-auto-dismiss', '5000');
            }
            
            alert.innerHTML = `
                ${message}
                <button type="button" class="alert-close" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            `;

            // Insert at the top of the main content
            const mainContent = document.querySelector('.main-content');
            if (mainContent) {
                mainContent.insertBefore(alert, mainContent.firstChild);
            }

            if (autoDismiss) {
                setTimeout(() => {
                    this.dismissAlert(alert);
                }, 5000);
            }

            return alert;
        }

        bindEvents() {
            document.addEventListener('click', (e) => {
                const closeBtn = e.target.closest('.alert-close');
                if (closeBtn) {
                    e.preventDefault();
                    const alert = closeBtn.closest('.alert');
                    if (alert) {
                        this.dismissAlert(alert);
                    }
                }
            });
        }
    }

    // ===== FORM ENHANCEMENTS =====
    class FormManager {
        constructor() {
            this.init();
        }

        init() {
            this.enhanceFileUploads();
            this.addFormValidation();
            this.bindEvents();
        }

        enhanceFileUploads() {
            document.querySelectorAll('.file-upload-input').forEach(input => {
                const label = input.nextElementSibling;
                if (label && label.classList.contains('file-upload-label')) {
                    input.addEventListener('change', (e) => {
                        const files = e.target.files;
                        const fileText = label.querySelector('.file-text') || label;
                        
                        if (files.length > 0) {
                            if (files.length === 1) {
                                fileText.textContent = files[0].name;
                            } else {
                                fileText.textContent = `${files.length} files selected`;
                            }
                            label.classList.add('has-files');
                        } else {
                            fileText.textContent = 'Choose file(s)';
                            label.classList.remove('has-files');
                        }
                    });
                }
            });
        }

        addFormValidation() {
            document.querySelectorAll('form[data-validate]').forEach(form => {
                form.addEventListener('submit', (e) => {
                    if (!this.validateForm(form)) {
                        e.preventDefault();
                    }
                });
            });
        }

        validateForm(form) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    this.showFieldError(field, 'This field is required');
                    isValid = false;
                } else {
                    this.clearFieldError(field);
                }
            });

            return isValid;
        }

        showFieldError(field, message) {
            field.classList.add('error');
            
            let errorElement = field.parentNode.querySelector('.form-error');
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.className = 'form-error';
                field.parentNode.appendChild(errorElement);
            }
            
            errorElement.textContent = message;
        }

        clearFieldError(field) {
            field.classList.remove('error');
            const errorElement = field.parentNode.querySelector('.form-error');
            if (errorElement) {
                errorElement.remove();
            }
        }

        bindEvents() {
            // Clear errors on input
            document.addEventListener('input', (e) => {
                if (e.target.classList.contains('error')) {
                    this.clearFieldError(e.target);
                }
            });
        }
    }

    // ===== TABLE ENHANCEMENTS =====
    class TableManager {
        constructor() {
            this.init();
        }

        init() {
            this.enhanceResponsiveTables();
            this.addSortingCapability();
        }

        enhanceResponsiveTables() {
            document.querySelectorAll('.table-responsive').forEach(wrapper => {
                const table = wrapper.querySelector('table');
                if (!table) return;

                // Add mobile cards for responsive tables
                if (table.classList.contains('table-mobile-stack')) {
                    this.createMobileCards(table, wrapper);
                }
            });
        }

        createMobileCards(table, wrapper) {
            const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
            const rows = table.querySelectorAll('tbody tr');
            
            const mobileContainer = document.createElement('div');
            mobileContainer.className = 'mobile-cards';
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const card = document.createElement('div');
                card.className = 'mobile-card';
                
                let cardHTML = '<div class="mobile-card-header">';
                cardHTML += `<div class="mobile-card-title">${cells[0]?.textContent || ''}</div>`;
                if (cells.length > 1) {
                    cardHTML += `<div>${cells[cells.length - 1]?.innerHTML || ''}</div>`;
                }
                cardHTML += '</div>';
                
                for (let i = 1; i < cells.length - 1; i++) {
                    cardHTML += `
                        <div class="mobile-card-field">
                            <div class="mobile-card-label">${headers[i] || ''}</div>
                            <div class="mobile-card-value">${cells[i]?.innerHTML || ''}</div>
                        </div>
                    `;
                }
                
                card.innerHTML = cardHTML;
                mobileContainer.appendChild(card);
            });
            
            wrapper.appendChild(mobileContainer);
        }

        addSortingCapability() {
            document.querySelectorAll('.table[data-sortable]').forEach(table => {
                const headers = table.querySelectorAll('thead th[data-sortable]');
                
                headers.forEach((header, index) => {
                    header.style.cursor = 'pointer';
                    header.innerHTML += ' <i class="fas fa-sort text-muted"></i>';
                    
                    header.addEventListener('click', () => {
                        this.sortTable(table, index);
                    });
                });
            });
        }

        sortTable(table, columnIndex) {
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const isNumeric = rows.every(row => {
                const cell = row.cells[columnIndex];
                return cell && !isNaN(parseFloat(cell.textContent));
            });

            rows.sort((a, b) => {
                const aVal = a.cells[columnIndex].textContent.trim();
                const bVal = b.cells[columnIndex].textContent.trim();
                
                if (isNumeric) {
                    return parseFloat(aVal) - parseFloat(bVal);
                } else {
                    return aVal.localeCompare(bVal);
                }
            });

            rows.forEach(row => tbody.appendChild(row));
        }
    }

    // ===== UTILITY FUNCTIONS =====
    const Utils = {
        // Debounce function
        debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        // Format currency
        formatCurrency(amount, currency = 'KES') {
            return new Intl.NumberFormat('en-KE', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },

        // Format date
        formatDate(date, options = {}) {
            const defaultOptions = {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            };
            return new Intl.DateTimeFormat('en-US', { ...defaultOptions, ...options }).format(new Date(date));
        },

        // Show loading state
        showLoading(element, text = 'Loading...') {
            const originalContent = element.innerHTML;
            element.setAttribute('data-original-content', originalContent);
            element.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${text}`;
            element.disabled = true;
        },

        // Hide loading state
        hideLoading(element) {
            const originalContent = element.getAttribute('data-original-content');
            if (originalContent) {
                element.innerHTML = originalContent;
                element.removeAttribute('data-original-content');
            }
            element.disabled = false;
        },

        // Copy to clipboard
        async copyToClipboard(text) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (err) {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                const success = document.execCommand('copy');
                document.body.removeChild(textArea);
                return success;
            }
        }
    };

    // ===== INITIALIZATION =====
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize all managers
        new ThemeManager();
        new SidebarManager();
        new ModalManager();
        new TabManager();
        new AlertManager();
        new FormManager();
        new TableManager();

        // Add smooth scrolling to anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Initialize tooltips (if needed)
        document.querySelectorAll('[data-tooltip]').forEach(element => {
            element.setAttribute('title', element.getAttribute('data-tooltip'));
        });

        // Add loading states to forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    Utils.showLoading(submitBtn, 'Processing...');
                }
            });
        });

        // Enhanced dropdown menus
        document.addEventListener('click', function(e) {
            const dropdown = e.target.closest('[data-dropdown]');
            if (dropdown) {
                e.preventDefault();
                const menu = dropdown.querySelector('.dropdown-menu');
                if (menu) {
                    menu.classList.toggle('show');
                }
            } else {
                // Close all dropdowns when clicking outside
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });
    });

    // Make Utils available globally
    window.SLFS = {
        Utils: Utils
    };

})();