<?php

/**
 * Generate the EFBAS User Guide PDF (non-technical, with screenshots).
 *
 * Run: php guide/generate_guide.php
 * Output: guide/guide.pdf
 */

require __DIR__.'/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Read an image file and return a base64 data URI, resized to fit the PDF.
 */
function image_data_uri(string $path, int $maxWidth = 880): string
{
    if (! file_exists($path)) {
        return '';
    }

    $info = getimagesize($path);
    if ($info === false) {
        return '';
    }

    $mime = $info['mime'];
    $width = $info[0];
    $height = $info[1];

    // Resize if wider than maxWidth
    if ($width > $maxWidth && function_exists('imagecreatetruecolor')) {
        $newWidth = $maxWidth;
        $newHeight = (int) round($height * ($maxWidth / $width));

        $src = match ($mime) {
            'image/png' => imagecreatefrompng($path),
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/gif' => imagecreatefromgif($path),
            'image/webp' => imagecreatefromwebp($path),
            default => null,
        };

        if ($src) {
            $dst = imagecreatetruecolor($newWidth, $newHeight);

            // Preserve transparency for PNG
            if ($mime === 'image/png') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                imagefill($dst, 0, 0, $transparent);
            }

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($src);

            ob_start();
            match ($mime) {
                'image/png' => imagepng($dst),
                'image/jpeg' => imagejpeg($dst, null, 85),
                'image/gif' => imagegif($dst),
                'image/webp' => imagewebp($dst, null, 85),
                default => null,
            };
            $data = ob_get_clean();
            imagedestroy($dst);

            return 'data:'.$mime.';base64,'.base64_encode($data);
        }
    }

    return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
}

$screenshotsDir = __DIR__.'/screenshots';

$imgLogin = image_data_uri($screenshotsDir.'/00-login.png');
$imgRegister = image_data_uri($screenshotsDir.'/00-register.png');
$imgDashboard = image_data_uri($screenshotsDir.'/01-dashboard.png');
$imgTransactions = image_data_uri($screenshotsDir.'/02-transactions.png');
$imgBudgets = image_data_uri($screenshotsDir.'/03-budgets.png');
$imgCategories = image_data_uri($screenshotsDir.'/04-categories.png');
$imgForecastMonthly = image_data_uri($screenshotsDir.'/05-forecast-monthly.png');
$imgForecastYearly = image_data_uri($screenshotsDir.'/05-forecast-yearly.png');
$imgForecastWeekly = image_data_uri($screenshotsDir.'/05-forecast-weekly.png');
$imgAdviceMonthly = image_data_uri($screenshotsDir.'/06-advice-monthly.png');
$imgAdviceYearly = image_data_uri($screenshotsDir.'/06-advice-yearly.png');
$imgAdviceWeekly = image_data_uri($screenshotsDir.'/06-advice-weekly.png');
$imgProfile = image_data_uri($screenshotsDir.'/07-profile.png');

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 55px 50px 65px 50px;
        }

        * {
            font-family: 'DejaVu Sans', sans-serif;
        }

        body {
            font-size: 11px;
            color: #263238;
            line-height: 1.55;
        }

        .cover {
            text-align: center;
            padding-top: 150px;
        }

        .cover .app-name {
            font-size: 34px;
            font-weight: bold;
            color: #1e88e5;
            margin-bottom: 6px;
        }

        .cover .app-short {
            font-size: 22px;
            font-weight: bold;
            color: #1565c0;
            margin-bottom: 8px;
        }

        .cover .subtitle {
            font-size: 17px;
            color: #546e7a;
            margin-bottom: 50px;
        }

        .cover .version {
            font-size: 12px;
            color: #90a4ae;
        }

        h1 {
            font-size: 20px;
            color: #1e88e5;
            border-bottom: 2px solid #1e88e5;
            padding-bottom: 6px;
            margin-top: 26px;
        }

        h2 {
            font-size: 14px;
            color: #1565c0;
            margin-top: 16px;
            margin-bottom: 7px;
        }

        h3 {
            font-size: 12px;
            color: #37474f;
            margin-top: 12px;
            margin-bottom: 5px;
        }

        p {
            margin: 6px 0;
        }

        ul, ol {
            margin: 6px 0 6px 22px;
            padding: 0;
        }

        li {
            margin-bottom: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 9px 0;
            font-size: 10px;
        }

        th {
            background: #1e88e5;
            color: #ffffff;
            padding: 7px 9px;
            text-align: left;
        }

        td {
            border: 1px solid #cfd8dc;
            padding: 6px 9px;
            vertical-align: top;
        }

        tr:nth-child(even) td {
            background: #f5f9ff;
        }

        .note {
            background: #e3f2fd;
            border-left: 4px solid #1e88e5;
            padding: 9px 12px;
            margin: 10px 0;
            border-radius: 3px;
        }

        .warning {
            background: #fff3e0;
            border-left: 4px solid #fb8c00;
            padding: 9px 12px;
            margin: 10px 0;
            border-radius: 3px;
        }

        .tip {
            background: #e8f5e9;
            border-left: 4px solid #43a047;
            padding: 9px 12px;
            margin: 10px 0;
            border-radius: 3px;
        }

        .step {
            background: #f5f9ff;
            border: 1px solid #bbdefb;
            border-radius: 6px;
            padding: 9px 13px;
            margin: 7px 0;
        }

        .step .step-num {
            display: inline-block;
            background: #1e88e5;
            color: #ffffff;
            font-weight: bold;
            border-radius: 50%;
            width: 19px;
            height: 19px;
            text-align: center;
            line-height: 19px;
            font-size: 10.5px;
            margin-right: 7px;
        }

        .menu-name {
            font-weight: bold;
            color: #1565c0;
        }

        .screenshot {
            text-align: center;
            margin: 12px 0;
        }

        .screenshot img {
            max-width: 100%;
            border: 1px solid #b0bec5;
            border-radius: 4px;
        }

        .screenshot .caption {
            font-size: 9.5px;
            color: #78909c;
            margin-top: 4px;
            font-style: italic;
        }

        .page-break {
            page-break-before: always;
        }

        .footer {
            text-align: center;
            font-size: 9px;
            color: #90a4ae;
            margin-top: 28px;
        }
    </style>
