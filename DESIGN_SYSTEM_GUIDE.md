# SLFS Design System Migration Guide

## 🎨 Design System Overview

The SLFS Design System provides a comprehensive, professional, and accessible UI framework specifically designed for scholarship management systems. It features:

- **Consistent Color Palette**: Academic-focused blues, teals, and supporting colors
- **Responsive Layout**: Mobile-first design with seamless desktop scaling  
- **Dark/Light Mode**: Automatic system detection with manual toggle support
- **Accessibility**: WCAG AA compliant with focus management and screen reader support
- **Component Library**: 50+ reusable components and utility classes
- **Professional Typography**: Hierarchical scale using system fonts

### Color Philosophy
- **Primary Blue (#1E3A8A)**: Trust, stability, academic excellence
- **Secondary Teal (#0D9488)**: Growth, progress, opportunity  
- **Accent Amber (#F59E0B)**: Highlights, success, achievement
- **Status Colors**: Clear visual feedback for application states

---

## 📋 Class Mapping Guide

### Legacy Inline Styles → New Classes

| Old Inline Style | New Class | Usage |
|------------------|-----------|-------|
| `style="padding: 15px"` | `.p-lg` | Standard padding |
| `style="margin-bottom: 20px"` | `.mb-xl` | Bottom margin |
| `style="display: flex; justify-content: space-between"` | `.flex .justify-between` | Flex layout |
| `style="background-color: white"` | `.bg-surface` | Surface background |
| `style="color: #64748b"` | `.text-muted` | Muted text |
| `style="font-weight: 600"` | `.text-semibold` | Semi-bold text |
| `style="border-radius: 8px"` | `.rounded` | Rounded corners |
| `style="box-shadow: 0 4px 6px rgba(0,0,0,0.1)"` | `.shadow` | Drop shadow |

### Legacy CSS Selectors → New Classes

| Old Selector | New Class | Description |
|--------------|-----------|-------------|
| `.dashboard-card` | `.stat-card` | Dashboard statistics |
| `.table-card` | `.table-wrapper` | Table containers |
| `.btn-primary` | `.btn .btn-primary` | Primary buttons |
| `.status-badge` | `.badge .status-*` | Status indicators |
| `.sidebar-menu a` | `.sidebar-menu-link` | Sidebar navigation |
| `.mobile-menu-btn` | `[data-sidebar-toggle]` | Mobile menu trigger |

---

## 🧩 Component Usage Examples

### Dashboard Statistics
```html
<!-- Old Structure -->
<div class="dashboard-card">
    <i class="fas fa-users dashboard-card-icon"></i>
    <div class="dashboard-card-value">1,234</div>
    <div class="dashboard-card-label">Total Students</div>
</div>

<!-- New Structure -->
<div class="stat-card">
    <i class="fas fa-users stat-card-icon"></i>
    <div class="stat-card-value">1,234</div>
    <div class="stat-card-label">Total Students</div>
    <div class="stat-card-change positive">+12% from last month</div>
</div>
```

### Responsive Tables
```html
<!-- Old Structure -->
<div class="table-card">
    <div class="table-header">
        <h3 class="table-title">Scholarships</h3>
    </div>
    <div class="table-responsive">
        <table>
            <!-- table content -->
        </table>
    </div>
</div>

<!-- New Structure -->
<div class="table-wrapper">
    <div class="table-header">
        <h3 class="table-title">Scholarships</h3>
        <div class="flex gap-md">
            <button class="btn btn-outline btn-sm">Filter</button>
            <button class="btn btn-primary btn-sm">Add New</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-mobile-stack" data-sortable>
            <!-- table content -->
        </table>
    </div>
</div>
```

### Modern Forms
```html
<!-- Old Structure -->
<div class="form-group">
    <label for="amount">Scholarship Amount</label>
    <input type="number" id="amount" name="amount" required>
</div>

<!-- New Structure -->
<div class="form-group">
    <label for="amount" class="form-label required">Scholarship Amount</label>
    <input type="number" id="amount" name="amount" class="form-control" required>
    <div class="form-help">Enter amount in KES</div>
</div>
```

### Enhanced Modals
```html
<!-- Modal Trigger -->
<button class="btn btn-primary" data-modal-trigger="approveModal">
    <i class="fas fa-check"></i> Approve Scholarship
</button>

<!-- Modal Structure -->
<div id="approveModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Approve Scholarship</h3>
            <button class="modal-close" data-modal-close>
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to approve this scholarship application?</p>
            <!-- Form content -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" data-modal-close>Cancel</button>
            <button class="btn btn-success">Approve</button>
        </div>
    </div>
</div>
```

### Status Badges
```html
<!-- Old -->
<span class="status-badge status-pending">Pending</span>

<!-- New (Enhanced with icons) -->
<span class="badge status-pending">
    <i class="fas fa-clock"></i> Pending
</span>
<span class="badge status-approved">
    <i class="fas fa-check"></i> Approved  
</span>
<span class="badge status-rejected">
    <i class="fas fa-times"></i> Rejected
</span>
```

### Navigation Sidebar
```html
<!-- Updated Sidebar Structure -->
<nav class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <img src="avatar.jpg" alt="User">
            </div>
            <div class="sidebar-user-info">
                <h4><?php echo $user['full_name']; ?></h4>
                <p><?php echo $user['email']; ?></p>
            </div>
        </div>
    </div>
    
    <ul class="sidebar-menu">
        <li class="sidebar-menu-item">
            <a href="dashboard.php" class="sidebar-menu-link active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="sidebar-menu-item">
            <a href="apply.php" class="sidebar-menu-link">
                <i class="fas fa-graduation-cap"></i>
                <span>Apply for Scholarship</span>
            </a>
        </li>
    </ul>
</nav>
```

---

## ✅ Migration Checklist

### Phase 1: CSS Integration
- [ ] Add `<link rel="stylesheet" href="/assets/css/app.css">` to all page `<head>` sections
- [ ] Add `<script src="/assets/js/app.js"></script>` before closing `</body>` tag
- [ ] Verify existing dark mode toggle still works with new theme system

### Phase 2: Layout Structure (Per Page)
- [ ] Replace page `<style>` blocks with new classes
- [ ] Update container structures to use `.layout-dashboard`
- [ ] Convert sidebar to new `.sidebar` structure with proper classes
- [ ] Update topbar/header to use `.topbar` classes
- [ ] Wrap main content in `.main-content` container

### Phase 3: Component Migration
- [ ] **Dashboard Pages**: Convert stat cards to `.stat-card` structure
- [ ] **Tables**: Update to `.table-wrapper` and add mobile responsiveness  
- [ ] **Forms**: Apply `.form-group`, `.form-label`, `.form-control` classes
- [ ] **Buttons**: Standardize to `.btn` with appropriate variants
- [ ] **Modals**: Update to new modal structure with proper ARIA labels
- [ ] **Status Badges**: Convert to new `.badge .status-*` system

### Phase 4: Remove Legacy Styles
- [ ] Delete `<style>` blocks from individual pages
- [ ] Remove inline `style` attributes
- [ ] Clean up redundant CSS custom properties
- [ ] Remove old button/table variations

### Phase 5: Testing & Validation
- [ ] Test all pages on mobile (320px - 768px)
- [ ] Test all pages on tablet (768px - 1024px)  
- [ ] Test all pages on desktop (1024px+)
- [ ] Verify dark mode toggle functionality
- [ ] Test keyboard navigation and screen reader compatibility
- [ ] Validate WCAG AA color contrast ratios
- [ ] Test form submissions and modal interactions
- [ ] Verify table sorting and responsive behavior

### Key Pages to Migrate
1. **Student Dashboard** (`/dashboard.php`)
2. **Admin Dashboard** (`/admin/dashboard.php`)
3. **Committee Dashboard** (`/admin/committee/dashboard.php`)
4. **Scholarship Application** (`/apply.php`)
5. **View Scholarship** (`/view-scholarship.php`, `/admin/view-scholarship.php`)
6. **Reports Page** (`/admin/reports.php`, `/admin/committee/reports.php`)
7. **User Management** (`/admin/users.php`)
8. **Login/Register** (`/login.php`, `/register.php`)

---

## 🌓 Dark Mode Integration Notes

### Existing Implementation Preserved
Your current dark mode system using `.dark-mode` class and localStorage is **fully preserved**. The new CSS extends your existing system with:

- Enhanced variable consistency
- Better component integration
- Automatic system theme detection
- Improved accessibility

### Enhanced Theme Toggle
```html
<!-- Enhanced theme toggle button -->
<button class="btn btn-ghost" data-theme-toggle aria-label="Toggle theme">
    <i class="fas fa-moon"></i>
</button>
```

The JavaScript automatically:
- Detects system preference on first visit
- Remembers user choice in localStorage  
- Updates button icon based on current theme
- Respects existing PHP session-based theme logic

---

## 🚀 Future Enhancements

### Short Term (Optional)
- **Icon System**: Add Feather or Heroicons for consistency
- **Animation Library**: Subtle micro-interactions for better UX
- **Component Variants**: Additional button sizes, card styles
- **Color Themes**: Multiple accent color options

### Long Term (Optional)  
- **RTL Support**: Right-to-left language compatibility
- **Print Optimization**: Enhanced print stylesheets
- **Advanced Components**: Date pickers, multi-select, rich text
- **Design Tokens**: JSON-based design system for tool integration

### Performance Optimizations
- **CSS Purging**: Remove unused classes in production
- **Critical CSS**: Inline above-the-fold styles
- **Component Lazy Loading**: Dynamic component imports
- **Image Optimization**: WebP format with fallbacks

---

## 🆘 Troubleshooting

### Common Issues

**Q: Dark mode toggle stopped working**
A: Ensure both the CSS and JavaScript files are loaded. The new JS enhances existing functionality.

**Q: Mobile menu not opening**  
A: Check that `data-sidebar-toggle` attribute is on the menu button and JavaScript is loaded.

**Q: Tables not responsive on mobile**
A: Add `table-mobile-stack` class to table element and ensure wrapper has `table-responsive` class.

**Q: Form validation not working**
A: Add `data-validate` attribute to form element to enable client-side validation.

**Q: Modals not opening**
A: Ensure modal trigger has `data-modal-trigger="modalId"` and modal has matching `id="modalId"`.

### CSS Specificity Issues
If existing styles conflict:
1. Add `!important` temporarily to debug
2. Check CSS load order (app.css should be last)
3. Use browser dev tools to inspect computed styles
4. Increase specificity by combining classes

### PHP Integration Tips
```php
// Add theme class to html element  
<html class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark-mode' : ''; ?>">

// Display user messages with new alert system
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible" data-auto-dismiss="5000">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button class="alert-close"><i class="fas fa-times"></i></button>
    </div>
<?php endif; ?>

// Dynamic status badges
<span class="badge status-<?php echo strtolower($scholarship['status']); ?>">
    <?php echo ucfirst($scholarship['status']); ?>
</span>
```

---

## 📞 Support & Resources

### Documentation
- [MDN Web Docs](https://developer.mozilla.org/) - CSS and JavaScript reference
- [WCAG Guidelines](https://www.w3.org/WAI/WCAG21/quickref/) - Accessibility standards
- [Can I Use](https://caniuse.com/) - Browser compatibility

### Tools for Testing
- **Responsive Design**: Chrome DevTools Device Mode
- **Accessibility**: axe DevTools, WAVE, Lighthouse
- **Color Contrast**: WebAIM Contrast Checker
- **Performance**: PageSpeed Insights, GTmetrix

### Design System Inspiration
- [Material Design](https://material.io/) - Google's design system
- [Ant Design](https://ant.design/) - Enterprise application framework  
- [Chakra UI](https://chakra-ui.com/) - Modern component library
- [Tailwind UI](https://tailwindui.com/) - Utility-first examples

---

*This design system elevates your scholarship management platform to professional standards while maintaining your existing PHP functionality and user experience.*