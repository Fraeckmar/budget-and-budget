"""
Generate the EFBAS User Guide DOCX (non-technical, with screenshots).

Run: python guide/generate_guide_docx.py
Output: guide/guide.docx
"""

import os

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Inches, Pt, RGBColor

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SCREENSHOTS_DIR = os.path.join(BASE_DIR, 'screenshots')
OUTPUT_PATH = os.path.join(BASE_DIR, 'guide.docx')

PRIMARY = RGBColor(0x1E, 0x88, 0xE5)
DARK_BLUE = RGBColor(0x15, 0x65, 0xC0)
DARK_TEXT = RGBColor(0x26, 0x32, 0x38)
GRAY = RGBColor(0x78, 0x90, 0x9C)


def img(name):
    path = os.path.join(SCREENSHOTS_DIR, name)
    return path if os.path.exists(path) else None


def add_heading(doc, text, level=1):
    h = doc.add_heading(text, level=level)
    for run in h.runs:
        run.font.color.rgb = PRIMARY if level == 1 else DARK_BLUE
        run.font.name = 'Calibri'
    return h


def add_para(doc, text, bold=False, italic=False, color=None, size=None):
    p = doc.add_paragraph()
    run = p.add_run(text)
    run.bold = bold
    run.italic = italic
    if color:
        run.font.color.rgb = color
    if size:
        run.font.size = Pt(size)
    return p


def add_bullets(doc, items):
    for item in items:
        doc.add_paragraph(item, style='List Bullet')


def add_steps(doc, steps):
    for i, step in enumerate(steps, 1):
        p = doc.add_paragraph()
        run = p.add_run(f'{i}. ')
        run.bold = True
        run.font.color.rgb = PRIMARY
        p.add_run(step)


def add_screenshot(doc, name, caption):
    path = img(name)
    if not path:
        return
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run()
    run.add_picture(path, width=Inches(6.0))
    cap = doc.add_paragraph()
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = cap.add_run(caption)
    r.italic = True
    r.font.size = Pt(9)
    r.font.color.rgb = GRAY


def add_note(doc, text, kind='note'):
    p = doc.add_paragraph()
    run = p.add_run(text)
    run.italic = True
    if kind == 'warning':
        run.font.color.rgb = RGBColor(0xFB, 0x8C, 0x00)
    elif kind == 'tip':
        run.font.color.rgb = RGBColor(0x43, 0xA0, 0x47)
    else:
        run.font.color.rgb = DARK_BLUE
    return p


def add_table(doc, headers, rows, widths=None):
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = 'Light Grid Accent 1'
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    hdr = table.rows[0].cells
    for i, h in enumerate(headers):
        hdr[i].text = ''
        run = hdr[i].paragraphs[0].add_run(h)
        run.bold = True
        run.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
    for row in rows:
        cells = table.add_row().cells
        for i, val in enumerate(row):
            cells[i].text = str(val)
    if widths:
        for i, w in enumerate(widths):
            for row in table.rows:
                row.cells[i].width = Inches(w)
    return table