</head>
<body>

<!-- ==================== COVER ==================== -->
<div class="cover">
    <div class="app-name">EXPENSE FORECASTING AND BUDGET ALERT SYSTEM</div>
    <div class="app-short">EFBAS</div>
    <div class="subtitle">Plan Smart. Spend Wise.</div>
    <div class="version">User Guide &nbsp;|&nbsp; Version 1.0 &nbsp;|&nbsp; November 2026</div>
</div>

<div class="page-break"></div>

<!-- ==================== WELCOME ==================== -->
<h1>Welcome!</h1>

<p>
    <strong>EFBAS</strong> (Expense Forecasting and Budget Alert System) is a simple tool that helps you
    keep track of your money. It lets you record how much money you <strong>earn</strong> (income) and how
    much you <strong>spend</strong> (expenses), so you always know where your money goes.
</p>

<p>With this app, you can:</p>
<ul>
    <li>Record your daily income and expenses.</li>
    <li>Set a spending limit (budget) for yourself.</li>
    <li>See charts that show your spending habits.</li>
    <li>Get an estimate of how much you will spend by the end of the month.</li>
    <li>Receive helpful money-saving tips.</li>
    <li>Get an email alert when you are close to or over your budget.</li>
</ul>

<div class="note">
    <strong>Good to know:</strong> All amounts are shown in Philippine Pesos (₱).
</div>

<div class="page-break"></div>

<!-- ==================== 1. REGISTRATION ==================== -->
<h1>1. Registration (Create an Account)</h1>

<p>
    Before you can use the app, you need to create your own account. This takes less than a minute.
</p>

<div class="step">
    <span class="step-num">1</span>
    Open the app in your web browser. You will see the <strong>Sign In</strong> page.
</div>

<div class="screenshot">
    <img src="{$imgLogin}" alt="Login page">
    <div class="caption">The Sign In page — click "Register" below the button.</div>
</div>

<div class="step">
    <span class="step-num">2</span>
    Look for the <strong>"Register"</strong> link below the Sign In button and click it.
</div>

<div class="step">
    <span class="step-num">3</span>
    Fill in the form with your details:
    <ul>
        <li><strong>First Name</strong> — your given name (required).</li>
        <li><strong>Middle Name</strong> — optional.</li>
        <li><strong>Last Name</strong> — your family name (required).</li>
        <li><strong>Age</strong> — optional.</li>
        <li><strong>Sex</strong> — choose Male or Female (optional).</li>
        <li><strong>Occupation</strong> — your job, e.g., "Teacher" (optional).</li>
        <li><strong>Email</strong> — use a valid email address (required).</li>
        <li><strong>Password</strong> — create a secret password with at least 8 characters (required).</li>
        <li><strong>Confirm Password</strong> — type the same password again (required).</li>
    </ul>
