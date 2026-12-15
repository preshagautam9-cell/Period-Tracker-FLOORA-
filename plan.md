Master Prompt:
Create a complete, fully functional and animated Period Cycle Tracking Web Application called **Floora – Your Cycle Companion**.

### 1. Design inspiration
Use the uploaded PinHome dashboard screenshot as the main layout inspiration.

Follow a similar design structure:
- A fixed teal-colored left sidebar.
- A large white main dashboard.
- Rounded corners and soft shadows.
- Light pastel backgrounds.
- Clean typography.
- Beautiful cards and charts.
- A modern, premium-looking interface.

Color palette:
- Primary: Soft teal (#219F9A)
- Background: Light mint (#EAF9F7)
- Secondary: Pastel pink (#F7C6D0)
- Accent: Lavender (#DCD5F5)
- Cards: White (#FFFFFF)
- Text: Dark navy (#26334D)

The application should feel calm, welcoming, feminine, and easy to navigate.

### 2. Sidebar navigation
Create a sidebar containing:
- Floora logo
- Dashboard
- My Calendar
- Cycle Tracking
- Symptoms & Mood
- Cycle History
- Insights & Analytics
- Reminders
- Settings
- Logout

Highlight the currently selected page with a white rounded navigation background.

### 3. Dashboard homepage
Create a beautiful dashboard displaying:

**Welcome section**
- Welcome back, [User Name].
- A friendly greeting.
- Current date.

**Cycle overview cards**
- Current cycle day.
- Days until next expected period.
- Average cycle length.
- Average period duration.

**Cycle visualization**
Create an attractive animated circular cycle progress indicator.
Display the current cycle phase:
- Menstrual phase.
- Follicular phase.
- Ovulation phase.
- Luteal phase.

Use different pastel colors for each phase.

**Upcoming period card**
- Expected next period date.
- Estimated remaining days.
- A visual progress indicator.

**Cycle analytics**
Create animated charts showing:
- Period duration history.
- Cycle length history.
- Monthly cycle trends.

Use Chart.js or another free chart library.

**Daily overview**
Show today's logged symptoms, mood, and notes.

### 4. Menstrual calendar
Create an interactive monthly calendar.

Features:
- Navigate between months.
- Mark period days in pink.
- Highlight predicted period days using a lighter shade.
- Show estimated ovulation day.
- Highlight the fertile window.
- Allow users to click a date to view or add daily information.

Use a beautiful pastel calendar design.

### 5. Period tracking
Allow users to:
- Add period start date.
- Add period end date.
- Record flow intensity (Light, Medium, Heavy).
- Edit or delete previous period records.
- View previous cycles.
- Automatically calculate cycle length.
- Estimate upcoming periods based on previous cycle data.

Predictions must be clearly marked as estimates, not medical certainty.

### 6. Symptoms and mood tracking
Create a daily logging page.

Allow users to select:
- Cramps.
- Headache.
- Acne.
- Bloating.
- Fatigue.
- Back pain.
- Breast tenderness.

Mood options:
- Happy.
- Sad.
- Anxious.
- Irritated.
- Calm.
- Energetic.

Also include:
- Energy level.
- Pain level.
- Personal notes.
- Save daily log button.

Use attractive icons and interactive selection cards.

### 7. Insights and analytics
Create a statistics page showing:
- Average cycle length.
- Average period duration.
- Shortest cycle.
- Longest cycle.
- Cycle irregularity overview.
- Monthly tracking history.

Display the information using animated charts and visual graphs.

### 8. Authentication system
Implement real user authentication, not just decorative login screens.

Required pages:
- Register.
- Login.
- Logout.
- User profile.

Requirements:
- Unique email addresses.
- Password validation.
- Secure password hashing.
- PHP session-based authentication.
- Protected dashboard pages.
- Users must only access their own records.
- Secure database queries using prepared statements.
- CSRF protection for important forms.

Do not require paid authentication services, paid APIs, or subscription plans.

### 9. Database
Use MySQL and create a properly structured database named `floora_db`.

Create these tables:
1. users
2. periods
3. daily_logs
4. symptoms
5. moods
6. cycle_settings
7. reminders

Use primary keys, foreign keys, timestamps, and appropriate relationships.

All period records, symptoms, moods, and notes must be saved in the database.

The dashboard must retrieve actual information from the logged-in user's database records rather than displaying hardcoded sample information.

### 10. Reminders
Allow users to:
- Set period reminders.
- Set upcoming cycle reminders.
- Enable or disable notifications.
- Customize reminder preferences.

Use free browser notifications where supported. Do not require paid notification services.

### 11. Animations and interactions
IMPORTANT: The application must NOT look like a static design or screenshot.

Add:
- Smooth page transitions.
- Animated sidebar interactions.
- Hover effects on cards.
- Animated progress circles.
- Smooth chart animations.
- Calendar date selection animations.
- Button click animations.
- Loading indicators.
- Toast notifications when information is saved.
- Beautiful modal popups.
- Subtle floating decorative elements.

Keep animations smooth, lightweight, and professional.

### 12. Responsive design
Make the application work properly on:
- Desktop.
- Laptop.
- Tablet.
- Mobile phones.

On mobile, convert the sidebar into a collapsible navigation menu.

### 13. Technology requirements
Use beginner-friendly and free technologies:

Frontend:
- HTML5
- CSS3
- JavaScript
- Bootstrap 5 or custom CSS
- Chart.js

Backend:
- PHP 8+
- MySQL

Development environment:
- XAMPP
- phpMyAdmin
- Visual Studio Code

Do not use paid APIs, paid hosting integrations, or unnecessary complicated frameworks.

### 14. Privacy and security
Period and menstrual information is sensitive personal information.

Therefore:
- Keep user records private.
- Never expose one user's records to another user.
- Provide an option to delete personal records and the account.
- Do not share user information with third parties.
- Do not present cycle predictions as medical advice or diagnosis.

### 15. Final expectations
Build a real working web application, not just a frontend prototype.

Every navigation item, button, form, calendar interaction, chart, and authentication feature should work.

Create a beautiful and polished user experience inspired by the uploaded PinHome screenshot.

Start with the database structure and project folder organization, then implement authentication, dashboard, tracking features, and remaining pages step by step.

Keep the code clean, simple, reusable, and beginner-friendly.

The final result should look like a professional commercial menstrual health tracking SaaS dashboard while remaining completely free to use.