<?php
include 'includes/config.php';

// Define scholarship parameters if not already defined in config.php
if (!defined('MIN_SCHOLARSHIP_AMOUNT')) define('MIN_SCHOLARSHIP_AMOUNT', 10000);
// Update maximum scholarship amount to 100,000
if (!defined('MAX_SCHOLARSHIP_AMOUNT')) define('MAX_SCHOLARSHIP_AMOUNT', 100000);
if (!defined('MIN_SCHOLARSHIP_TERM')) define('MIN_SCHOLARSHIP_TERM', 1); // years
if (!defined('MAX_SCHOLARSHIP_TERM')) define('MAX_SCHOLARSHIP_TERM', 10); // years
// Set fixed interest rate to 4%
if (!defined('DEFAULT_INTEREST_RATE')) define('DEFAULT_INTEREST_RATE', 4); // fixed interest rate (%)

// Use the constants
$min_scholarship_amount = MIN_SCHOLARSHIP_AMOUNT;
$max_scholarship_amount = MAX_SCHOLARSHIP_AMOUNT;
$min_scholarship_term = MIN_SCHOLARSHIP_TERM;
$max_scholarship_term = MAX_SCHOLARSHIP_TERM;
$interest_rate = DEFAULT_INTEREST_RATE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scholarship Calculator - <?php echo SITE_NAME; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
<style>
    /* Global Styles */
    :root {
        --primary-color: #1e40af; /* Deep blue */
        --secondary-color: #0ea5e9; /* Sky blue */
        --accent-color: #f97316; /* Orange */
        --light-color: #f8fafc;
        --dark-color: #0f172a;
        --success-color: #22c55e;
        --warning-color: #eab308;
        --danger-color: #ef4444;
        --text-color: #334155;
        --border-radius: 8px;
        --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        line-height: 1.6;
        color: var(--text-color);
        background-color: #f1f5f9;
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

    .btn-success {
        background-color: var(--success-color);
    }

    .btn-success:hover {
        background-color: #15803d; /* Darker green */
    }

    .btn-secondary {
        background-color: #64748b;
    }

    .btn-secondary:hover {
        background-color: #475569;
    }

    /* Header Styles */
    header {
        background-color: white;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
    }

    .logo {
        display: flex;
        align-items: center;
    }

    .logo h1 {
        font-size: 1.5rem;
        color: var(--primary-color);
        font-weight: 700;
    }

    nav ul {
        display: flex;
        gap: 20px;
    }

    nav ul li a {
        color: var(--text-color);
        font-weight: 500;
        padding: 8px 12px;
        border-radius: var(--border-radius);
        transition: all 0.3s;
    }

    nav ul li a:hover, 
    nav ul li a.active {
        background-color: var(--primary-color);
        color: white;
    }

    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--primary-color);
        cursor: pointer;
    }

    /* Calculator Specific Styles */
    .calculator-section {
        padding: 60px 0;
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: white;
    }
    
    .calculator-container {
        max-width: 800px;
        margin: 0 auto;
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        overflow: hidden;
        color: var(--text-color);
    }
    
    .calculator-header {
        background-color: var(--primary-color);
        color: white;
        padding: 25px 30px;
        text-align: center;
    }
    
    .calculator-header h2 {
        font-size: 2rem;
        margin-bottom: 10px;
    }
    
    .calculator-header p {
        opacity: 0.9;
        max-width: 700px;
        margin: 0 auto;
    }
    
    .calculator-content {
        padding: 30px;
    }
    
    .calculator-form {
        margin-bottom: 30px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--dark-color);
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #cbd5e1;
        border-radius: var(--border-radius);
        font-size: 1rem;
        transition: border-color 0.3s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: var(--secondary-color);
        box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
    }
    
    .form-text {
        font-size: 0.875rem;
        color: #64748b;
        margin-top: 5px;
    }
    
    .form-row {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .form-col {
        flex: 1;
    }
    
    .calculator-buttons {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    
    .calculator-results {
        background-color: #f8fafc;
        padding: 20px;
        border-radius: 8px;
        margin-top: 30px;
        border: 1px solid #e2e8f0;
    }
    
    .result-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .result-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .result-row:last-child {
        border-bottom: none;
    }
    
    .result-label {
        font-weight: 500;
    }
    
    .result-value {
        font-weight: 600;
        color: var(--primary-color);
    }
    
    .calculator-info {
        margin-top: 30px;
        padding: 20px;
        background-color: #f0f9ff;
        border-radius: 8px;
        border-left: 4px solid var(--secondary-color);
    }
    
    .calculator-info h3 {
        color: var(--primary-color);
        margin-bottom: 10px;
        font-size: 1.2rem;
    }
    
    .calculator-info p {
        margin-bottom: 10px;
    }
    
    .calculator-info ul {
        padding-left: 20px;
        margin-bottom: 10px;
    }
    
    .calculator-info ul li {
        list-style-type: disc;
        margin-bottom: 5px;
    }
    
    .apply-now {
        text-align: center;
        margin-top: 30px;
    }
    
    .apply-now .btn {
        padding: 15px 30px;
        font-size: 1.1rem;
    }

    /* Footer */
    footer {
        background-color: var(--dark-color);
        color: white;
        padding: 20px 0;
        margin-top: 60px;
    }
    
    /* Responsive Styles */
    @media (max-width: 768px) {
        .header-container {
            flex-direction: column;
            text-align: center;
        }
        
        .logo {
            margin-bottom: 15px;
            justify-content: center;
        }
        
        nav ul {
            flex-direction: column;
            gap: 10px;
            text-align: center;
        }
        
        .mobile-menu-btn {
            display: block;
            position: absolute;
            top: 20px;
            right: 20px;
        }
        
        nav {
            display: none;
            width: 100%;
        }
        
        nav.show {
            display: block;
        }
        
        .header-container {
            position: relative;
            padding-top: 60px;
        }
        
        .form-row {
            flex-direction: column;
            gap: 0;
        }
        
        .calculator-buttons {
            flex-direction: column;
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
                <li><a href="calculator.php" class="active">Scholarship Calculator</a></li>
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

<!-- Calculator Section -->
<section class="calculator-section">
    <div class="container">
        <div class="calculator-container">
            <div class="calculator-header">
                <h2>Student Scholarship Calculator</h2>
                <p>Calculate your scholarship repayment schedule and see how much you'll pay over time</p>
            </div>
            
            <div class="calculator-content">
                <div class="calculator-form">
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="scholarship_amount">Scholarship Amount (<?php echo CURRENCY; ?>)</label>
                                <input type="number" id="scholarship_amount" class="form-control" value="50000" min="<?php echo $min_scholarship_amount; ?>" max="<?php echo $max_scholarship_amount; ?>">
                                <div class="form-text">Enter the scholarship amount you wish to request (max: <?php echo formatCurrency($max_scholarship_amount); ?>)</div>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="interest_rate">Interest Rate</label>
                                <div class="form-control" style="background-color: #f8fafc;"><?php echo $interest_rate; ?>% per annum (fixed)</div>
                                <div class="form-text">Fixed interest rate applied after first year</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="repayment_years">Repayment Period (Years)</label>
                                <select id="repayment_years" class="form-control">
                                    <option value="1">1 Year</option>
                                    <option value="2">2 Years</option>
                                    <option value="3">3 Years</option>
                                    <option value="4" selected>4 Years</option>
                                    <option value="5">5 Years</option>
                                    <option value="6">6 Years</option>
                                    <option value="8">8 Years</option>
                                    <option value="10">10 Years</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="monthly_payment">Monthly Payment (<?php echo CURRENCY; ?>)</label>
                                <input type="number" id="monthly_payment" class="form-control" placeholder="Enter amount (optional)">
                                <div class="form-text">Optional: Calculate how long it will take to repay</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="calculator-buttons">
                        <button type="button" id="calculate_btn" class="btn btn-success">Calculate</button>
                        <button type="button" id="reset_btn" class="btn btn-secondary">Reset</button>
                    </div>
                </div>
                
                <div class="calculator-results" id="results_container" style="display: none;">
                    <div class="result-title">Scholarship Repayment Summary</div>
                    
                    <div class="result-row">
                        <div class="result-label">Scholarship Amount:</div>
                        <div class="result-value" id="result_scholarship_amount"><?php echo CURRENCY; ?> 50,000</div>
                    </div>
                    
                    <div class="result-row">
                        <div class="result-label">Monthly Payment:</div>
                        <div class="result-value" id="result_monthly_payment"><?php echo CURRENCY; ?> 1,243.42</div>
                    </div>
                    
                    <div class="result-row">
                        <div class="result-label">Months to Pay-off:</div>
                        <div class="result-value" id="result_months">48 months</div>
                    </div>
                    
                    <div class="result-row">
                        <div class="result-label">Years to Pay-off:</div>
                        <div class="result-value" id="result_years">4 years</div>
                    </div>
                    
                    <div class="result-row">
                        <div class="result-label">Total Repayment:</div>
                        <div class="result-value" id="result_total_payment"><?php echo CURRENCY; ?> 59,684.16</div>
                    </div>
                    
                    <div class="result-row">
                        <div class="result-label">Total Interest:</div>
                        <div class="result-value" id="result_total_interest"><?php echo CURRENCY; ?> 9,684.16</div>
                    </div>
                </div>
                
                <div class="calculator-info">
                    <h3>About Student Scholarships</h3>
                    <p>The Moiben CDF Scholarship System (MCDF) provides scholarships to help students achieve their academic goals. Here's what you need to know:</p>
                    <ul>
                        <li>Scholarships range from <?php echo formatCurrency($min_scholarship_amount); ?> to <?php echo formatCurrency($max_scholarship_amount); ?></li>
                        <li>Repayment periods typically range from <?php echo $min_scholarship_term; ?> to <?php echo $max_scholarship_term; ?> years</li>
                        <li>Fixed interest rate of <?php echo $interest_rate; ?>% per annum (applied after the first year)</li>
                        <li>No interest charged if scholarship is fully repaid within the first year</li>
                        <li>No penalties for early repayment</li>
                        <li>Flexible repayment options available after graduation</li>
                    </ul>
                    <p>This calculator provides an estimate of your scholarship repayments. Actual terms may vary based on your application and eligibility.</p>
                </div>
                
                <div class="apply-now">
                    <?php if(!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-accent">Apply for a Student Scholarship Now</a>
                    <?php else: ?>
                        <?php if(!isAdmin()): ?>
                            <a href="user/apply.php" class="btn btn-accent">Apply for a Student Scholarship Now</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
    </div>
</footer>

<!-- JavaScript -->
<script>
    // Toggle mobile menu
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
        
        // Scholarship Calculator Functionality
        const scholarshipAmountInput = document.getElementById('scholarship_amount');
        const repaymentYearsSelect = document.getElementById('repayment_years');
        const monthlyPaymentInput = document.getElementById('monthly_payment');
        const calculateBtn = document.getElementById('calculate_btn');
        const resetBtn = document.getElementById('reset_btn');
        const resultsContainer = document.getElementById('results_container');
        
        // Result elements
        const resultScholarshipAmount = document.getElementById('result_scholarship_amount');
        const resultMonthlyPayment = document.getElementById('result_monthly_payment');
        const resultMonths = document.getElementById('result_months');
        const resultYears = document.getElementById('result_years');
        const resultTotalPayment = document.getElementById('result_total_payment');
        const resultTotalInterest = document.getElementById('result_total_interest');
        
        // Set maximum scholarship amount and fixed interest rate
        const maxScholarshipAmount = <?php echo $max_scholarship_amount; ?>;
        const interestRate = <?php echo $interest_rate; ?>;
        
        // Calculate button click handler
        calculateBtn.addEventListener('click', function() {
            // Get input values
            let scholarshipAmount = parseFloat(scholarshipAmountInput.value);
            const repaymentYears = parseInt(repaymentYearsSelect.value);
            const monthlyPayment = parseFloat(monthlyPaymentInput.value) || 0;
            
            // Validate inputs
            if (isNaN(scholarshipAmount) || scholarshipAmount <= 0) {
                alert('Please enter a valid scholarship amount');
                return;
            }
            
            // Check if scholarship amount exceeds maximum
            if (scholarshipAmount > maxScholarshipAmount) {
                alert(`The maximum scholarship amount allowed is ${formatCurrency(maxScholarshipAmount.toFixed(2))}`);
                scholarshipAmount = maxScholarshipAmount;
                scholarshipAmountInput.value = maxScholarshipAmount;
            }
            
            // Calculate monthly interest rate (only applied after first year)
            const monthlyInterestRate = interestRate / 100 / 12;
            
            // Calculate number of payments
            const numberOfPayments = repaymentYears * 12;
            
            let calculatedMonthlyPayment, calculatedMonths, calculatedYears;
            let totalInterest = 0;
            
            // If monthly payment is provided, calculate time to pay off
            if (monthlyPayment > 0) {
                // For loans paid within 1 year, no interest
                if (loanAmount / monthlyPayment <= 12) {
                    calculatedMonthlyPayment = monthlyPayment;
                    calculatedMonths = Math.ceil(loanAmount / monthlyPayment);
                    calculatedYears = (calculatedMonths / 12).toFixed(1);
                    totalInterest = 0;
                } else {
                    // For loans paid after 1 year, apply interest
                    // Calculate minimum payment required with interest
                    const minPayment = (scholarshipAmount * monthlyInterestRate) / (1 - Math.pow(1 + monthlyInterestRate, -(numberOfPayments - 12)));
                    
                    if (monthlyPayment < minPayment) {
                        alert(`The monthly payment must be at least ${formatCurrency(minPayment.toFixed(2))} to pay off the loan in ${repaymentYears} years with interest.`);
                        return;
                    }
                    
                    // First year - no interest
                    let remainingPrincipal = scholarshipAmount - (monthlyPayment * 12);
                    
                    if (remainingPrincipal <= 0) {
                        // Loan paid off within first year
                        calculatedMonthlyPayment = monthlyPayment;
                        calculatedMonths = Math.ceil(scholarshipAmount / monthlyPayment);
                        calculatedYears = (calculatedMonths / 12).toFixed(1);
                        totalInterest = 0;
                    } else {
                        // After first year - apply interest
                        // Formula to calculate number of months needed to pay off loan with interest
                        // M = -log(1 - (P * r) / PMT) / log(1 + r)
                        // Where:
                        // M = number of months
                        // P = principal (remaining loan amount)
                        // r = monthly interest rate
                        // PMT = monthly payment
                        
                        const additionalMonths = Math.ceil(-Math.log(1 - (remainingPrincipal * monthlyInterestRate) / monthlyPayment) / Math.log(1 + monthlyInterestRate));
                        calculatedMonths = 12 + additionalMonths;
                        calculatedYears = (calculatedMonths / 12).toFixed(1);
                        calculatedMonthlyPayment = monthlyPayment;
                        
                        // Calculate total interest (only on remaining principal after first year)
                        totalInterest = (calculatedMonthlyPayment * additionalMonths) - remainingPrincipal;
                    }
                }
            } else {
                // Calculate monthly payment based on loan amount, interest rate, and term
                if (repaymentYears <= 1) {
                    // No interest for 1 year loans
                    calculatedMonthlyPayment = scholarshipAmount / 12;
                    calculatedMonths = 12;
                    calculatedYears = 1;
                    totalInterest = 0;
                } else {
                    // First year payment without interest
                    const firstYearMonthlyPayment = scholarshipAmount / numberOfPayments;
                    const firstYearTotal = firstYearMonthlyPayment * 12;
                    
                    // Remaining principal after first year
                    const remainingPrincipal = scholarshipAmount - firstYearTotal;
                    
                    // Calculate payment for remaining period with interest
                    const remainingMonths = numberOfPayments - 12;
                    const remainingPayment = (remainingPrincipal * monthlyInterestRate) / (1 - Math.pow(1 + monthlyInterestRate, -remainingMonths));
                    
                    // Calculate weighted average monthly payment
                    calculatedMonthlyPayment = (firstYearMonthlyPayment * 12 + remainingPayment * remainingMonths) / numberOfPayments;
                    calculatedMonths = numberOfPayments;
                    calculatedYears = repaymentYears;
                    
                    // Calculate total interest (only on remaining principal after first year)
                    totalInterest = (remainingPayment * remainingMonths) - remainingPrincipal;
                }
            }
            
            // Calculate total payment
            const totalPayment = scholarshipAmount + totalInterest;
            
            // Update results
            resultScholarshipAmount.textContent = formatCurrency(scholarshipAmount.toFixed(2));
            resultMonthlyPayment.textContent = formatCurrency(calculatedMonthlyPayment.toFixed(2));
            resultMonths.textContent = `${calculatedMonths} months`;
            resultYears.textContent = `${calculatedYears} years`;
            resultTotalPayment.textContent = formatCurrency(totalPayment.toFixed(2));
            resultTotalInterest.textContent = formatCurrency(totalInterest.toFixed(2));
            
            // Show results
            resultsContainer.style.display = 'block';
        });
        
        // Reset button click handler
        resetBtn.addEventListener('click', function() {
            scholarshipAmountInput.value = '50000';
            repaymentYearsSelect.value = '4';
            monthlyPaymentInput.value = '';
            resultsContainer.style.display = 'none';
        });
        
        // Format currency function
        function formatCurrency(value) {
            return '<?php echo CURRENCY; ?> ' + parseFloat(value).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    });
</script>
</body>
</html>