</div>

<div class="screenshot">
    <img src="{$imgRegister}" alt="Registration page">
    <div class="caption">The registration form — fill in your details and click "Create Account".</div>
</div>

<div class="step">
    <span class="step-num">4</span>
    Click the <strong>"Create Account"</strong> button.
</div>

<div class="step">
    <span class="step-num">5</span>
    Done! You will be logged in automatically and taken to your <strong>Dashboard</strong>.
</div>

<div class="tip">
    <strong>Tip:</strong> Choose a password you can remember but that others cannot guess.
    Do not share your password with anyone.
</div>

<div class="page-break"></div>

<!-- ==================== 2. LOGIN ==================== -->
<h1>2. Login (Sign In to Your Account)</h1>

<p>
    Once you have an account, you can log in anytime to see your finances.
</p>

<div class="step">
    <span class="step-num">1</span>
    Open the app. You will see the <strong>Sign In</strong> page.
</div>

<div class="step">
    <span class="step-num">2</span>
    Type the <strong>Email</strong> you used when you registered.
</div>

<div class="step">
    <span class="step-num">3</span>
    Type your <strong>Password</strong>.
</div>

<div class="step">
    <span class="step-num">4</span>
    (Optional) Tick <strong>"Remember me"</strong> so the app keeps you logged in on this device.
</div>

<div class="step">
    <span class="step-num">5</span>
    Click the <strong>"Sign In"</strong> button. You will be taken to your Dashboard.
</div>

<div class="screenshot">
    <img src="{$imgLogin}" alt="Login page">
    <div class="caption">Type your email and password, then click "Sign In".</div>
</div>

<h2>Logging Out</h2>
<p>
    When you are done using the app, click the <strong>"Logout"</strong> button at the bottom of the
    menu on the left side of the screen. This keeps your information safe, especially on shared computers.
</p>

<div class="warning">
    <strong>Heads up:</strong> If you forget your password, please contact the person who manages the
    system to help you reset it.
</div>

<div class="page-break"></div>

<!-- ==================== 3. THE MENU ==================== -->
<h1>3. The Menu (Navigation)</h1>

<p>
    After logging in, you will see a menu on the <strong>left side</strong> of the screen.
    This menu lets you move between the different parts of the app.
</p>

<table>
    <tr>
        <th style="width: 25%;">Menu Item</th>
        <th>What It Does</th>
    </tr>
    <tr>
        <td><span class="menu-name">Dashboard</span></td>
        <td>Shows a summary of your money — income, expenses, charts, and budget status.</td>
    </tr>
    <tr>
        <td><span class="menu-name">Transactions</span></td>
        <td>Where you record and manage your income and expenses.</td>
    </tr>
    <tr>
        <td><span class="menu-name">Budgets</span></td>
        <td>Where you set spending limits and see how much you have left.</td>
    </tr>
    <tr>
        <td><span class="menu-name">Categories</span></td>
        <td>Groups for your transactions, like "Food" or "Transportation".</td>
    </tr>
    <tr>
        <td><span class="menu-name">Forecast</span></td>
        <td>Shows an estimate of your spending by the end of the period.</td>
    </tr>
    <tr>
        <td><span class="menu-name">Advice</span></td>
        <td>Gives you simple money-saving tips based on your spending.</td>
    </tr>
    <tr>
        <td><span class="menu-name">Profile</span></td>
        <td>Lets you update your personal information, change your password, and pick a color theme.</td>
    </tr>
</table>

<p>
    Simply click any menu item to open that section. The rest of this guide explains each one in detail.
</p>

<div class="screenshot">
    <img src="{$imgDashboard}" alt="Dashboard with menu">
    <div class="caption">The menu is on the left side of the screen. Click any item to open that section.</div>
</div>

<div class="page-break"></div>

<!-- ==================== 4. DASHBOARD ==================== -->
<h1>4. Dashboard (Your Money at a Glance)</h1>

<p>
    The <span class="menu-name">Dashboard</span> is the first screen you see after logging in.
    It gives you a quick overview of your finances for the current month.
</p>

<div class="screenshot">
    <img src="{$imgDashboard}" alt="Dashboard overview">
    <div class="caption">The Dashboard — your money at a glance.</div>
</div>