def main():
    doc = Document()

    # Base style
    style = doc.styles['Normal']
    style.font.name = 'Calibri'
    style.font.size = Pt(11)
    style.font.color.rgb = DARK_TEXT

    # Margins
    for section in doc.sections:
        section.top_margin = Inches(0.8)
        section.bottom_margin = Inches(0.8)
        section.left_margin = Inches(0.9)
        section.right_margin = Inches(0.9)

    # ==================== COVER ====================
    for _ in range(6):
        doc.add_paragraph()
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run('EXPENSE FORECASTING AND BUDGET ALERT SYSTEM')
    run.bold = True
    run.font.size = Pt(26)
    run.font.color.rgb = PRIMARY

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run('EFBAS')
    run.bold = True
    run.font.size = Pt(18)
    run.font.color.rgb = DARK_BLUE

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run('Plan Smart. Spend Wise.')
    run.font.size = Pt(14)
    run.font.color.rgb = GRAY

    doc.add_paragraph()
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run('User Guide  |  Version 1.0  |  November 2026')
    run.font.size = Pt(11)
    run.font.color.rgb = GRAY

    doc.add_page_break()

    # ==================== WELCOME ====================
    add_heading(doc, 'Welcome!', 1)
    add_para(doc, 'EFBAS (Expense Forecasting and Budget Alert System) is a simple tool that helps you '
                  'keep track of your money. It lets you record how much money you earn (income) and how '
                  'much you spend (expenses), so you always know where your money goes.')
    add_para(doc, 'With this app, you can:')
    add_bullets(doc, [
        'Record your daily income and expenses.',
        'Set a spending limit (budget) for yourself.',
        'See charts that show your spending habits.',
        'Get an estimate of how much you will spend by the end of the month.',
        'Receive helpful money-saving tips.',
        'Get an email alert when you are close to or over your budget.',
    ])
    add_note(doc, 'Good to know: All amounts are shown in Philippine Pesos (₱).')

    doc.add_page_break()

    # ==================== 1. REGISTRATION ====================
    add_heading(doc, '1. Registration (Create an Account)', 1)
    add_para(doc, 'Before you can use the app, you need to create your own account. This takes less than a minute.')
    add_steps(doc, [
        'Open the app in your web browser. You will see the Sign In page.',
        'Look for the "Register" link below the Sign In button and click it.',
        'Fill in the form with your details: First Name (required), Middle Name (optional), Last Name (required), '
        'Age (optional), Sex (optional), Occupation (optional), Email (required), Password (at least 8 characters, required), '
        'and Confirm Password (required).',
        'Click the "Create Account" button.',
        'Done! You will be logged in automatically and taken to your Dashboard.',
    ])
    add_screenshot(doc, '00-login.png', 'The Sign In page — click "Register" below the button.')
    add_screenshot(doc, '00-register.png', 'The registration form — fill in your details and click "Create Account".')
    add_note(doc, 'Tip: Choose a password you can remember but that others cannot guess. Do not share your password with anyone.', 'tip')

    doc.add_page_break()

    # ==================== 2. LOGIN ====================
    add_heading(doc, '2. Login (Sign In to Your Account)', 1)
    add_para(doc, 'Once you have an account, you can log in anytime to see your finances.')
    add_steps(doc, [
        'Open the app. You will see the Sign In page.',
        'Type the Email you used when you registered.',
        'Type your Password.',
        '(Optional) Tick "Remember me" so the app keeps you logged in on this device.',
        'Click the "Sign In" button. You will be taken to your Dashboard.',
    ])
    add_screenshot(doc, '00-login.png', 'Type your email and password, then click "Sign In".')
    add_heading(doc, 'Logging Out', 2)
    add_para(doc, 'When you are done using the app, click the "Logout" button at the bottom of the menu on the '
                  'left side of the screen. This keeps your information safe, especially on shared computers.')
    add_note(doc, 'Heads up: If you forget your password, please contact the person who manages the system to help you reset it.', 'warning')

    doc.add_page_break()

    # ==================== 3. THE MENU ====================
    add_heading(doc, '3. The Menu (Navigation)', 1)
    add_para(doc, 'After logging in, you will see a menu on the left side of the screen. This menu lets you '
                  'move between the different parts of the app.')
    add_table(doc,
              ['Menu Item', 'What It Does'],
              [
                  ['Dashboard', 'Shows a summary of your money — income, expenses, charts, and budget status.'],
                  ['Transactions', 'Where you record and manage your income and expenses.'],
                  ['Budgets', 'Where you set spending limits and see how much you have left.'],
                  ['Categories', 'Groups for your transactions, like "Food" or "Transportation".'],
                  ['Forecast', 'Shows an estimate of your spending by the end of the period.'],
                  ['Advice', 'Gives you simple money-saving tips based on your spending.'],
                  ['Profile', 'Lets you update your personal information, change your password, and pick a color theme.'],
              ],
              widths=[1.5, 4.5])
    add_para(doc, 'Simply click any menu item to open that section. The rest of this guide explains each one in detail.')
    add_screenshot(doc, '01-dashboard.png', 'The menu is on the left side of the screen. Click any item to open that section.')

    doc.add_page_break()

    # ==================== 4. DASHBOARD ====================
    add_heading(doc, '4. Dashboard (Your Money at a Glance)', 1)
    add_para(doc, 'The Dashboard is the first screen you see after logging in. It gives you a quick overview '
                  'of your finances for the current month.')
    add_screenshot(doc, '01-dashboard.png', 'The Dashboard — your money at a glance.')
    add_heading(doc, '4.1 The Summary Cards', 2)
    add_para(doc, 'At the top of the Dashboard, you will see four boxes:')
    add_table(doc,
              ['Box', 'What It Shows'],
              [
                  ['Income (This Month)', 'Total money you received this month.'],
                  ['Expense (This Month)', 'Total money you spent this month.'],
                  ['Net (This Month)', 'Income minus expenses. A positive number means you saved money; a negative number means you spent more than you earned.'],
                  ['Total Net', 'Your overall balance across all recorded transactions.'],
              ],
              widths=[1.8, 4.2])
    add_heading(doc, '4.2 Daily Income vs Expense Chart', 2)
    add_para(doc, 'This bar chart shows your income (green) and expenses (red) for each day of the month. '
                  'It helps you see which days you spent the most.')
    add_heading(doc, '4.3 Spending by Category', 2)
    add_para(doc, 'This donut chart shows where your money went this month, divided by category (for example, '
                  'Food, Transportation, Shopping). The bigger the slice, the more you spent on it.')
    add_heading(doc, '4.4 Budget Status', 2)
    add_para(doc, 'If you have set budgets, this section shows a progress bar for each one:')
    add_bullets(doc, [
        'Green — you still have plenty of budget left.',
        'Orange — you are getting close to your limit.',
        'Red — you have reached or exceeded your limit.',
    ])
    add_heading(doc, '4.5 Recent Transactions', 2)
    add_para(doc, 'A list of your most recent income and expense records, so you can quickly see your latest activity.')

    doc.add_page_break()

    # ==================== 5. TRANSACTIONS ====================
    add_heading(doc, '5. Transactions (Recording Your Money)', 1)
    add_para(doc, 'The Transactions page is where you record every time you receive money (income) or spend '
                  'money (expense).')
    add_screenshot(doc, '02-transactions.png', 'The Transactions page — your list of income and expenses.')
    add_heading(doc, '5.1 Adding a New Transaction', 2)
    add_steps(doc, [
        'Click Transactions in the menu.',
        'Click the "Add Transaction" button.',
        'Choose the Type: Expense (money you spent) or Income (money you received).',
        'Enter the Amount in pesos (₱).',
        'Choose a Category (e.g., Food & Dining, Transportation).',
        '(Optional) Add a short Description, like "Lunch with friends".',
        'Set the Date of the transaction.',
        'Click "Add Transaction" to save it.',
    ])
    add_heading(doc, '5.2 Editing a Transaction', 2)
    add_para(doc, 'Made a mistake? No problem.')
    add_steps(doc, [
        'Find the transaction in the list.',
        'Click the pencil icon (✏️) on the right side of that row.',
        'Change the details you need.',
        'Click "Save Changes".',
    ])
    add_heading(doc, '5.3 Deleting a Transaction', 2)
    add_steps(doc, [
        'Find the transaction in the list.',
        'Click the trash icon (🗑️) on the right side of that row.',
        'Confirm that you want to delete it.',
    ])
    add_heading(doc, '5.4 Searching and Filtering', 2)
    add_para(doc, 'If you have many transactions, you can find specific ones:')
    add_bullets(doc, [
        'Search box — type a word from the description (e.g., "lunch").',
        'Type filter — show only Income or only Expenses.',
        'Category filter — show only one category (e.g., only Food).',
        'From / To dates — show transactions within a date range.',
    ])
    add_note(doc, 'Tip: Get into the habit of recording your transactions every day. It only takes a few seconds and keeps your records accurate.', 'tip')

    doc.add_page_break()

    # ==================== 6. BUDGETS ====================
    add_heading(doc, '6. Budgets (Setting Your Spending Limits)', 1)
    add_para(doc, 'A budget is a limit you set for how much you want to spend in a certain period. For example, '
                  'you can set a budget of ₱10,000 for food every month.')
    add_screenshot(doc, '03-budgets.png', 'The Budgets page — each budget shows how much you have spent.')
    add_heading(doc, '6.1 Creating a Budget', 2)
    add_steps(doc, [
        'Click Budgets in the menu.',
        'Click the "Add Budget" button.',
        'Give your budget a Name, like "Food Budget".',
        'Choose the Budget Period: Daily, Weekly, Monthly (most common), or Yearly.',
        'Enter the Budget Amount in pesos (₱).',
        'Set the Alert Threshold — the percentage at which you want to be warned. The default is 75%.',
        'Choose the Start Date (and an optional End Date).',
        'Click "Create Budget".',
    ])
    add_heading(doc, '6.2 Reading Your Budget Card', 2)
    add_para(doc, 'Each budget appears as a card showing:')
    add_bullets(doc, [
        'Spent — how much you have spent so far.',
        'Percentage — how much of your budget you have used (e.g., 60%).',
        'Progress bar — green (okay), orange (close to limit), red (limit reached).',
        'Period dates — the start and end of the current period.',
    ])
    add_heading(doc, '6.3 Editing a Budget', 2)
    add_steps(doc, [
        'Click the "Edit" button on the budget card.',
        'Change the details you need.',
        'Click "Save Changes".',
    ])
    add_heading(doc, '6.4 Turning a Budget On or Off', 2)
    add_para(doc, 'Use the "Deactivate" or "Activate" button to pause or resume a budget. Paused budgets do not '
                  'send alerts and are not counted in your dashboard.')
    add_heading(doc, '6.5 Deleting a Budget', 2)
    add_para(doc, 'Click the "Delete" button and confirm. This removes the budget and its alert history.')

    doc.add_page_break()

    # ==================== 7. CATEGORIES ====================
    add_heading(doc, '7. Categories (Organizing Your Spending)', 1)
    add_para(doc, 'Categories are labels that group your transactions, so you can see at a glance where your '
                  'money goes. For example: Food, Transportation, Shopping, Salary.')
    add_screenshot(doc, '04-categories.png', 'The Categories page — built-in and custom categories.')
    add_heading(doc, '7.1 Built-in Categories', 2)
    add_para(doc, 'The app already comes with common categories, such as:')
    add_bullets(doc, [
        'Income: Salary, Business, Freelance, Investment, Allowance.',
        'Expenses: Food & Dining, Transportation, Housing & Rent, Utilities, Groceries, Healthcare, Education, Entertainment, Shopping.',
    ])
    add_heading(doc, '7.2 Adding Your Own Category', 2)
    add_steps(doc, [
        'Click Categories in the menu.',
        'Click the "Add Category" button.',
        'Type a Name for the category (e.g., "Pet Care").',
        'Choose the Type — Income or Expense.',
        'Pick a Color so you can recognize it easily in charts.',
        'Click "Add Category".',
    ])
    add_heading(doc, '7.3 Deleting a Custom Category', 2)
    add_para(doc, 'Click the trash icon on a category card that you created. Built-in categories cannot be deleted.')
    add_note(doc, 'Please note: If you delete a category, all transactions using that category will also be deleted. Be careful!', 'warning')

    doc.add_page_break()

    # ==================== 8. FORECAST ====================
    add_heading(doc, '8. Forecast (Predicting Your Spending)', 1)
    add_para(doc, 'The Forecast page gives you an estimate of how much money you will spend by the end of the '
                  'period, based on how you have been spending so far. You can switch between Monthly, Yearly, '
                  'and Weekly views using the buttons at the top of the page.')
    add_heading(doc, '8.1 Monthly View', 2)
    add_para(doc, 'The default view. It estimates your income and expenses for the current month.')
    add_screenshot(doc, '05-forecast-monthly.png', 'Forecast — Monthly view (November 2026).')
    add_heading(doc, '8.2 Yearly View', 2)
    add_para(doc, 'Click "Yearly" to see the estimate for the whole year. The averages change to "Avg Yearly" '
                  'and the chart shows all 12 months.')
    add_screenshot(doc, '05-forecast-yearly.png', 'Forecast — Yearly view (2026).')
    add_heading(doc, '8.3 Weekly View', 2)
    add_para(doc, 'Click "Weekly" to see the estimate for the current week. The averages change to "Avg Weekly" '
                  'and the chart shows each day of the week.')
    add_screenshot(doc, '05-forecast-weekly.png', 'Forecast — Weekly view (Nov 23 – Nov 29, 2026).')
    add_heading(doc, '8.4 What You Will See', 2)
    add_table(doc,
              ['Item', 'What It Means'],
              [
                  ['Avg Daily / Weekly / Monthly / Yearly Income', 'How much money you receive on average in the selected period.'],
                  ['Avg Daily / Weekly / Monthly / Yearly Expense', 'How much money you spend on average in the selected period.'],
                  ['Projected Income', 'Estimated total income by the end of the period.'],
                  ['Projected Expense', 'Estimated total spending by the end of the period.'],
                  ['Projected End-of-Period Balance', 'Estimated money left over (or short) at the end of the period.'],
              ],
              widths=[2.6, 3.4])
    add_heading(doc, '8.5 The Forecast Chart', 2)
    add_para(doc, 'A line chart shows how your income, expenses, and balance are expected to grow for the rest '
                  'of the period. This helps you plan ahead.')
    add_heading(doc, '8.6 Budget Projections', 2)
    add_para(doc, 'For each of your budgets, the app shows whether you are expected to stay "On Track" or go '
                  '"At Risk" (likely to exceed your limit) by the end of the period.')
    add_heading(doc, '8.7 Comparing with the Previous Period', 2)
    add_para(doc, 'The app compares the current period with the previous one, showing whether your income or '
                  'expenses went up or down, and by how much.')
    add_note(doc, 'Remember: This is only an estimate. Your actual numbers will change as you record new transactions.')

    doc.add_page_break()

    # ==================== 9. ADVICE ====================
    add_heading(doc, '9. Advice (Money-Saving Tips)', 1)
    add_para(doc, 'The Advice page gives you simple, personal tips to help you manage your money better. Like '
                  'the Forecast page, you can switch between Monthly, Yearly, and Weekly views.')
    add_heading(doc, '9.1 Monthly View', 2)
    add_screenshot(doc, '06-advice-monthly.png', 'Advice — Monthly view (November 2026).')
    add_heading(doc, '9.2 Yearly View', 2)
    add_screenshot(doc, '06-advice-yearly.png', 'Advice — Yearly view (2026).')
    add_heading(doc, '9.3 Weekly View', 2)
    add_screenshot(doc, '06-advice-weekly.png', 'Advice — Weekly view (Nov 23 – Nov 29, 2026).')
    add_heading(doc, '9.4 The 50/30/20 Rule', 2)
    add_para(doc, 'A popular way to budget your income is the 50/30/20 rule:')
    add_table(doc,
              ['Part', 'Share', 'What It Covers'],
              [
                  ['Needs', '50%', 'Things you must pay for: rent, food, utilities, transportation.'],
                  ['Wants', '30%', 'Things you enjoy: eating out, movies, shopping.'],
                  ['Savings', '20%', 'Money you keep for the future: savings, investments.'],
              ],
              widths=[1.2, 0.8, 4.0])
    add_para(doc, 'The chart on this page shows how your spending compares to these targets.')
    add_heading(doc, '9.5 Budget Adherence', 2)
    add_para(doc, 'This shows the status of each of your budgets: On Track, Nearing Limit, or Exceeded.')
    add_heading(doc, '9.6 Personalized Advice', 2)
    add_para(doc, 'Based on your records, the app may tell you things like:')
    add_bullets(doc, [
        '"You are spending more than you earn."',
        '"Your savings rate is below 20%."',
        '"Your Food budget has been exceeded."',
        '"You are on track. Keep it up!"',
    ])
    add_heading(doc, '9.7 Top Spending Categories', 2)
    add_para(doc, 'A list of the categories where you spent the most in the selected period, so you know where '
                  'to cut back if needed.')
    add_note(doc, 'Tip: Use the advice to make small changes — like eating out less often — and watch your savings grow.', 'tip')

    doc.add_page_break()

    # ==================== 10. PROFILE ====================
    add_heading(doc, '10. Profile (Your Account Settings)', 1)
    add_para(doc, 'The Profile page lets you update your personal information, change your password, and '
                  'personalize the app with your own color theme.')
    add_screenshot(doc, '07-profile.png', 'The Profile page — update your details, change your password, and pick a color theme.')
    add_heading(doc, '10.1 Updating Your Information', 2)
    add_steps(doc, [
        'Click Profile in the menu.',
        'Change your name, age, sex, occupation, or email as needed.',
        'Click "Save Profile".',
    ])
    add_heading(doc, '10.2 Changing Your Password', 2)
    add_steps(doc, [
        'In the Change Password section, type your current password.',
        'Type a new password (at least 8 characters).',
        'Type it again to confirm.',
        'Click "Update Password".',
    ])
    add_heading(doc, '10.3 Choosing a Color Theme', 2)
    add_steps(doc, [
        'In the Color Theme section, use the color picker to choose any color you like, or click one of the quick preset buttons (Ocean Blue, Forest Green, Violet, Sunset Orange).',
        'Click "Save Theme". The whole app changes to your chosen color.',
    ])
    add_note(doc, 'Tip: Change your password regularly and never share it with anyone.', 'tip')

    doc.add_page_break()

    # ==================== 11. EMAIL ALERTS ====================
    add_heading(doc, '11. Email Alerts (Budget Warnings)', 1)
    add_para(doc, 'The app can email you automatically to warn you about your budget. You do not need to do '
                  'anything — just make sure your email address is correct in your profile.')
    add_heading(doc, '11.1 Types of Alerts', 2)
    add_table(doc,
              ['Alert', 'When You Receive It'],
              [
                  ['Threshold Reached', 'When you have used 75% (or your chosen percentage) of your budget.'],
                  ['Budget Exceeded', 'When you have spent 100% or more of your budget.'],
                  ['Daily Reminder', 'Once a day, while you remain at or above your alert level.'],
              ],
              widths=[1.8, 4.2])
    add_heading(doc, '11.2 What the Email Looks Like', 2)
    add_para(doc, 'The email tells you which budget it is about, how much you have spent, how much your budget '
                  'is, and what percentage you have used. It also includes a button that takes you straight to '
                  'your Dashboard.')
    add_note(doc, 'Good to know: The app checks your budgets once a day (at 8:00 AM) and sends the alerts '
                  'automatically. You do not need to be logged in to receive them.')

    doc.add_page_break()

    # ==================== 12. FAQ ====================
    add_heading(doc, '12. Frequently Asked Questions', 1)
    faqs = [
        ('Q1: How do I record money I received?',
         'Go to Transactions → Add Transaction → choose Income as the type, enter the amount, pick a category (like Salary), and save.'),
        ('Q2: How do I record money I spent?',
         'Go to Transactions → Add Transaction → choose Expense as the type, enter the amount, pick a category (like Food & Dining), and save.'),
        ('Q3: Can I have more than one budget?',
         'Yes! You can create as many budgets as you like — for example, one for food, one for transportation, and one for shopping.'),
        ('Q4: What does the percentage on my budget mean?',
         'It shows how much of your budget you have already used. For example, 60% means you have spent 60% of your budget and have 40% left.'),
        ('Q5: How do I get email alerts?',
         'Alerts are automatic. Just make sure the email in your Profile is correct. You will receive an email when you reach 75% of your budget, when you exceed it, and daily reminders after that.'),
        ('Q6: Can I use the app on my phone?',
         'Yes. The app works on phones and tablets too, though it is easiest to use on a computer or tablet.'),
        ('Q7: Is my information private?',
         'Yes. Only you can see your transactions, budgets, and categories. Your password is stored securely.'),
    ]
    for q, a in faqs:
        add_heading(doc, q, 3)
        add_para(doc, a)

    doc.add_page_break()

    # ==================== 13. TROUBLESHOOTING ====================
    add_heading(doc, '13. Common Problems and Solutions', 1)
    add_heading(doc, 'I cannot log in', 3)
    add_bullets(doc, [
        'Check that you typed your email and password correctly.',
        'Make sure Caps Lock is off.',
        'If you still cannot log in, contact the person who manages the system.',
    ])
    add_heading(doc, 'The page looks blank or broken', 3)
    add_bullets(doc, [
        'Refresh the page (press F5 or Ctrl+R).',
        'Close the browser and open the app again.',
        'Try a different browser (Chrome, Firefox, or Edge).',
    ])
    add_heading(doc, 'I do not see my new transaction', 3)
    add_bullets(doc, [
        'Refresh the page.',
        'Check the filters — make sure you are not filtering by a different type or category.',
    ])
    add_heading(doc, 'I am not receiving email alerts', 3)
    add_bullets(doc, [
        'Check that your email address in Profile is correct.',
        'Check your spam or junk folder.',
        'Contact the person who manages the system if the problem continues.',
    ])
    add_heading(doc, 'I accidentally deleted something', 3)
    add_bullets(doc, [
        'Deleted transactions and budgets cannot be restored. Please contact the person who manages the system for help.',
    ])

    # Footer
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run('EFBAS — Expense Forecasting and Budget Alert System — Plan Smart. Spend Wise. — Version 1.0')
    run.font.size = Pt(9)
    run.font.color.rgb = GRAY

    doc.save(OUTPUT_PATH)
    print(f'DOCX generated successfully: {OUTPUT_PATH}')
    print(f'Size: {round(os.path.getsize(OUTPUT_PATH) / 1024, 1)} KB')


if __name__ == '__main__':
    main()
