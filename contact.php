<?php
include 'includes/config.php';

// Initialize variables
$name = $email = $subject = $message = '';
$errors = [];
$success = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate name
    if (empty($_POST['name'])) {
        $errors['name'] = 'Name is required';
    } else {
        $name = sanitizeInput($_POST['name']);
    }
    
    // Validate email
    if (empty($_POST['email'])) {
        $errors['email'] = 'Email is required';
    } else {
        $email = sanitizeInput($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        }
    }
    
    // Validate subject
    if (empty($_POST['subject'])) {
        $errors['subject'] = 'Subject is required';
    } else {
        $subject = sanitizeInput($_POST['subject']);
    }
    
    // Validate message
    if (empty($_POST['message'])) {
        $errors['message'] = 'Message is required';
    } else {
        $message = sanitizeInput($_POST['message']);
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        $sql = "INSERT INTO enquiries (name, email, subject, message) VALUES ('$name', '$email', '$subject', '$message')";
        
        if (mysqli_query($conn, $sql)) {
            $success = true;
            $name = $email = $subject = $message = ''; // Clear form
        } else {
            $errors['db'] = 'Database error: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact <?php echo SITE_NAME; ?> for inquiries about student scholarships and financial assistance. Get in touch with our support team for help with your application.">
    <meta name="keywords" content="contact, student loans, scholarships, financial assistance, support, <?php echo SITE_NAME; ?>">
    <meta name="author" content="<?php echo SITE_NAME; ?>">
    <title>Contact Us - <?php echo SITE_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ContactPage",
        "name": "Contact <?php echo SITE_NAME; ?>",
        "description": "Contact page for <?php echo SITE_NAME; ?> student scholarship platform",
        "url": "<?php echo 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'] . '/contact.php'; ?>"
    }
    </script>
    <style>
        /* Enhanced Global Styles */
        :root {
            /* Enhanced Color Palette */
            --primary-color: #1e3a8a; /* Deep royal blue */
            --primary-light: #3b82f6; /* Lighter blue */
            --primary-dark: #1e40af; /* Darker blue */
            --secondary-color: #0ea5e9; /* Sky blue */
            --secondary-light: #38bdf8; /* Light sky blue */
            --accent-color: #f59e0b; /* Golden yellow */
            --accent-light: #fbbf24; /* Light golden */
            --success-color: #10b981; /* Emerald */
            --warning-color: #f59e0b; /* Amber */
            --danger-color: #ef4444; /* Red */
            --info-color: #06b6d4; /* Cyan */
            
            /* Neutral Colors */
            --white: #ffffff;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
            
            /* Text Colors */
            --text-primary: var(--gray-900);
            --text-secondary: var(--gray-700);
            --text-muted: var(--gray-500);
            --text-light: var(--gray-400);
            
            /* Background Colors */
            --bg-primary: var(--white);
            --bg-secondary: var(--gray-50);
            --bg-muted: var(--gray-100);
            
            /* Design System */
            --border-radius: 12px;
            --border-radius-sm: 8px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            /* Enhanced Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --gradient-secondary: linear-gradient(135deg, var(--secondary-color) 0%, var(--accent-color) 100%);
            --gradient-hero: linear-gradient(135deg, rgba(30, 58, 138, 0.95) 0%, rgba(14, 165, 233, 0.85) 100%);
            
            /* Transitions */
            --transition-fast: 0.15s ease-in-out;
            --transition-normal: 0.3s ease-in-out;
            --transition-slow: 0.5s ease-in-out;
            
            /* Typography */
            --font-family-sans: 'Inter', 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            --font-family-serif: 'Georgia', 'Times New Roman', serif;
            --font-family-mono: 'Fira Code', 'Monaco', 'Consolas', monospace;
            
            /* Font Weights */
            --font-weight-light: 300;
            --font-weight-normal: 400;
            --font-weight-medium: 500;
            --font-weight-semibold: 600;
            --font-weight-bold: 700;
            --font-weight-extrabold: 800;
            
            /* Font Sizes */
            --text-xs: 0.75rem; /* 12px */
            --text-sm: 0.875rem; /* 14px */
            --text-base: 1rem; /* 16px */
            --text-lg: 1.125rem; /* 18px */
            --text-xl: 1.25rem; /* 20px */
            --text-2xl: 1.5rem; /* 24px */
            --text-3xl: 1.875rem; /* 30px */
            --text-4xl: 2.25rem; /* 36px */
            --text-5xl: 3rem; /* 48px */
            --text-6xl: 3.75rem; /* 60px */
        }

        /* Enhanced Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        *:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        html {
            scroll-behavior: smooth;
            font-size: 16px;
        }

        body {
            font-family: var(--font-family-sans);
            font-weight: var(--font-weight-normal);
            line-height: 1.6;
            color: var(--text-primary);
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a {
            text-decoration: none;
            color: var(--secondary-color);
            transition: color 0.3s;
        }

        a:hover {
            color: var(--primary-color);
        }

        ul {
            list-style: none;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #153e75; /* Darker blue */
        }

        .btn-accent {
            background-color: var(--accent-color);
        }

        .btn-accent:hover {
            background-color: #ea580c; /* Darker orange */
        }

        .section {
            padding: 80px 0;
        }

        .section-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 50px;
            color: var(--primary-color);
            position: relative;
        }

        .section-title:after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background-color: var(--accent-color);
            margin: 15px auto 0;
            border-radius: 2px;
        }

        /* Enhanced Header with Glass Morphism */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all var(--transition-normal);
        }

        header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(25px) saturate(200%);
            -webkit-backdrop-filter: blur(25px) saturate(200%);
            box-shadow: var(--shadow-xl);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            transition: padding var(--transition-normal);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            transition: transform var(--transition-normal);
        }

        .logo:hover {
            transform: translateY(-2px);
        }

        .logo i {
            font-size: 2.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 2px 4px rgba(30, 58, 138, 0.3));
        }

        .logo h1 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.025em;
        }

        nav ul {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        nav ul li a {
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            padding: 0.75rem 1.25rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            position: relative;
            transition: all var(--transition-normal);
            border: 1px solid transparent;
        }

        nav ul li a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            border-radius: var(--border-radius);
            opacity: 0;
            transition: opacity var(--transition-normal);
            z-index: -1;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        nav ul li a:hover::before,
        nav ul li a.active::before {
            opacity: 1;
        }

        .mobile-menu-btn {
            display: none;
            background: var(--gradient-primary);
            border: none;
            padding: 0.75rem;
            border-radius: var(--border-radius);
            color: var(--white);
            font-size: var(--text-lg);
            cursor: pointer;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Page Header with Advanced Effects */
        .page-header {
            background: var(--gradient-hero);
            color: var(--white);
            padding: 5rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4wNSI+PGNpcmNsZSBjeD0iMzAiIGN5PSIzMCIgcj0iMiIvPjwvZz48L2c+PC9zdmc+');
            opacity: 1;
        }

        .page-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(180deg, transparent 0%, rgba(248, 250, 252, 0.1) 100%);
        }

        .page-header-content {
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease-out;
        }

        .page-header h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: var(--font-weight-bold);
            margin-bottom: 1.5rem;
            letter-spacing: -0.025em;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            animation: slideInDown 1s ease-out 0.2s both;
        }

        .page-header p {
            font-size: var(--text-xl);
            font-weight: var(--font-weight-normal);
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 2rem;
            line-height: 1.8;
            animation: fadeInUp 1s ease-out 0.4s both;
        }

        .breadcrumb {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            font-size: var(--text-sm);
            font-weight: var(--font-weight-medium);
            opacity: 0.9;
            animation: fadeInUp 1s ease-out 0.6s both;
        }

        .breadcrumb a {
            color: var(--white);
            text-decoration: none;
            padding: 0.25rem 0.5rem;
            border-radius: var(--border-radius-sm);
            transition: all var(--transition-normal);
        }

        .breadcrumb a:hover {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .breadcrumb .separator {
            color: rgba(255, 255, 255, 0.6);
            font-weight: var(--font-weight-light);
        }

        .contact-section {
            padding: 5rem 0;
            background: var(--bg-primary);
            position: relative;
        }

        .contact-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, var(--gray-200) 50%, transparent 100%);
        }

        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: start;
        }

        .contact-info {
            padding: 2.5rem;
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-muted) 100%);
            border-radius: var(--border-radius-lg);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
            transition: all var(--transition-normal);
        }

        .contact-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .contact-info:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .contact-info h3 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            letter-spacing: -0.025em;
        }

        .contact-info p {
            font-size: var(--text-base);
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 2rem;
        }

        .contact-details {
            margin-top: 2rem;
            display: grid;
            gap: 1.5rem;
        }

        .contact-details-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            background: var(--white);
            border-radius: var(--border-radius);
            border: 1px solid var(--gray-200);
            transition: all var(--transition-normal);
        }

        .contact-details-item:hover {
            transform: translateX(4px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-color);
        }

        .contact-details-item i {
            width: 3rem;
            height: 3rem;
            background: var(--gradient-primary);
            color: var(--white);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-lg);
            flex-shrink: 0;
            box-shadow: var(--shadow-md);
            transition: all var(--transition-normal);
        }

        .contact-details-item:hover i {
            transform: scale(1.1) rotate(5deg);
            box-shadow: var(--shadow-lg);
        }

        .contact-details-text h4 {
            font-size: var(--text-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--primary-color);
            margin-bottom: 0.25rem;
            letter-spacing: -0.025em;
        }

        .contact-details-text p {
            font-size: var(--text-sm);
            color: var(--text-secondary);
            line-height: 1.6;
            margin: 0;
        }

        .contact-form {
            padding: 2.5rem;
            background: var(--white);
            border-radius: var(--border-radius-lg);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
            transition: all var(--transition-normal);
        }

        .contact-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-secondary);
        }

        .contact-form:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-2xl);
        }

        .contact-form h3 {
            font-size: var(--text-2xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            letter-spacing: -0.025em;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .contact-form h3::before {
            content: '✉️';
            font-size: var(--text-xl);
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: var(--font-weight-semibold);
            font-size: var(--text-sm);
            color: var(--text-primary);
            letter-spacing: 0.025em;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid var(--gray-300);
            border-radius: var(--border-radius);
            font-size: var(--text-base);
            font-family: inherit;
            background: var(--white);
            transition: all var(--transition-normal);
            position: relative;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.1);
            transform: translateY(-1px);
        }

        .form-control:hover {
            border-color: var(--gray-400);
        }

        .form-control::placeholder {
            color: var(--text-muted);
            font-style: italic;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
            font-family: inherit;
        }

        .form-error {
            color: var(--danger-color);
            font-size: var(--text-sm);
            font-weight: var(--font-weight-medium);
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-error::before {
            content: '⚠️';
            font-size: var(--text-xs);
        }

        /* Enhanced Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            font-size: var(--text-base);
            font-weight: var(--font-weight-semibold);
            font-family: inherit;
            text-decoration: none;
            border: 2px solid transparent;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all var(--transition-normal);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            min-height: 48px;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left var(--transition-slow);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: var(--white);
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
            color: var(--white);
        }

        .btn-primary:active {
            transform: translateY(0);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--white);
            color: var(--primary-color);
            border-color: var(--primary-color);
            box-shadow: var(--shadow-sm);
        }

        .btn-secondary:hover {
            background: var(--primary-color);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Alert Components */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            border: 1px solid;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: var(--font-weight-medium);
            font-size: var(--text-sm);
            position: relative;
            overflow: hidden;
            animation: slideInDown 0.5s ease-out;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            border-color: #bbf7d0;
        }

        .alert-success::before {
            background: var(--success-color);
        }

        .alert-success i {
            color: var(--success-color);
            font-size: var(--text-lg);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #b91c1c;
            border-color: #fecaca;
        }

        .alert-danger::before {
            background: var(--danger-color);
        }

        .alert-danger i {
            color: var(--danger-color);
            font-size: var(--text-lg);
        }

        /* Enhanced Map Section */
        .map-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            position: relative;
        }

        .map-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, var(--gray-300) 50%, transparent 100%);
        }

        .map-section .section-title {
            font-size: var(--text-3xl);
            font-weight: var(--font-weight-bold);
            text-align: center;
            margin-bottom: 3rem;
            color: var(--primary-color);
            position: relative;
        }

        .map-section .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: var(--gradient-secondary);
            margin: 1rem auto 0;
            border-radius: 2px;
        }

        .map-container {
            height: 450px;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            position: relative;
            transition: all var(--transition-normal);
            border: 3px solid var(--white);
        }

        .map-container:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-2xl);
        }

        .map-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            opacity: 0;
            z-index: 1;
            transition: opacity var(--transition-normal);
        }

        .map-container:hover::before {
            opacity: 0.1;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
            position: relative;
            z-index: 2;
            transition: all var(--transition-normal);
        }

        /* Enhanced Footer */
        footer {
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            color: var(--white);
            padding: 4rem 0 1.5rem;
            position: relative;
            overflow: hidden;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.02) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.01) 0%, transparent 50%);
        }

        .footer-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 3rem;
            margin-bottom: 3rem;
            position: relative;
            z-index: 1;
        }

        .footer-section {
            animation: fadeInUp 1s ease-out;
        }

        .footer-section h3 {
            font-size: var(--text-xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: 1.5rem;
            color: var(--white);
            position: relative;
            padding-bottom: 0.75rem;
            letter-spacing: -0.025em;
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--gradient-secondary);
            border-radius: 2px;
        }

        .footer-section p {
            margin-bottom: 1rem;
            color: var(--gray-300);
            line-height: 1.8;
            font-size: var(--text-sm);
        }

        .footer-section ul li {
            margin-bottom: 0.75rem;
            transition: all var(--transition-normal);
        }

        .footer-section ul li:hover {
            transform: translateX(4px);
        }

        .footer-section ul li a {
            color: var(--gray-300);
            text-decoration: none;
            font-size: var(--text-sm);
            transition: all var(--transition-normal);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-section ul li a::before {
            content: '→';
            font-size: var(--text-xs);
            opacity: 0;
            transform: translateX(-10px);
            transition: all var(--transition-normal);
        }

        .footer-section ul li a:hover {
            color: var(--secondary-color);
        }

        .footer-section ul li a:hover::before {
            opacity: 1;
            transform: translateX(0);
        }

        .contact-info li {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
            transition: all var(--transition-normal);
        }

        .contact-info li:hover {
            transform: translateX(4px);
        }

        .contact-info li i {
            margin-right: 0.75rem;
            color: var(--secondary-color);
            margin-top: 0.25rem;
            font-size: var(--text-base);
            width: 20px;
            flex-shrink: 0;
        }

        .contact-info li span {
            color: var(--gray-300);
            font-size: var(--text-sm);
            line-height: 1.6;
        }

        .social-icons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
            color: var(--white);
            transition: all var(--transition-normal);
            text-decoration: none;
        }

        .social-icons a:hover {
            background: var(--gradient-secondary);
            transform: translateY(-3px) rotate(5deg);
            box-shadow: var(--shadow-lg);
            border-color: transparent;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--gray-400);
            font-size: var(--text-sm);
            position: relative;
            z-index: 1;
        }

        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .contact-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .page-header {
                padding: 4rem 0;
            }
            
            .contact-section {
                padding: 4rem 0;
            }
            
            .map-section {
                padding: 4rem 0;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
                position: relative;
                padding: 1rem 0;
            }
            
            .logo {
                justify-content: center;
            }
            
            .logo h1 {
                font-size: var(--text-xl);
            }
            
            .logo i {
                font-size: 2rem;
            }
            
            nav {
                display: none;
                width: 100%;
                position: absolute;
                top: 100%;
                left: 0;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
                border-top: 1px solid var(--gray-200);
                box-shadow: var(--shadow-lg);
                border-radius: 0 0 var(--border-radius) var(--border-radius);
                z-index: 1000;
            }
            
            nav.show {
                display: block;
                animation: slideDown 0.3s ease-out;
            }
            
            nav ul {
                flex-direction: column;
                gap: 0;
                padding: 1rem 0;
            }
            
            nav ul li {
                width: 100%;
            }
            
            nav ul li a {
                display: block;
                width: 100%;
                text-align: center;
                padding: 1rem;
                margin: 0;
                border-radius: 0;
                border-bottom: 1px solid var(--gray-100);
            }
            
            nav ul li:last-child a {
                border-bottom: none;
            }
            
            .mobile-menu-btn {
                display: block;
                position: absolute;
                top: 50%;
                right: 1rem;
                transform: translateY(-50%);
                z-index: 1001;
            }
            
            .page-header {
                padding: 3rem 0;
            }
            
            .page-header h1 {
                font-size: var(--text-3xl);
            }
            
            .contact-info,
            .contact-form {
                padding: 1.5rem;
            }
            
            .contact-details {
                gap: 1rem;
            }
            
            .contact-details-item {
                padding: 0.75rem;
            }
            
            .contact-details-item i {
                width: 2.5rem;
                height: 2.5rem;
                font-size: var(--text-base);
            }
            
            .map-container {
                height: 300px;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }
            
            .footer-section h3::after {
                left: 50%;
                transform: translateX(-50%);
            }
            
            .social-icons {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: var(--text-2xl);
            }
            
            .contact-info h3,
            .contact-form h3 {
                font-size: var(--text-xl);
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .contact-info,
            .contact-form {
                padding: 1rem;
            }
            
            .form-control {
                padding: 0.75rem;
            }
        }

        /* Enhanced Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        @keyframes bounce {
            0%, 20%, 53%, 80%, 100% {
                transform: translateY(0);
            }
            40%, 43% {
                transform: translateY(-10px);
            }
            70% {
                transform: translateY(-5px);
            }
            90% {
                transform: translateY(-2px);
            }
        }

        /* Scroll-triggered animations */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease-out;
        }

        .animate-on-scroll.in-view {
            opacity: 1;
            transform: translateY(0);
        }

        /* Loading states */
        .btn.loading {
            position: relative;
            color: transparent;
            pointer-events: none;
        }

        .btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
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
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="calculator.php">Loan Calculator</a></li>
                    <li><a href="contact.php" class="active">Contact Us</a></li>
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container page-header-content">
            <h1>Contact Us</h1>
            <p>Get in touch with our dedicated support team for assistance with your scholarship application, loan inquiries, or any questions about our services.</p>
            <div class="breadcrumb">
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <span class="separator">/</span>
                <span>Contact Us</span>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-container">
                <div class="contact-info">
                    <h3>Get in Touch</h3>
                    <p>Have questions about our student scholarships or need assistance with your application? Our team is here to help. Reach out to us using any of the contact methods below or fill out the form.</p>
                    
                    <div class="contact-details">
                        <div class="contact-details-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div class="contact-details-text">
                                <h4>Our Location</h4>
                                <p>University Way, Nairobi, Kenya</p>
                            </div>
                        </div>
                        
                        <div class="contact-details-item">
                            <i class="fas fa-phone-alt"></i>
                            <div class="contact-details-text">
                                <h4>Phone Number</h4>
                                <p>+254 700 000 000</p>
                            </div>
                        </div>
                        
                        <div class="contact-details-item">
                            <i class="fas fa-envelope"></i>
                            <div class="contact-details-text">
                                <h4>Email Address</h4>
                                <p>info@moibencdf.go.ke</p>
                            </div>
                        </div>
                        
                        <div class="contact-details-item">
                            <i class="fas fa-clock"></i>
                            <div class="contact-details-text">
                                <h4>Working Hours</h4>
                                <p>Monday - Friday: 8:00 AM - 5:00 PM</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="contact-form">
                    <h3>Send Us a Message</h3>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Thank you for your message! We will get back to you shortly.
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($errors['db'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $errors['db']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="contact.php" method="post">
                        <div class="form-group">
                            <label for="name">Your Name</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo $name; ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="form-error"><?php echo $errors['name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Your Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo $email; ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="form-error"><?php echo $errors['email']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" value="<?php echo $subject; ?>" required>
                            <?php if (isset($errors['subject'])): ?>
                                <div class="form-error"><?php echo $errors['subject']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Your Message</label>
                            <textarea id="message" name="message" class="form-control" rows="5" required><?php echo $message; ?></textarea>
                            <?php if (isset($errors['message'])): ?>
                                <div class="form-error"><?php echo $errors['message']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section">
        <div class="container">
            <h2 class="section-title">Find Us Here</h2>
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.8176501092563!2d36.81633091475808!3d-1.2809856990669648!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f10d0f3eb3c5f%3A0xd5e0d5f5a7c3d8e0!2sUniversity%20Way%2C%20Nairobi!5e0!3m2!1sen!2ske!4v1616661308647!5m2!1sen!2ske" allowfullscreen="" loading="lazy" title="<?php echo SITE_NAME; ?> Location Map"></iframe>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-section">
                    <h3>About MCDF</h3>
                    <p>The Student Scholarship Funding System (SLFS) is dedicated to providing financial assistance to students pursuing higher education in Kenya. Our mission is to ensure that financial constraints do not hinder talented students from achieving their academic goals.</p>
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
                        <li><a href="calculator.php">Scholarship Calculator</a></li>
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
                            <span>University Way, Nairobi, Kenya</span>
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            <span>+254 700 000 000</span>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <span>info@slfs.co.ke</span>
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

    <!-- Enhanced JavaScript for Advanced Functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Enhanced Mobile Menu Functionality
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mainNav = document.getElementById('main-nav');
            const header = document.querySelector('header');
            let isMenuOpen = false;
            
            // Mobile menu toggle with animation
            mobileMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                isMenuOpen = !isMenuOpen;
                
                if (isMenuOpen) {
                    mainNav.classList.add('show');
                    mobileMenuBtn.innerHTML = '<i class="fas fa-times"></i>';
                    document.body.style.overflow = 'hidden';
                } else {
                    mainNav.classList.remove('show');
                    mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                    document.body.style.overflow = '';
                }
            });
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                if (isMenuOpen && !mainNav.contains(event.target) && !mobileMenuBtn.contains(event.target)) {
                    mainNav.classList.remove('show');
                    mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                    document.body.style.overflow = '';
                    isMenuOpen = false;
                }
            });
            
            // Close mobile menu when clicking on nav links
            const navLinks = mainNav.querySelectorAll('a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        mainNav.classList.remove('show');
                        mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                        document.body.style.overflow = '';
                        isMenuOpen = false;
                    }
                });
            });
            
            // Enhanced Header Scroll Effect
            let lastScrollTop = 0;
            const scrollThreshold = 100;
            
            function handleScroll() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                
                if (scrollTop > scrollThreshold) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
                
                lastScrollTop = scrollTop;
            }
            
            // Throttled scroll event
            let ticking = false;
            window.addEventListener('scroll', function() {
                if (!ticking) {
                    requestAnimationFrame(function() {
                        handleScroll();
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            
            // Enhanced Form Validation and Submission
            const contactForm = document.querySelector('form[action=\"contact.php\"]');
            const submitBtn = contactForm.querySelector('button[type=\"submit\"]');
            const formInputs = contactForm.querySelectorAll('.form-control');
            
            // Real-time form validation
            formInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    validateField(input);
                });
                
                input.addEventListener('input', function() {
                    if (input.classList.contains('error')) {
                        validateField(input);
                    }
                });
            });
            
            function validateField(field) {
                const value = field.value.trim();
                const fieldName = field.name;
                let isValid = true;
                let errorMessage = '';
                
                // Remove existing error styling
                field.classList.remove('error');
                const existingError = field.parentNode.querySelector('.form-error');
                if (existingError) {
                    existingError.remove();
                }
                
                // Validation logic
                switch (fieldName) {\n                    case 'name':\n                        if (value.length < 2) {\n                            isValid = false;\n                            errorMessage = 'Name must be at least 2 characters long';\n                        }\n                        break;\n                    case 'email':\n                        const emailRegex = /^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/;\n                        if (!emailRegex.test(value)) {\n                            isValid = false;\n                            errorMessage = 'Please enter a valid email address';\n                        }\n                        break;\n                    case 'subject':\n                        if (value.length < 5) {\n                            isValid = false;\n                            errorMessage = 'Subject must be at least 5 characters long';\n                        }\n                        break;\n                    case 'message':\n                        if (value.length < 10) {\n                            isValid = false;\n                            errorMessage = 'Message must be at least 10 characters long';\n                        }\n                        break;\n                }\n                \n                if (!isValid) {\n                    field.classList.add('error');\n                    const errorDiv = document.createElement('div');\n                    errorDiv.className = 'form-error';\n                    errorDiv.textContent = errorMessage;\n                    field.parentNode.appendChild(errorDiv);\n                }\n                \n                return isValid;\n            }\n            \n            // Form submission with loading state\n            contactForm.addEventListener('submit', function(e) {\n                // Validate all fields before submission\n                let isFormValid = true;\n                formInputs.forEach(input => {\n                    if (!validateField(input)) {\n                        isFormValid = false;\n                    }\n                });\n                \n                if (isFormValid) {\n                    // Add loading state to button\n                    submitBtn.classList.add('loading');\n                    submitBtn.disabled = true;\n                }\n            });\n            \n            // Scroll-triggered animations\n            const animateElements = document.querySelectorAll('.contact-info, .contact-form, .map-container');\n            \n            function checkAnimations() {\n                animateElements.forEach(element => {\n                    const elementTop = element.getBoundingClientRect().top;\n                    const elementVisible = 150;\n                    \n                    if (elementTop < window.innerHeight - elementVisible) {\n                        element.classList.add('animate-on-scroll', 'in-view');\n                    }\n                });\n            }\n            \n            // Initial check and scroll listener for animations\n            checkAnimations();\n            window.addEventListener('scroll', checkAnimations);\n            \n            // Contact details hover effects\n            const contactItems = document.querySelectorAll('.contact-details-item');\n            contactItems.forEach(item => {\n                item.addEventListener('mouseenter', function() {\n                    this.style.transform = 'translateX(8px) scale(1.02)';\n                });\n                \n                item.addEventListener('mouseleave', function() {\n                    this.style.transform = 'translateX(0) scale(1)';\n                });\n            });\n            \n            // Auto-resize textarea\n            const textarea = document.querySelector('textarea[name=\"message\"]');\n            if (textarea) {\n                textarea.addEventListener('input', function() {\n                    this.style.height = 'auto';\n                    this.style.height = Math.min(this.scrollHeight, 200) + 'px';\n                });\n            }\n            \n            // Success/Error message auto-hide\n            const alerts = document.querySelectorAll('.alert');\n            alerts.forEach(alert => {\n                setTimeout(() => {\n                    alert.style.opacity = '0';\n                    alert.style.transform = 'translateY(-20px)';\n                    setTimeout(() => {\n                        alert.style.display = 'none';\n                    }, 300);\n                }, 5000);\n            });\n            \n            // Keyboard navigation improvements\n            document.addEventListener('keydown', function(e) {\n                // Close mobile menu with Escape key\n                if (e.key === 'Escape' && isMenuOpen) {\n                    mainNav.classList.remove('show');\n                    mobileMenuBtn.innerHTML = '<i class=\"fas fa-bars\"></i>';\n                    document.body.style.overflow = '';\n                    isMenuOpen = false;\n                }\n            });\n            \n            // Form accessibility improvements\n            formInputs.forEach(input => {\n                input.addEventListener('focus', function() {\n                    this.parentNode.classList.add('focused');\n                });\n                \n                input.addEventListener('blur', function() {\n                    this.parentNode.classList.remove('focused');\n                });\n            });\n            \n            // Performance optimization: Intersection Observer for animations\n            if ('IntersectionObserver' in window) {\n                const observerOptions = {\n                    threshold: 0.1,\n                    rootMargin: '0px 0px -50px 0px'\n                };\n                \n                const observer = new IntersectionObserver(function(entries) {\n                    entries.forEach(entry => {\n                        if (entry.isIntersecting) {\n                            entry.target.classList.add('animate-on-scroll', 'in-view');\n                            observer.unobserve(entry.target);\n                        }\n                    });\n                }, observerOptions);\n                \n                animateElements.forEach(element => {\n                    element.classList.add('animate-on-scroll');\n                    observer.observe(element);\n                });\n            }\n        });\n    </script>
</body>
</html>