<h2>4.1 The Summary Cards</h2>
<p>At the top of the Dashboard, you will see four boxes:</p>
<table>
    <tr>
        <th style="width: 30%;">Box</th>
        <th>What It Shows</th>
    </tr>
    <tr>
        <td><strong>Income (This Month)</strong></td>
        <td>Total money you received this month.</td>
    </tr>
    <tr>
        <td><strong>Expense (This Month)</strong></td>
        <td>Total money you spent this month.</td>
    </tr>
    <tr>
        <td><strong>Net (This Month)</strong></td>
        <td>Income minus expenses. A positive number means you saved money; a negative number means you spent more than you earned.</td>
    </tr>
    <tr>
        <td><strong>Total Net</strong></td>
        <td>Your overall balance across all recorded transactions.</td>
    </tr>
</table>

<h2>4.2 Daily Income vs Expense Chart</h2>
<p>
    This bar chart shows your income (green) and expenses (red) for each day of the month.
    It helps you see which days you spent the most.
</p>

<h2>4.3 Spending by Category</h2>
<p>
    This donut chart shows where your money went this month, divided by category
    (for example, Food, Transportation, Shopping). The bigger the slice, the more you spent on it.
</p>

<h2>4.4 Budget Status</h2>
<p>
    If you have set budgets, this section shows a progress bar for each one:
</p>
<ul>
    <li><strong>Green</strong> — you still have plenty of budget left.</li>
    <li><strong>Orange</strong> — you are getting close to your limit.</li>
    <li><strong>Red</strong> — you have reached or exceeded your limit.</li>
</ul>

<h2>4.5 Recent Transactions</h2>
<p>
    A list of your most recent income and expense records, so you can quickly see your latest activity.
</p>

<div class="page-break"></div>

<!-- ==================== 5. TRANSACTIONS ==================== -->
<h1>5. Transactions (Recording Your Money)</h1>

<p>
    The <span class="menu-name">Transactions</span> page is where you record every time you
    <strong>receive money</strong> (income) or <strong>spend money</strong> (expense).
</p>

<div class="screenshot">
    <img src="{$imgTransactions}" alt="Transactions page">
    <div class="caption">The Transactions page — your list of income and expenses.</div>
</div>

<h2>5.1 Adding a New Transaction</h2>
<div class="step">
    <span class="step-num">1</span>
    Click <span class="menu-name">Transactions</span> in the menu.
</div>
<div class="step">
    <span class="step-num">2</span>
    Click the <strong>"Add Transaction"</strong> button.
</div>
<div class="step">
    <span class="step-num">3</span>
    Choose the <strong>Type</strong>:
    <ul>
        <li><strong>Expense</strong> — money you spent (e.g., buying food).</li>
        <li><strong>Income</strong> — money you received (e.g., salary).</li>
    </ul>
</div>
<div class="step">
    <span class="step-num">4</span>
    Enter the <strong>Amount</strong> in pesos (₱).
</div>
<div class="step">
    <span class="step-num">5</span>
    Choose a <strong>Category</strong> (e.g., Food &amp; Dining, Transportation).
</div>
<div class="step">
    <span class="step-num">6</span>
    (Optional) Add a short <strong>Description</strong>, like "Lunch with friends".
</div>
<div class="step">
    <span class="step-num">7</span>
    Set the <strong>Date</strong> of the transaction.
</div>
<div class="step">
    <span class="step-num">8</span>
    Click <strong>"Add Transaction"</strong> to save it.
</div>

<h2>5.2 Editing a Transaction</h2>
<p>
    Made a mistake? No problem.
</p>
<ol>
    <li>Find the transaction in the list.</li>
    <li>Click the <strong>pencil icon</strong> (✏️) on the right side of that row.</li>
    <li>Change the details you need.</li>
    <li>Click <strong>"Save Changes"</strong>.</li>
</ol>

<h2>5.3 Deleting a Transaction</h2>
<ol>
    <li>Find the transaction in the list.</li>
    <li>Click the <strong>trash icon</strong> (🗑️) on the right side of that row.</li>
    <li>Confirm that you want to delete it.</li>
</ol>

<h2>5.4 Searching and Filtering</h2>
<p>If you have many transactions, you can find specific ones:</p>
<ul>
    <li><strong>Search box</strong> — type a word from the description (e.g., "lunch").</li>
    <li><strong>Type filter</strong> — show only Income or only Expenses.</li>
    <li><strong>Category filter</strong> — show only one category (e.g., only Food).</li>
    <li><strong>From / To dates</strong> — show transactions within a date range.</li>
</ul>

<div class="tip">
    <strong>Tip:</strong> Get into the habit of recording your transactions every day.
    It only takes a few seconds and keeps your records accurate.
