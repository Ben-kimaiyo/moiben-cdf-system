<?php
// Start session
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// Define site name and currency
define('SITE_NAME', 'Moiben CDF Scholarship System');
define('CURRENCY', 'KES');

// Format currency
function formatCurrency($amount) {
    return CURRENCY . ' ' . number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ===== ENHANCED LANDING PAGE STYLES ===== */
        :root {
            /* Color Palette - Professional Scholarship Theme */
            --primary-color: #1e3a8a; /* Deep professional blue */
            --secondary-color: #3b82f6; /* Bright blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --success-color: #10b981; /* Emerald green */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Colors */
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            /* Typography */
            --font-family-base: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            --font-size-xs: 0.75rem;
            --font-size-sm: 0.875rem;
            --font-size-base: 1rem;
            --font-size-lg: 1.125rem;
            --font-size-xl: 1.25rem;
            --font-size-2xl: 1.5rem;
            --font-size-3xl: 1.875rem;
            --font-size-4xl: 2.25rem;
            --font-size-5xl: 3rem;
            --font-size-6xl: 3.75rem;
            
            /* Spacing */
            --space-1: 0.25rem;
            --space-2: 0.5rem;
            --space-3: 0.75rem;
            --space-4: 1rem;
            --space-5: 1.25rem;
            --space-6: 1.5rem;
            --space-8: 2rem;
            --space-10: 2.5rem;
            --space-12: 3rem;
            --space-16: 4rem;
            --space-20: 5rem;
            --space-24: 6rem;
            --space-32: 8rem;
            
            /* Border Radius */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --radius-3xl: 2rem;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Transitions */
            --transition-all: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-colors: color 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ===== GLOBAL RESET & BASE STYLES ===== */
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-family-base);
            font-size: var(--font-size-base);
            line-height: 1.6;
            color: var(--gray-700);
            background: var(--gray-50);
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
            transition: var(--transition-colors);
        }

        ul {
            list-style: none;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-6);
        }

        /* ===== ENHANCED BUTTON STYLES ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            padding: var(--space-4) var(--space-6);
            border: none;
            border-radius: var(--radius-lg);
            font-size: var(--font-size-base);
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-all);
            position: relative;
            overflow: hidden;
            white-space: nowrap;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #1e40af, var(--primary-color));
            box-shadow: var(--shadow-xl);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-color);
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .btn-secondary:hover {
            background: white;
            border-color: var(--primary-color);
        }

        .btn-accent {
            background: linear-gradient(135deg, var(--accent-color), #fbbf24);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-accent:hover {
            background: linear-gradient(135deg, #f59e0b, var(--accent-color));
            box-shadow: var(--shadow-xl);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-lg {
            padding: var(--space-5) var(--space-8);
            font-size: var(--font-size-lg);
        }

        /* ===== SECTION STYLES ===== */
        .section {
            padding: var(--space-20) 0;
            position: relative;
        }

        .section-title {
            font-size: var(--font-size-4xl);
            font-weight: 700;
            text-align: center;
            margin-bottom: var(--space-16);
            color: var(--primary-color);
            position: relative;
            letter-spacing: -0.025em;
        }

        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, var(--accent-color), #fbbf24);
            margin: var(--space-6) auto 0;
            border-radius: var(--radius-sm);
        }

        .section-subtitle {
            font-size: var(--font-size-xl);
            color: var(--gray-600);
            text-align: center;
            max-width: 600px;
            margin: 0 auto var(--space-12);
            line-height: 1.7;
        }

        /* ===== ENHANCED HEADER STYLES ===== */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--gray-200);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-all);
        }

        .header-scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Admin Login Styles */
        .admin-login-container {
            position: absolute;
            top: 0;
            right: 0;
            z-index: 1001;
            padding: var(--space-2) var(--space-4);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-bottom-left-radius: var(--radius-lg);
            border-bottom-right-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }

        .admin-login-link {
            color: white;
            font-size: var(--font-size-xs);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: var(--space-2);
            padding: var(--space-1) var(--space-2);
            border-radius: var(--radius-md);
            transition: var(--transition-all);
        }

        .admin-login-link:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-1px);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-4) 0;
            position: relative;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            text-decoration: none;
            transition: var(--transition-all);
        }

        .logo:hover {
            transform: translateY(-1px);
        }

        .logo i {
            font-size: var(--font-size-3xl);
            color: var(--primary-color);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .logo h1 {
            font-size: var(--font-size-xl);
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            gap: var(--space-6);
            align-items: center;
        }

        nav ul li a {
            color: var(--gray-600);
            font-weight: 500;
            font-size: var(--font-size-sm);
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-md);
            transition: var(--transition-all);
            position: relative;
        }

        nav ul li a:hover {
            color: var(--primary-color);
            background: var(--gray-100);
            transform: translateY(-1px);
        }

        nav ul li a.active {
            background: var(--primary-color);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: var(--font-size-xl);
            color: var(--primary-color);
            cursor: pointer;
            padding: var(--space-2);
            border-radius: var(--radius-md);
            transition: var(--transition-all);
        }

        .mobile-menu-btn:hover {
            background: var(--gray-100);
            transform: translateY(-1px);
        }

        /* ===== ENHANCED HERO SECTION WITH AFRICAN STUDENTS BACKGROUND ===== */
        .hero {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            color: white;
            padding: var(--space-16) 0 var(--space-12);
            position: relative;
            overflow: hidden;
            min-height: 70vh;
            display: flex;
            align-items: center;
        }

        /* Creative Background with African Students */
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: 
                linear-gradient(
                    135deg,
                    rgba(30, 58, 138, 0.4) 0%,
                    rgba(59, 130, 246, 0.3) 50%,
                    rgba(245, 158, 11, 0.2) 100%
                ),
                url('assets/studying.jpg'),
                linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            background-size: cover, cover, 100% 100%;
            background-position: center, center, center;
            background-repeat: no-repeat, no-repeat, no-repeat;
            z-index: 1;
            clip-path: polygon(20% 0%, 100% 0%, 100% 100%, 0% 100%);
            opacity: 0.8;
        }

        /* Slanted overlay for smooth transition */
        .hero::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 55%;
            height: 100%;
            background: linear-gradient(
                45deg,
                rgba(30, 58, 138, 0.6) 0%,
                rgba(59, 130, 246, 0.4) 50%,
                transparent 100%
            );
            z-index: 2;
            clip-path: polygon(15% 0%, 100% 0%, 100% 100%, 0% 100%);
        }

        /* Decorative elements */
        .hero .hero-decoration {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="books" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23books)"/></svg>');
            opacity: 0.2;
            animation: float 25s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) translateX(0px) rotate(0deg); }
            25% { transform: translateY(-15px) translateX(5px) rotate(1deg); }
            50% { transform: translateY(0px) translateX(-5px) rotate(0deg); }
            75% { transform: translateY(10px) translateX(3px) rotate(-1deg); }
        }

        .hero-content {
            position: relative;
            z-index: 10;
            max-width: 900px;
            margin: 0 auto;
            text-align: left;
            padding-left: var(--space-6);
            animation: slideInLeft 1s ease-out;
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .hero h2 {
            font-size: var(--font-size-6xl);
            font-weight: 700;
            margin-bottom: var(--space-6);
            line-height: 1.1;
            letter-spacing: -0.025em;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            max-width: 70%;
            background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero p {
            font-size: var(--font-size-xl);
            margin-bottom: var(--space-8);
            opacity: 0.95;
            line-height: 1.7;
            max-width: 65%;
        }

        .hero-buttons {
            display: flex;
            gap: var(--space-4);
            justify-content: flex-start;
            flex-wrap: wrap;
            margin-top: var(--space-4);
        }

        .hero-buttons .btn {
            animation: fadeInScale 0.8s ease-out 0.6s both;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hero-buttons .btn:nth-child(2) {
            animation-delay: 0.8s;
        }

        .hero-buttons .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.8) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        /* ===== ENHANCED FEATURES SECTION ===== */
        .features {
            background: white;
            position: relative;
        }

        .features::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            clip-path: polygon(0 0, 100% 0, 100% 80%, 0 100%);
        }

        .features-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: var(--space-8);
            margin-top: var(--space-12);
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            padding: var(--space-8);
            text-align: center;
            transition: var(--transition-all);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--accent-color), #fbbf24);
            transform: translateX(-100%);
            transition: var(--transition-all);
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .feature-card:hover::before {
            transform: translateX(0);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(245, 158, 11, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--space-6);
            color: var(--primary-color);
            font-size: var(--font-size-3xl);
            position: relative;
            transition: var(--transition-all);
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1);
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(245, 158, 11, 0.2));
        }

        .feature-card h3 {
            font-size: var(--font-size-2xl);
            font-weight: 700;
            margin-bottom: var(--space-4);
            color: var(--primary-color);
        }

        .feature-card p {
            color: var(--gray-600);
            margin-bottom: var(--space-6);
            line-height: 1.7;
        }

        .feature-card .btn {
            margin-top: auto;
        }
            justify-content: center;
            margin: 0 auto 20px;
            color: var(--secondary-color);
            font-size: 2rem;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .feature-card p {
            color: var(--text-color);
            margin-bottom: 20px;
        }

        /* ===== ENHANCED HOW IT WORKS SECTION ===== */
        .how-it-works {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            position: relative;
        }

        .steps-container {
            display: flex;
            flex-direction: column;
            max-width: 900px;
            margin: 0 auto;
            position: relative;
        }

        .step {
            display: flex;
            margin-bottom: var(--space-16);
            position: relative;
            align-items: flex-start;
        }

        .step:last-child {
            margin-bottom: 0;
        }

        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 80px;
            left: 40px;
            width: 3px;
            height: calc(100% - 60px);
            background: linear-gradient(180deg, var(--secondary-color), var(--accent-color));
            border-radius: var(--radius-sm);
        }

        .step-number {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-2xl);
            font-weight: 700;
            margin-right: var(--space-8);
            flex-shrink: 0;
            position: relative;
            z-index: 1;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-all);
        }

        .step:hover .step-number {
            transform: scale(1.1);
            box-shadow: var(--shadow-xl);
        }

        .step-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            box-shadow: var(--shadow-md);
            flex-grow: 1;
            transition: var(--transition-all);
        }

        .step:hover .step-content {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .step-content h3 {
            font-size: var(--font-size-2xl);
            font-weight: 700;
            margin-bottom: var(--space-3);
            color: var(--primary-color);
        }

        .step-content p {
            color: var(--gray-600);
            line-height: 1.7;
        }

        /* ===== ENHANCED CTA SECTION ===== */
        .cta {
            background: linear-gradient(135deg, var(--accent-color) 0%, #f97316 50%, #ea580c 100%);
            color: white;
            text-align: center;
            padding: var(--space-24) 0;
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="2" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            animation: drift 30s ease-in-out infinite;
        }

        @keyframes drift {
            0%, 100% { transform: translateX(0) translateY(0); }
            33% { transform: translateX(10px) translateY(-5px); }
            66% { transform: translateX(-5px) translateY(10px); }
        }

        .cta .container {
            position: relative;
            z-index: 1;
        }

        .cta h2 {
            font-size: var(--font-size-5xl);
            font-weight: 700;
            margin-bottom: var(--space-6);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            letter-spacing: -0.025em;
        }

        .cta p {
            font-size: var(--font-size-xl);
            margin-bottom: var(--space-8);
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
            opacity: 0.95;
        }

        .cta .btn {
            background: rgba(255, 255, 255, 0.95);
            color: var(--accent-color);
            font-weight: 700;
            padding: var(--space-5) var(--space-10);
            font-size: var(--font-size-lg);
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .cta .btn:hover {
            background: white;
            color: var(--primary-color);
            border-color: white;
            transform: translateY(-3px);
        }

        /* ===== ENHANCED TESTIMONIALS SECTION ===== */
        .testimonials {
            background: white;
            position: relative;
        }

        .testimonials-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: var(--space-8);
        }

        .testimonial-card {
            background: linear-gradient(135deg, var(--gray-50) 0%, rgba(255, 255, 255, 0.9) 100%);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-2xl);
            padding: var(--space-8);
            box-shadow: var(--shadow-lg);
            position: relative;
            transition: var(--transition-all);
            backdrop-filter: blur(10px);
        }

        .testimonial-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-2xl);
        }

        .testimonial-card::before {
            content: '"';
            font-size: 6rem;
            color: var(--primary-color);
            opacity: 0.1;
            position: absolute;
            top: var(--space-4);
            left: var(--space-6);
            font-family: Georgia, serif;
            line-height: 1;
            font-weight: 700;
        }

        .testimonial-content {
            margin-bottom: var(--space-6);
            position: relative;
            z-index: 1;
            font-style: italic;
            line-height: 1.7;
            color: var(--gray-700);
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: var(--space-4);
        }

        .testimonial-author img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
            box-shadow: var(--shadow-md);
        }

        .author-info h4 {
            font-size: var(--font-size-lg);
            font-weight: 600;
            margin-bottom: var(--space-1);
            color: var(--primary-color);
        }

        .author-info p {
            font-size: var(--font-size-sm);
            color: var(--gray-500);
            font-weight: 500;
        }

        /* Admin Login Link */
        .admin-login-link {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 0.8rem;
            color: #64748b;
            opacity: 0.6;
            transition: opacity 0.3s;
        }

        .admin-login-link:hover {
            opacity: 1;
            color: var(--primary-color);
        }

        /* ===== ENHANCED FOOTER STYLES ===== */
        footer {
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            color: var(--gray-300);
            padding: var(--space-20) 0 var(--space-6);
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
        }

        .footer-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-12);
            margin-bottom: var(--space-12);
        }

        .footer-section h3 {
            font-size: var(--font-size-lg);
            font-weight: 600;
            margin-bottom: var(--space-6);
            color: white;
            position: relative;
            padding-bottom: var(--space-3);
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            border-radius: var(--radius-sm);
        }

        .footer-section p {
            margin-bottom: var(--space-4);
            color: var(--gray-400);
            line-height: 1.7;
        }

        .footer-section ul li {
            margin-bottom: var(--space-3);
        }

        .footer-section ul li a {
            color: var(--gray-400);
            transition: var(--transition-colors);
            display: flex;
            align-items: center;
            gap: var(--space-2);
            padding: var(--space-1) 0;
        }

        .footer-section ul li a:hover {
            color: var(--secondary-color);
            transform: translateX(4px);
        }

        .contact-info li {
            display: flex;
            align-items: flex-start;
            margin-bottom: var(--space-4);
        }

        .contact-info li i {
            margin-right: var(--space-3);
            color: var(--secondary-color);
            margin-top: var(--space-1);
            font-size: var(--font-size-sm);
        }

        .social-icons {
            display: flex;
            gap: var(--space-4);
            margin-top: var(--space-6);
        }

        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: var(--gray-400);
            transition: var(--transition-all);
            backdrop-filter: blur(10px);
        }

        .social-icons a:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .footer-bottom {
            text-align: center;
            padding-top: var(--space-6);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--gray-500);
            font-size: var(--font-size-sm);
        }

        /* ===== ENHANCED RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .section-title {
                font-size: var(--font-size-3xl);
            }
            
            .hero h2 {
                font-size: var(--font-size-5xl);
            }

            .features-container {
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: var(--space-6);
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: var(--space-4);
            }

            .logo {
                justify-content: center;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
                gap: var(--space-2);
            }

            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: var(--space-4);
                right: 0;
            }

            nav {
                display: none;
                width: 100%;
            }

            nav.show {
                display: block;
            }

            nav ul {
                flex-direction: column;
                background: white;
                border-radius: var(--radius-lg);
                box-shadow: var(--shadow-lg);
                padding: var(--space-4);
                margin-top: var(--space-4);
            }

            nav ul li a {
                display: block;
                text-align: center;
                padding: var(--space-3) var(--space-4);
            }

            .admin-login-container {
                position: relative;
                margin-bottom: var(--space-4);
                border-radius: var(--radius-lg);
            }
            
            .hero {
                padding: var(--space-12) 0 var(--space-8);
                min-height: 60vh;
            }

            /* Adjust background image for tablets */
            .hero::before {
                width: 60%;
                clip-path: polygon(30% 0%, 100% 0%, 100% 100%, 10% 100%);
            }

            .hero::after {
                width: 65%;
                clip-path: polygon(25% 0%, 100% 0%, 100% 100%, 5% 100%);
            }

            .hero-content {
                text-align: center;
                padding-left: 0;
            }
            
            .hero h2 {
                font-size: var(--font-size-4xl);
                max-width: 100%;
            }

            .hero p {
                font-size: var(--font-size-lg);
                max-width: 100%;
            }
            
            .hero-buttons {
                flex-direction: column;
                gap: var(--space-3);
                align-items: center;
                justify-content: center;
            }

            .hero-buttons .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .step {
                flex-direction: column;
                align-items: center;
                text-align: center;
                margin-bottom: var(--space-12);
            }
            
            .step-number {
                margin-right: 0;
                margin-bottom: var(--space-6);
            }
            
            .step:not(:last-child)::after {
                display: none;
            }
            
            .section {
                padding: var(--space-16) 0;
            }

            .features-container,
            .testimonials-container {
                grid-template-columns: 1fr;
                gap: var(--space-6);
            }

            .cta h2 {
                font-size: var(--font-size-3xl);
            }

            .cta p {
                font-size: var(--font-size-lg);
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 var(--space-4);
            }

            /* Mobile background image adjustments */
            .hero::before {
                width: 100%;
                clip-path: none;
                opacity: 0.3;
                background-position: center top;
            }

            .hero::after {
                width: 100%;
                clip-path: none;
                background: linear-gradient(
                    180deg,
                    rgba(30, 58, 138, 0.8) 0%,
                    rgba(59, 130, 246, 0.6) 50%,
                    rgba(245, 158, 11, 0.4) 100%
                );
            }

            .hero-content {
                text-align: center;
                padding: var(--space-6);
                background: rgba(0, 0, 0, 0.3);
                border-radius: var(--radius-2xl);
                backdrop-filter: blur(10px);
                margin: var(--space-4);
            }

            .section-title {
                font-size: var(--font-size-2xl);
            }
            
            .feature-card, 
            .testimonial-card,
            .step-content {
                padding: var(--space-6);
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: var(--space-8);
            }

            .hero h2 {
                font-size: var(--font-size-3xl);
            }

            .btn {
                padding: var(--space-3) var(--space-5);
            }

            .btn-lg {
                padding: var(--space-4) var(--space-6);
            }
        }

        /* ===== ENHANCED ANIMATION UTILITIES ===== */
        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(30px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .animate-on-scroll {
            opacity: 0;
            transition: var(--transition-all);
        }

        .animate-on-scroll.animated {
            opacity: 1;
        }

        .feature-card {
            animation: fadeIn 0.6s ease-out forwards;
        }

        .feature-card:nth-child(1) { animation-delay: 0.1s; }
        .feature-card:nth-child(2) { animation-delay: 0.3s; }
        .feature-card:nth-child(3) { animation-delay: 0.5s; }

        .step {
            animation: fadeInLeft 0.6s ease-out forwards;
        }

        .step:nth-child(1) { animation-delay: 0.1s; }
        .step:nth-child(2) { animation-delay: 0.3s; }
        .step:nth-child(3) { animation-delay: 0.5s; }
        .step:nth-child(4) { animation-delay: 0.7s; }

        .testimonial-card {
            animation: fadeIn 0.6s ease-out forwards;
        }

        .testimonial-card:nth-child(1) { animation-delay: 0.1s; }
        .testimonial-card:nth-child(2) { animation-delay: 0.3s; }
        .testimonial-card:nth-child(3) { animation-delay: 0.5s; }

        /* ===== ACCESSIBILITY ENHANCEMENTS ===== */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* ===== SCROLL INDICATORS ===== */
        .scroll-indicator {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color), var(--accent-color));
            transform-origin: left;
            transform: scaleX(0);
            z-index: 9999;
            transition: transform 0.1s ease-out;
        }
    </style>