</div>

<div class="page-break"></div>

<!-- ==================== 6. BUDGETS ==================== -->
<h1>6. Budgets (Setting Your Spending Limits)</h1>

<p>
    A <strong>budget</strong> is a limit you set for how much you want to spend in a certain period.
    For example, you can set a budget of ₱10,000 for food every month.
</p>

<div class="screenshot">
    <img src="{$imgBudgets}" alt="Budgets page">
    <div class="caption">The Budgets page — each budget shows how much you have spent.</div>
</div>

<h2>6.1 Creating a Budget</h2>
<div class="step">
    <span class="step-num">1</span>
    Click <span class="menu-name">Budgets</span> in the menu.
</div>
<div class="step">
    <span class="step-num">2</span>
    Click the <strong>"Add Budget"</strong> button.
</div>
<div class="step">
    <span class="step-num">3</span>
    Give your budget a <strong>Name</strong>, like "Food Budget".
</div>
<div class="step">
    <span class="step-num">4</span>
    Choose the <strong>Budget Period</strong>:
    <ul>
        <li><strong>Daily</strong> — limit for one day.</li>
        <li><strong>Weekly</strong> — limit for one week.</li>
        <li><strong>Monthly</strong> — limit for one month (most common).</li>
        <li><strong>Yearly</strong> — limit for one year.</li>
    </ul>
</div>
<div class="step">
    <span class="step-num">5</span>
    Enter the <strong>Budget Amount</strong> in pesos (₱).
</div>
<div class="step">
    <span class="step-num">6</span>
    Set the <strong>Alert Threshold</strong> — the percentage at which you want to be warned.
    The default is 75%, meaning you get an alert when you have used 75% of your budget.
</div>
<div class="step">
    <span class="step-num">7</span>
    Choose the <strong>Start Date</strong> (and an optional End Date).
</div>
<div class="step">
    <span class="step-num">8</span>
    Click <strong>"Create Budget"</strong>.
</div>

<h2>6.2 Reading Your Budget Card</h2>
<p>Each budget appears as a card showing:</p>
<ul>
    <li><strong>Spent</strong> — how much you have spent so far.</li>
    <li><strong>Percentage</strong> — how much of your budget you have used (e.g., 60%).</li>
    <li><strong>Progress bar</strong> — green (okay), orange (close to limit), red (limit reached).</li>
    <li><strong>Period dates</strong> — the start and end of the current period.</li>
</ul>

<h2>6.3 Editing a Budget</h2>
<ol>
    <li>Click the <strong>"Edit"</strong> button on the budget card.</li>
    <li>Change the details you need.</li>
    <li>Click <strong>"Save Changes"</strong>.</li>
</ol>

<h2>6.4 Turning a Budget On or Off</h2>
<p>
    Use the <strong>"Deactivate"</strong> or <strong>"Activate"</strong> button to pause or resume a budget.
    Paused budgets do not send alerts and are not counted in your dashboard.
</p>

<h2>6.5 Deleting a Budget</h2>
<p>Click the <strong>"Delete"</strong> button and confirm. This removes the budget and its alert history.</p>

<div class="page-break"></div>

<!-- ==================== 7. CATEGORIES ==================== -->
<h1>7. Categories (Organizing Your Spending)</h1>

<p>
    <strong>Categories</strong> are labels that group your transactions, so you can see at a glance
    where your money goes. For example: Food, Transportation, Shopping, Salary.
</p>

<div class="screenshot">
    <img src="{$imgCategories}" alt="Categories page">
    <div class="caption">The Categories page — built-in and custom categories.</div>
</div>

<h2>7.1 Built-in Categories</h2>
<p>The app already comes with common categories, such as:</p>
<ul>
    <li><strong>Income:</strong> Salary, Business, Freelance, Investment, Allowance.</li>
    <li><strong>Expenses:</strong> Food &amp; Dining, Transportation, Housing &amp; Rent, Utilities, Groceries, Healthcare, Education, Entertainment, Shopping.</li>
</ul>

<h2>7.2 Adding Your Own Category</h2>
<div class="step">
    <span class="step-num">1</span>
    Click <span class="menu-name">Categories</span> in the menu.
</div>
<div class="step">
    <span class="step-num">2</span>
    Click the <strong>"Add Category"</strong> button.
</div>
<div class="step">
    <span class="step-num">3</span>
    Type a <strong>Name</strong> for the category (e.g., "Pet Care").
</div>
<div class="step">
    <span class="step-num">4</span>
    Choose the <strong>Type</strong> — Income or Expense.
</div>
<div class="step">
    <span class="step-num">5</span>
    Pick a <strong>Color</strong> so you can recognize it easily in charts.
</div>
<div class="step">
    <span class="step-num">6</span>
    Click <strong>"Add Category"</strong>.
</div>

<h2>7.3 Deleting a Custom Category</h2>
<p>
    Click the <strong>trash icon</strong> on a category card that you created.
    Built-in categories cannot be deleted.
</p>

<div class="warning">
    <strong>Please note:</strong> If you delete a category, all transactions using that category
    will also be deleted. Be careful!
</div>

<div class="page-break"></div>

<!-- ==================== 8. FORECAST ==================== -->
<h1>8. Forecast (Predicting Your Spending)</h1>

<p>
    The <span class="menu-name">Forecast</span> page gives you an <strong>estimate</strong> of how much
    money you will spend by the end of the period, based on how you have been spending so far.
    You can switch between <strong>Monthly</strong>, <strong>Yearly</strong>, and <strong>Weekly</strong>
    views using the buttons at the top of the page.
</p>

<h2>8.1 Monthly View</h2>
<p>
    The default view. It estimates your income and expenses for the current month.
</p>
<div class="screenshot">
    <img src="{$imgForecastMonthly}" alt="Forecast monthly view">
    <div class="caption">Forecast — Monthly view (November 2026).</div>
</div>

<h2>8.2 Yearly View</h2>
<p>
    Click <strong>"Yearly"</strong> to see the estimate for the whole year.
    The averages change to "Avg Yearly" and the chart shows all 12 months.
</p>
<div class="screenshot">
    <img src="{$imgForecastYearly}" alt="Forecast yearly view">
    <div class="caption">Forecast — Yearly view (2026).</div>
</div>

<h2>8.3 Weekly View</h2>
<p>
    Click <strong>"Weekly"</strong> to see the estimate for the current week.
    The averages change to "Avg Weekly" and the chart shows each day of the week.
</p>
<div class="screenshot">
    <img src="{$imgForecastWeekly}" alt="Forecast weekly view">
    <div class="caption">Forecast — Weekly view (Nov 23 – Nov 29, 2026).</div>
</div>

<h2>8.4 What You Will See</h2>
<table>
    <tr>
        <th style="width: 35%;">Item</th>
        <th>What It Means</th>
    </tr>
    <tr>
        <td><strong>Avg Daily / Weekly / Monthly / Yearly Income</strong></td>
        <td>How much money you receive on average in the selected period.</td>
    </tr>
    <tr>
        <td><strong>Avg Daily / Weekly / Monthly / Yearly Expense</strong></td>
        <td>How much money you spend on average in the selected period.</td>
    </tr>
    <tr>
        <td><strong>Projected Income</strong></td>
        <td>Estimated total income by the end of the period.</td>
    </tr>
    <tr>
        <td><strong>Projected Expense</strong></td>
        <td>Estimated total spending by the end of the period.</td>
    </tr>
    <tr>
        <td><strong>Projected End-of-Period Balance</strong></td>
        <td>Estimated money left over (or short) at the end of the period.</td>
    </tr>
</table>

<h2>8.5 The Forecast Chart</h2>
<p>
    A line chart shows how your income, expenses, and balance are expected to grow for the rest of the period.
    This helps you plan ahead.
</p>

<h2>8.6 Budget Projections</h2>
<p>
    For each of your budgets, the app shows whether you are expected to stay
    <strong>"On Track"</strong> or go <strong>"At Risk"</strong> (likely to exceed your limit) by the end of the period.
</p>

<h2>8.7 Comparing with the Previous Period</h2>
<p>
    The app compares the current period with the previous one, showing whether your income or expenses
    went up or down, and by how much.
</p>

<div class="note">
    <strong>Remember:</strong> This is only an estimate. Your actual numbers will change as you
    record new transactions.
</div>

<div class="page-break"></div>

<!-- ==================== 9. ADVICE ==================== -->
<h1>9. Advice (Money-Saving Tips)</h1>

<p>
    The <span class="menu-name">Advice</span> page gives you simple, personal tips to help you
    manage your money better. Like the Forecast page, you can switch between
    <strong>Monthly</strong>, <strong>Yearly</strong>, and <strong>Weekly</strong> views.
</p>

<h2>9.1 Monthly View</h2>
<div class="screenshot">
    <img src="{$imgAdviceMonthly}" alt="Advice monthly view">
    <div class="caption">Advice — Monthly view (November 2026).</div>