</head>
<body>
    <!-- Scroll Progress Indicator -->
    <div class="scroll-indicator" id="scrollIndicator"></div>
    
    <!-- Hidden Admin Login Link -->
    <a href="admin/login.php" class="admin-login-link">
        <i class="fas fa-user-shield"></i> Admin
    </a>
    <!-- Header -->
    <header>
        <!-- Admin Login Link -->
        <div class="admin-login-container">
            <a href="admin/login.php" class="admin-login-link">
                <i class="fas fa-user-shield"></i> Admin Login
            </a>
        </div>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-graduation-cap" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h1><?php echo SITE_NAME; ?></h1>
            </div>
            <button class="mobile-menu-btn" id="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="main-nav">
                <ul>
                    <li><a href="index.php" class="active">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="instructions.php">Scholarship Instructions</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <?php if(isLoggedIn()): ?>
                        <?php if(isAdmin()): ?>
                            <li><a href="admin/dashboard.php">Admin Panel</a></li>
                        <?php else: ?>
                            <li><a href="user/dashboard.php">My Account</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Hero Section with African Students Background -->
    <section class="hero">
        <div class="hero-decoration"></div>
        <div class="container hero-content">
            <h2>Empowering Education Through CDF Scholarships</h2>
            <p>The Moiben CDF Scholarship System provides educational support to help students in Moiben Constituency achieve their academic goals and build a brighter future for Kenya.</p>
            <div class="hero-buttons">
                <?php if(!isLoggedIn()): ?>
                    <a href="register.php" class="btn btn-accent">Apply for Scholarship</a>
                    <a href="instructions.php" class="btn">View Instructions</a>
                <?php else: ?>
                    <?php if(!isAdmin()): ?>
                        <a href="user/apply.php" class="btn btn-primary">Apply for Scholarship</a>
                        <a href="instructions.php" class="btn">View Instructions</a>
                    <?php else: ?>
                        <a href="admin/dashboard.php" class="btn btn-accent">Admin Dashboard</a>
                        <a href="admin/scholarship-requests.php" class="btn">View Applications</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section features">
        <div class="container">
            <h2 class="section-title">Why Choose Moiben CDF Scholarships?</h2>
            <div class="features-container">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Educational Support</h3>
                    <p>Access to educational scholarships to help you achieve your academic goals and advance your education.</p>
                    <a href="about.php" class="btn btn-primary">Learn More</a>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Transparent Process</h3>
                    <p>Clear selection criteria and timely processing to ensure scholarships are awarded fairly and efficiently.</p>
                    <a href="about.php" class="btn btn-primary">Learn More</a>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Community Impact</h3>
                    <p>Supporting local talent and contributing to the educational development of Moiben Constituency.</p>
                    <a href="about.php" class="btn btn-primary">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="section how-it-works">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <div class="steps-container">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Create Account</h3>
                        <p>Register with your personal and academic details to access the Moiben CDF Scholarship application system.</p>
                    </div>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Submit Application</h3>
                        <p>Complete the scholarship application form and upload required documents including academic records and proof of residence.</p>
                    </div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Evaluation Process</h3>
                        <p>Applications are evaluated based on academic merit, financial need, and constituency residency requirements.</p>
                    </div>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h3>Award Notification</h3>
                        <p>Successful applicants will be notified and scholarship funds will be disbursed directly to their educational institutions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Empower Your Education Journey</h2>
            <p>The Moiben CDF Scholarship Program is here to support your academic dreams. Apply today and be part of our commitment to educational excellence in our constituency.</p>
            <?php if(!isLoggedIn()): ?>
                <a href="register.php" class="btn">Apply Now</a>
            <?php else: ?>
                <?php if(!isAdmin()): ?>
                    <a href="user/apply.php" class="btn">Apply for Scholarship</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="section testimonials">
        <div class="container">
            <h2 class="section-title">Student Success Stories</h2>
            <div class="testimonials-container">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>The Moiben CDF Scholarship made my dream of becoming an engineer possible. Coming from a humble background in Moiben, this support transformed my life and my family's future.</p>
                    </div>
                    <div class="testimonial-author">
                        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iIzBFQTVFOSIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1zaXplPSIyMCIgdGV4dC1hbmNob3I9Im1pZGRsZSIgYWxpZ25tZW50LWJhc2VsaW5lPSJtaWRkbGUiIGZpbGw9IiNmZmZmZmYiPkpNPC90ZXh0Pjwvc3ZnPg==" alt="John Maiyo">
                        <div class="author-info">
                            <h4>John Maiyo</h4>
                            <p>Engineering Graduate, University of Nairobi</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>Thanks to the CDF scholarship, I was able to complete my medical studies. Now I've returned to serve at our local health center, giving back to the community that supported my education.</p>
                    </div>
                    <div class="testimonial-author">
                        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iIzFGNDBBRiIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1zaXplPSIyMCIgdGV4dC1hbmNob3I9Im1pZGRsZSIgYWxpZ25tZW50LWJhc2VsaW5lPSJtaWRkbGUiIGZpbGw9IiNmZmZmZmYiPkZLPC90ZXh0Pjwvc3ZnPg==" alt="Faith Kemboi">
                        <div class="author-info">
                            <h4>Faith Kemboi</h4>
                            <p>Medical Graduate, Kenyatta University</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>The scholarship not only funded my education but inspired me to excel. After completing my business degree, I started a successful agribusiness that now employs youth from our constituency.</p>
                    </div>
                    <div class="testimonial-author">
                        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI0Y5NzMxNiIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1zaXplPSIyMCIgdGV4dC1hbmNob3I9Im1pZGRsZSIgYWxpZ25tZW50LWJhc2VsaW5lPSJtaWRkbGUiIGZpbGw9IiNmZmZmZmYiPk9PPC90ZXh0Pjwvc3ZnPg==" alt="Oscar Ochieng">
                        <div class="author-info">
                            <h4>Oscar Ochieng</h4>
                            <p>Business Graduate, Strathmore University</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-section">
                    <h3>About Moiben CDF</h3>
                    <p>The Moiben Constituency Development Fund (CDF) Scholarship System is committed to empowering local students through education. We believe in investing in our youth to build a brighter future for our constituency.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="instructions.php">Scholarship Instructions</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="register.php">Apply for Scholarship</a></li>
                        <li><a href="login.php">Login</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <ul class="contact-info">
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Moiben CDF Office, Moiben</span>
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            <span>+254 700 000 000</span>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <span>scholarships@moibencdf.go.ke</span>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            <span>Monday - Friday: 8:00 AM - 5:00 PM</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript for Mobile Menu -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            
            mobileMenuBtn.addEventListener('click', function() {
                mainNav.classList.toggle('show');
            });
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const isClickInsideNav = mainNav.contains(event.target);
                const isClickOnMenuBtn = mobileMenuBtn.contains(event.target);
                
                if (!isClickInsideNav && !isClickOnMenuBtn && mainNav.classList.contains('show')) {
                    mainNav.classList.remove('show');
                }
            });
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth'
                        });
                        
                        // Close mobile menu after clicking a link
                        if (mainNav.classList.contains('show')) {
                            mainNav.classList.remove('show');
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>