</div>

<h2>9.2 Yearly View</h2>
<div class="screenshot">
    <img src="{$imgAdviceYearly}" alt="Advice yearly view">
    <div class="caption">Advice — Yearly view (2026).</div>
</div>

<h2>9.3 Weekly View</h2>
<div class="screenshot">
    <img src="{$imgAdviceWeekly}" alt="Advice weekly view">
    <div class="caption">Advice — Weekly view (Nov 23 – Nov 29, 2026).</div>
</div>

<h2>9.4 The 50/30/20 Rule</h2>
<p>
    A popular way to budget your income is the <strong>50/30/20 rule</strong>:
</p>
<table>
    <tr>
        <th style="width: 25%;">Part</th>
        <th style="width: 20%;">Share</th>
        <th>What It Covers</th>
    </tr>
    <tr>
        <td><strong>Needs</strong></td>
        <td>50%</td>
        <td>Things you must pay for: rent, food, utilities, transportation.</td>
    </tr>
    <tr>
        <td><strong>Wants</strong></td>
        <td>30%</td>
        <td>Things you enjoy: eating out, movies, shopping.</td>
    </tr>
    <tr>
        <td><strong>Savings</strong></td>
        <td>20%</td>
        <td>Money you keep for the future: savings, investments.</td>
    </tr>
</table>
<p>
    The chart on this page shows how your spending compares to these targets.
</p>

<h2>9.5 Budget Adherence</h2>
<p>
    This shows the status of each of your budgets: <strong>On Track</strong>, <strong>Nearing Limit</strong>,
    or <strong>Exceeded</strong>.
</p>

<h2>9.6 Personalized Advice</h2>
<p>
    Based on your records, the app may tell you things like:
</p>
<ul>
    <li>"You are spending more than you earn."</li>
    <li>"Your savings rate is below 20%."</li>
    <li>"Your Food budget has been exceeded."</li>
    <li>"You are on track. Keep it up!"</li>
</ul>

<h2>9.7 Top Spending Categories</h2>
<p>
    A list of the categories where you spent the most in the selected period, so you know where to cut back if needed.
</p>

<div class="tip">
    <strong>Tip:</strong> Use the advice to make small changes — like eating out less often —
    and watch your savings grow.
</div>

<div class="page-break"></div>

<!-- ==================== 10. PROFILE ==================== -->
<h1>10. Profile (Your Account Settings)</h1>

<p>
    The <span class="menu-name">Profile</span> page lets you update your personal information,
    change your password, and personalize the app with your own color theme.
</p>

<div class="screenshot">
    <img src="{$imgProfile}" alt="Profile page">
    <div class="caption">The Profile page — update your details, change your password, and pick a color theme.</div>
</div>

<h2>10.1 Updating Your Information</h2>
<div class="step">
    <span class="step-num">1</span>
    Click <span class="menu-name">Profile</span> in the menu.
</div>
<div class="step">
    <span class="step-num">2</span>
    Change your name, age, sex, occupation, or email as needed.
</div>
<div class="step">
    <span class="step-num">3</span>
    Click <strong>"Save Profile"</strong>.
</div>

<h2>10.2 Changing Your Password</h2>
<div class="step">
    <span class="step-num">1</span>
    In the <strong>Change Password</strong> section, type your <strong>current password</strong>.
</div>
<div class="step">
    <span class="step-num">2</span>
    Type a <strong>new password</strong> (at least 8 characters).
</div>
<div class="step">
    <span class="step-num">3</span>
    Type it again to <strong>confirm</strong>.
</div>
<div class="step">
    <span class="step-num">4</span>
    Click <strong>"Update Password"</strong>.
</div>

<h2>10.3 Choosing a Color Theme</h2>
<div class="step">
    <span class="step-num">1</span>
    In the <strong>Color Theme</strong> section, use the color picker to choose any color you like,
    or click one of the quick preset buttons (Ocean Blue, Forest Green, Violet, Sunset Orange).
</div>
<div class="step">
    <span class="step-num">2</span>
    Click <strong>"Save Theme"</strong>. The whole app changes to your chosen color.
</div>

<div class="tip">
    <strong>Tip:</strong> Change your password regularly and never share it with anyone.
</div>

<div class="page-break"></div>

<!-- ==================== 11. EMAIL ALERTS ==================== -->
<h1>11. Email Alerts (Budget Warnings)</h1>

<p>
    The app can <strong>email you automatically</strong> to warn you about your budget.
    You do not need to do anything — just make sure your email address is correct in your profile.
</p>

<h2>11.1 Types of Alerts</h2>
<table>
    <tr>
        <th style="width: 30%;">Alert</th>
        <th>When You Receive It</th>
    </tr>
    <tr>
        <td><strong>Threshold Reached</strong></td>
        <td>When you have used 75% (or your chosen percentage) of your budget.</td>
    </tr>
    <tr>
        <td><strong>Budget Exceeded</strong></td>
        <td>When you have spent 100% or more of your budget.</td>
    </tr>
    <tr>
        <td><strong>Daily Reminder</strong></td>
        <td>Once a day, while you remain at or above your alert level.</td>
    </tr>
</table>

<h2>11.2 What the Email Looks Like</h2>
<p>
    The email tells you which budget it is about, how much you have spent, how much your budget is,
    and what percentage you have used. It also includes a button that takes you straight to your Dashboard.
</p>

<div class="note">
    <strong>Good to know:</strong> The app checks your budgets once a day (at 8:00 AM) and sends
    the alerts automatically. You do not need to be logged in to receive them.
</div>

<div class="page-break"></div>

<!-- ==================== 12. FAQ ==================== -->
<h1>12. Frequently Asked Questions</h1>

<h3>Q1: How do I record money I received?</h3>
<p>
    Go to <strong>Transactions</strong> → <strong>Add Transaction</strong> → choose
    <strong>Income</strong> as the type, enter the amount, pick a category (like Salary), and save.
</p>

<h3>Q2: How do I record money I spent?</h3>
<p>
    Go to <strong>Transactions</strong> → <strong>Add Transaction</strong> → choose
    <strong>Expense</strong> as the type, enter the amount, pick a category (like Food &amp; Dining), and save.
</p>

<h3>Q3: Can I have more than one budget?</h3>
<p>
    Yes! You can create as many budgets as you like — for example, one for food, one for transportation,
    and one for shopping.
</p>

<h3>Q4: What does the percentage on my budget mean?</h3>
<p>
    It shows how much of your budget you have already used. For example, 60% means you have spent
    60% of your budget and have 40% left.
</p>

<h3>Q5: How do I get email alerts?</h3>
<p>
    Alerts are automatic. Just make sure the email in your <strong>Profile</strong> is correct.
    You will receive an email when you reach 75% of your budget, when you exceed it, and daily reminders after that.
</p>

<h3>Q6: Can I use the app on my phone?</h3>
<p>
    Yes. The app works on phones and tablets too, though it is easiest to use on a computer or tablet.
</p>

<h3>Q7: Is my information private?</h3>
<p>
    Yes. Only you can see your transactions, budgets, and categories. Your password is stored securely.
</p>

<div class="page-break"></div>

<!-- ==================== 13. TROUBLESHOOTING ==================== -->
<h1>13. Common Problems and Solutions</h1>

<h3>I cannot log in</h3>
<ul>
    <li>Check that you typed your email and password correctly.</li>
    <li>Make sure Caps Lock is off.</li>
    <li>If you still cannot log in, contact the person who manages the system.</li>
</ul>

<h3>The page looks blank or broken</h3>
<ul>
    <li>Refresh the page (press F5 or Ctrl+R).</li>
    <li>Close the browser and open the app again.</li>
    <li>Try a different browser (Chrome, Firefox, or Edge).</li>
</ul>

<h3>I do not see my new transaction</h3>
<ul>
    <li>Refresh the page.</li>
    <li>Check the filters — make sure you are not filtering by a different type or category.</li>
</ul>

<h3>I am not receiving email alerts</h3>
<ul>
    <li>Check that your email address in <strong>Profile</strong> is correct.</li>
    <li>Check your spam or junk folder.</li>
    <li>Contact the person who manages the system if the problem continues.</li>
</ul>

<h3>I accidentally deleted something</h3>
<ul>
    <li>Deleted transactions and budgets cannot be restored. Please contact the person who manages
        the system for help.</li>
</ul>

<div class="footer">
    EFBAS — Expense Forecasting and Budget Alert System — Plan Smart. Spend Wise. — Version 1.0
</div>

</body>
</html>
HTML;

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);
$options->set('chroot', dirname(__DIR__));

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$outputPath = __DIR__.'/guide.pdf';
file_put_contents($outputPath, $dompdf->output());

echo "PDF generated successfully: {$outputPath}\n";
echo 'Size: '.round(filesize($outputPath) / 1024, 1)." KB\n";
