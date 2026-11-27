# Project: Sales CRM, Lead Management & Team Activity Tracking System

Act as a senior Laravel developer, CRM architect, UI/UX designer, and database architect.

I want you to build a complete, production-quality internal **Sales CRM & Team Management System** for my company.

The CRM will be used by our sales team to manage leads, call customers, record call notes, update lead progress, manage follow-ups, track working time, monitor employee activity inside the CRM, and allow management to monitor the performance of the entire sales department.

The application must be secure, responsive, fast, modular, and easy to use.

Do not create just a static dashboard or demo UI. Build a fully functional application with database integration, authentication, permissions, CRUD operations, real business logic, validations, activity logging, and reporting.

---

# 1. Technology Stack

Use the following technology stack:

- Backend: Laravel
- Frontend: Laravel Blade
- Database: MySQL
- Styling: Bootstrap 5 or a clean existing UI framework
- JavaScript: Vanilla JavaScript / AJAX / Fetch API
- Authentication: Laravel authentication system
- Charts: Chart.js
- CSV Import: Laravel file processing with validation
- Icons: Font Awesome or Lucide
- Notifications: Laravel database notifications
- Background jobs: Laravel queue where required
- Time tracking: Server-side timestamps with periodic heartbeat requests
- Timezone: Configurable company timezone, default Asia/Kolkata

Keep the frontend Blade-based. Do not convert the project to React or Vue.

If a project already exists, inspect its structure and preserve existing working functionality. Do not unnecessarily rewrite the application.

---

# 2. User Roles & Permission Hierarchy

There are three primary roles.

## A. Super Admin / Manager

Super Admin is the top-level authority.

Super Admin can:

- Access the complete CRM.
- Create, edit, deactivate, and manage Team Leaders.
- Create and manage teams.
- Assign Team Leaders to teams.
- Add, edit, deactivate, and manage sales employees.
- Assign employees to Team Leaders and teams.
- Upload leads using CSV files.
- View all leads.
- Distribute leads among different teams.
- Set lead visibility duration for each team.
- Assign leads to employees or distribute leads within a team.
- View all team and employee activity.
- View all calls, notes, follow-ups, and lead status changes.
- Monitor employee login and logout activity.
- Monitor employee working time, break time, active CRM time, idle time, and tab-switch events.
- View team performance.
- View individual employee performance.
- View lead conversion reports.
- View overdue follow-ups.
- View lead history and assignment history.
- Export CRM reports.
- Access the complete audit log.
- Configure CRM settings.
- Reassign expired or unworked leads.
- Access all records regardless of team assignment.

Super Admin must have a complete overview of the company.

## B. Team Leader

Team Leader can:

- Access their own dashboard.
- View only their assigned team.
- View employees within their team.
- View leads assigned to their team during the active assignment period.
- Assign and distribute leads to team members, if permitted by Manager.
- Monitor team members' work sessions.
- View team call logs.
- View team lead notes.
- View team follow-ups.
- View team lead progress.
- View team performance.
- View active employees.
- View employees currently on breaks.
- View employees currently working.
- View employees who have ended their work.
- View employee working time and CRM activity.
- View tab-switch statistics.
- View team lead conversion reports.
- Create follow-up tasks for team members.
- Add internal notes on leads.
- Reassign leads within their team according to permissions.

Team Leaders must not be able to:

- Access other teams.
- Access other Team Leaders' employees.
- Access leads that are not assigned to their team.
- Create or modify Super Admin accounts.
- Modify company-wide settings.
- View company-wide reports.

## C. Sales Executive / Employee

Sales employees can:

- Login to their account.
- Start their work session.
- Take a break.
- Resume work after a break.
- End their work session.
- View their dashboard.
- View only leads assigned to them and currently available under the active team assignment.
- Call customers using their own phone.
- Open a phone calling application using the lead's mobile number.
- Update lead status.
- Record call notes.
- Add follow-up dates.
- View their own call history.
- View their own daily performance.
- View assigned lead details.
- View their work session history.
- View their own activity statistics.

Employees must not be able to access:

- Other employees' leads.
- Other employees' private work session data.
- Other teams' leads.
- Super Admin reports.
- Team management.
- Lead assignment controls.
- Other employees' call records.

---

# 3. Dashboard Design

Build a different dashboard for each role.

## Super Admin Dashboard

Display summary cards:

- Total Leads
- New Leads
- Assigned Leads
- Leads In Progress
- Contacted Leads
- Interested Leads
- Follow-up Leads
- Converted Leads
- Lost Leads
- Unassigned Leads
- Leads Expiring Soon
- Active Employees
- Employees on Break
- Employees Not Started
- Employees Ended Work

Charts:

- Leads by Status
- Team-wise Lead Distribution
- Team-wise Conversion Rate
- Employee-wise Calls
- Employee-wise Conversion
- Daily Calls Chart
- Daily Lead Conversion Chart
- Employee Working Hours Chart
- Active Time vs Idle Time
- Team Performance Comparison

Dashboard filters:

- Today
- Yesterday
- Last 7 Days
- Last 30 Days
- This Month
- Custom Date Range
- Team
- Team Leader
- Employee

The Super Admin should be able to click any statistic card and see the corresponding filtered records.

## Team Leader Dashboard

Display:

- Total Team Leads
- Assigned Leads
- New Leads
- Contacted
- Interested
- Follow-up Due
- Converted
- Lost
- Team Members Active
- Team Members on Break
- Team Members Not Started
- Team Members Ended Work
- Total Calls Today
- Follow-ups Due Today
- Team Conversion Rate

Include:

- Team member performance table.
- Team members' current work status.
- Team members' working duration.
- Team members' call count.
- Team members' lead progress.
- Team members' latest activity.
- Team lead distribution chart.

## Employee Dashboard

Display:

- Total Assigned Leads
- New Leads
- Pending Leads
- Contacted Leads
- Interested Leads
- Follow-ups Today
- Overdue Follow-ups
- Converted Leads
- Lost Leads
- Calls Today
- Successful Contacts Today
- Remaining Leads to Work

Display a clean lead pipeline chart and today's follow-up list.

---

# 4. Employee Work Session Management

Create a visible work session panel on the employee dashboard.

Employee workflow:

### Start Work

When the employee clicks the `Start Work` button:

- Create a new work session.
- Save the server timestamp.
- Set the employee status to `Working`.
- Start tracking active CRM time.
- Start recording activity heartbeats.
- Display a live timer.
- Prevent another work session from starting while an active session already exists.

### Take a Break

When the employee clicks `Take Break`:

- Record the break start time.
- Pause active work time.
- Set employee status to `On Break`.
- Pause work activity calculations.
- Keep total work session time running separately.
- Display a break timer.

### Resume Work

When the employee clicks `Resume Work`:

- Record break end time.
- Calculate the completed break duration.
- Set status to `Working`.
- Resume active CRM tracking.
- Continue the current work session.

### End Work

When the employee clicks `End Work`:

- Record end time.
- Close all open breaks safely.
- Stop work activity tracking.
- Calculate total session duration.
- Calculate total break duration.
- Calculate net work duration.
- Calculate active CRM time.
- Calculate idle time.
- Set status to `Work Ended`.
- Save session summary.

Allow multiple work sessions per day if the company permits them, but prevent overlapping sessions.

## Work Session Statistics

Track:

- Work session start time
- Work session end time
- Total session duration
- Total break duration
- Net working duration
- Active CRM time
- Idle time
- Number of breaks
- Session status
- Last heartbeat
- Browser/device session information
- Login/logout information

Display timers in `HH:MM:SS`.

All time calculations must be server-validated. Never rely entirely on JavaScript timers for calculating employee work duration.

---

# 5. CRM Active Time & Tab Activity Tracking

I want to track employee activity inside the CRM while they are working.

Implement activity tracking using JavaScript and server-side heartbeats.

## Track the following events:

- Employee started work.
- Employee ended work.
- Employee started a break.
- Employee resumed work.
- Employee logged in.
- Employee logged out.
- CRM page opened.
- CRM page became visible.
- CRM page became hidden.
- Employee switched away from the CRM tab.
- Employee returned to the CRM tab.
- Employee was inactive.
- Employee became active again.
- Employee performed a CRM action.
- Employee updated a lead.
- Employee added a note.
- Employee completed a follow-up.
- Employee initiated a call.

## Tab Switch Tracking

When the employee switches from the CRM browser tab to another tab:

- Detect using the browser Page Visibility API.
- Record a tab-hidden event.
- Save the timestamp.
- Calculate the duration until they return.
- Record the tab-visible event upon return.
- Show tab-switch count.
- Show total time the CRM tab was hidden.

Use:

- `document.visibilityState`
- `visibilitychange`
- `focus`
- `blur`
- Activity heartbeat requests

Store:

- Employee ID
- Work session ID
- Event type
- Event timestamp
- Duration where applicable
- Current CRM page
- Browser session identifier

The Manager and Team Leader can see activity summaries.

IMPORTANT:

- Track only activity within the CRM application.
- Do not capture keystrokes.
- Do not capture screenshots.
- Do not secretly record the employee's screen.
- Do not monitor unrelated applications.
- Do not access personal browser contents.
- Clearly indicate to employees that activity monitoring is active.
- Treat tab switching as an activity signal, not proof of misconduct.
- Keep raw activity events only for a configurable retention period.

Create a dashboard showing:

- Active CRM time
- Idle time
- Tab hidden time
- Tab switch count
- Last activity
- Work session timeline

---

# 6. Employee Idle Detection

Create an idle detection feature.

Detect inactivity using:

- Mouse movement
- Keyboard activity
- Scroll
- Click
- Touch activity

If no interaction occurs for a configurable time (default 5 minutes):

- Mark the employee as `Idle`.
- Stop counting active interaction time.
- Continue recording session duration separately.
- Display idle status on the dashboard.

When the employee resumes interaction:

- Mark the employee as `Active`.
- Resume active CRM tracking.
- Save the idle period.

Admin settings must allow changing the idle threshold.

Do not count break time as idle time.

---

# 7. Calling System — Microsoft Phone Link

I want employees to call customers directly from the CRM using their own Android phone and their Windows computer.

The primary calling method should be Microsoft Phone Link.

## Lead Calling Interface

Every lead record must have:

- Phone number
- Primary Call button
- Copy Number button
- WhatsApp button (optional configurable)
- Call Notes
- Call History

When employee clicks `Call`:

1. Validate the phone number.
2. Open the phone calling action for the lead number, using an appropriate `tel:` link or Windows-supported calling action.
3. Allow the employee to use Microsoft Phone Link to handle the actual call on their connected phone, if supported by their device configuration.
4. Create a call attempt record in the CRM.
5. Record the call initiation time.
6. Ask the employee to update the call outcome after the call.
7. Allow them to record call duration manually if automatic duration is unavailable.
8. Allow them to record call notes.
9. Update lead status.
10. Set the next follow-up date when required.

## Call Outcome Options

- Connected
- No Answer
- Busy
- Switched Off
- Wrong Number
- Not Interested
- Interested
- Call Back Later
- Follow-up Required
- Converted

## Call History

Each lead should show:

- Date
- Employee
- Call attempt
- Call outcome
- Call duration
- Notes
- Follow-up date
- Lead status after call

Each employee should have their own call history page.

The Team Leader can view the call history for their team.

The Super Admin can view all call history.

IMPORTANT:

Do not assume Phone Link provides a direct API for CRM call control, automatic call duration, automatic recording, or call result detection.

Build the CRM calling functionality in a modular way so future integrations with cloud telephony or other providers can be added without rebuilding the CRM.

For the first version, use the employee's own phone with Phone Link where the device/browser supports it, plus a CRM call attempt and outcome workflow.

Do not record calls or store audio.

---

# 8. Lead Management System

Create a complete lead management module.

Each lead should have fields including:

- Lead ID
- Customer Name
- Mobile Number
- Alternate Mobile Number
- Email
- Company Name (optional)
- City
- State
- Address
- Lead Source
- Product/Service Interested
- Lead Category
- Priority
- Lead Status
- Lead Owner
- Assigned Team
- Assigned Team Leader
- Assigned Employee
- Lead Created Date
- Lead Assigned Date
- Assignment Expiry Date
- Last Contact Date
- Next Follow-up Date
- Number of Calls
- Last Call Outcome
- Notes
- Imported Batch ID
- Created By
- Updated By

Allow configurable additional fields if possible.

## Lead Statuses

Use the following statuses:

- New
- Assigned
- Not Contacted
- Contacted
- Interested
- Follow-up Required
- Follow-up Scheduled
- Qualified
- Converted
- Not Interested
- Lost
- Invalid
- On Hold

Status changes must be logged with:

- Previous Status
- New Status
- Changed By
- Changed At
- Reason or Note

---

# 9. CSV Lead Import

Super Admin must have a lead import feature.

## CSV Import Workflow

Step 1: Upload CSV.

Step 2: Validate file.

Step 3: Preview uploaded records.

Step 4: Map CSV columns to CRM lead fields.

Step 5: Validate required fields.

Step 6: Detect duplicate phone numbers or duplicate leads.

Step 7: Show errors and warnings.

Step 8: Allow the Manager to confirm import.

Step 9: Import leads into the database.

Step 10: Show import summary.

## CSV Import Requirements

- Accept `.csv` files.
- Set maximum file size through configuration.
- Support large files using chunked processing or queued jobs.
- Validate mobile numbers.
- Validate email addresses.
- Allow missing optional fields.
- Show invalid records.
- Allow the Manager to download invalid rows.
- Prevent duplicate imports according to configurable duplicate rules.
- Save the original filename.
- Save import batch information.
- Save import date.
- Save imported by.
- Save total records.
- Save successful records.
- Save rejected records.
- Save duplicate records.

## Import History

Create an import history page:

- Batch ID
- File name
- Imported By
- Import Date
- Total Leads
- Successful
- Failed
- Duplicates
- Status
- View Details

---

# 10. Lead Distribution to Teams

Super Admin must have a dedicated Lead Distribution page.

After importing leads, the Manager can select:

- Lead batch
- Number of leads
- Team
- Team Leader
- Assignment start date
- Assignment end date
- Visibility duration
- Assignment rules

## Lead Assignment

Allow these methods:

1. Assign selected leads manually.
2. Assign leads in bulk.
3. Assign leads randomly to teams.
4. Distribute leads equally across selected teams.
5. Assign based on employee/team workload.
6. Assign leads to individual employees within the team.
7. Reassign leads.

Example:

Manager uploads 1,000 leads.

Manager distributes:

- Team A: 300 leads for 7 days.
- Team B: 400 leads for 10 days.
- Team C: 300 leads for 5 days.

The system must calculate and save the expiry date for each team assignment.

## Team Lead Visibility

A team should only be able to view the leads assigned to it during the active assignment period.

If the assignment expires:

- The leads must no longer be available to that team as active working leads.
- The team must not be able to edit them.
- The Super Admin can still view everything.
- Preserve all notes, call attempts, status changes, and follow-ups.
- Show expired leads in a separate historical view for authorized management.
- Allow the Super Admin to extend the assignment.
- Allow the Super Admin to reassign expired leads to another team.

IMPORTANT:

Never delete leads when their team assignment expires.

Lead ownership and lead visibility must be controlled by the assignment system, not simply by hiding records in the frontend.

---

# 11. Team Management

Create a Team Management module.

## Team Fields

- Team Name
- Team Code
- Team Leader
- Members
- Description
- Created Date
- Status
- Active / Inactive

## Team Management Features

- Create Team
- Edit Team
- View Team
- Add Members
- Remove Members
- Change Team Leader
- Deactivate Team
- View Team Performance
- View Team Leads
- View Team Work Sessions

An employee should belong to the appropriate active team and should not gain access to another team's records because of frontend filtering.

All permissions must be enforced on the backend.

---

# 12. Employee Management

Create Employee Management module.

Employee fields:

- Employee ID
- Full Name
- Email
- Mobile
- Password
- Role
- Team
- Team Leader
- Date of Joining
- Account Status
- Profile Photo
- Last Login
- Created Date

Features:

- Create employee.
- Edit employee.
- Deactivate employee.
- Reset password.
- Assign employee to team.
- Change team.
- View performance.
- View work session history.
- View leads.
- View call history.

Use secure password hashing.

Deactivated users cannot log in.

---

# 13. Lead Details Page

Create a detailed lead page with a modern CRM interface.

## Lead Header

Show:

- Customer Name
- Lead ID
- Mobile Number
- Lead Status
- Priority
- Assigned Team
- Assigned Employee
- Assignment Expiry Date

Actions:

- Call
- Copy Phone
- WhatsApp (optional)
- Update Status
- Add Note
- Schedule Follow-up

## Lead Information

Display all imported customer information in a clean layout.

## Lead Activity Timeline

Show a chronological timeline containing:

- Lead Imported
- Lead Assigned
- Assignment Extended
- Assignment Reassigned
- Call Initiated
- Call Outcome
- Note Added
- Status Changed
- Follow-up Created
- Follow-up Completed
- Lead Converted
- Lead Lost

The Manager must see the full timeline.

The Team Leader must see the timeline for their team.

The employee must see the timeline of their own leads.

---

# 14. Notes & Call Notes

Each lead must have a notes section.

Employees can create notes after every call.

Notes should include:

- Note text
- Note type
- Created By
- Created At
- Related Call
- Visibility

Note types:

- Call Note
- General Note
- Follow-up Note
- Internal Team Note
- Manager Note

Define visibility rules.

Employees cannot delete call notes after they are saved. If correction is required, they should add a new correction note.

The Super Admin must see all notes.

Team Leaders must see their team's notes, subject to note visibility rules.

---

# 15. Follow-up Management

Every employee should have a follow-up system.

Features:

- Schedule Follow-up
- Follow-up Date
- Follow-up Time
- Reminder
- Follow-up Reason
- Follow-up Status
- Complete Follow-up
- Reschedule Follow-up
- Cancel Follow-up

Follow-up statuses:

- Pending
- Completed
- Rescheduled
- Cancelled
- Overdue

Create:

- Today's Follow-ups
- Upcoming Follow-ups
- Overdue Follow-ups
- Completed Follow-ups

Show reminders on the dashboard.

---

# 16. Lead Assignment History

Whenever a lead changes team or employee:

Save:

- Lead ID
- Previous Team
- New Team
- Previous Employee
- New Employee
- Assigned By
- Assigned Date
- Expiry Date
- Assignment Reason

Do not overwrite the history.

Create a full lead assignment timeline.

---

# 17. Employee Performance Tracking

Create employee performance reports.

Metrics:

- Total Leads Assigned
- Total Leads Contacted
- Total Call Attempts
- Successful Calls
- Unanswered Calls
- Interested Leads
- Follow-ups Completed
- Overdue Follow-ups
- Converted Leads
- Lost Leads
- Conversion Rate
- Average Calls Per Day
- Average Call Duration (where manually entered)
- Total Work Duration
- Active CRM Duration
- Idle Duration
- Break Duration
- Tab Hidden Duration
- Tab Switch Count

Allow date filters.

Use accurate definitions for each metric and avoid counting the same lead or call multiple times.

---

# 18. Team Performance Reports

Create reports for:

- Team-wise Lead Assignment
- Team-wise Calls
- Team-wise Contact Rate
- Team-wise Interested Leads
- Team-wise Conversion
- Team-wise Follow-up Completion
- Team-wise Employee Work Time
- Team-wise CRM Activity

Allow the Super Admin to compare teams.

---

# 19. Employee Live Monitoring Dashboard

Create a Live Team Activity page for Super Admin and Team Leaders.

Display employee cards or a table.

Columns:

- Employee Name
- Team
- Work Status
- Work Started At
- Current Session Duration
- Active CRM Time
- Break Duration
- Idle Duration
- CRM Tab Hidden Time
- Tab Switch Count
- Calls Today
- Leads Worked Today
- Last CRM Activity
- Last Heartbeat

Status badges:

- Working
- Active
- Idle
- On Break
- Not Started
- Work Ended
- Offline

Use AJAX polling or another suitable lightweight technique to update the dashboard every 15–30 seconds.

Do not create excessive database queries.

---

# 20. Notifications

Create internal CRM notifications.

Notify employees about:

- New leads assigned
- Follow-up due
- Follow-up overdue
- Lead assignment expiring
- Assignment extended
- Lead reassigned
- Manager message
- Team Leader message

Notify Team Leaders about:

- Team member's new leads
- Overdue team follow-ups
- Lead assignment expiry
- Employee inactive during scheduled work

Notify Super Admin about:

- Import completion
- Assignment expiry
- Team performance exceptions
- Leads without activity
- System errors

Notifications must be stored in the database and be accessible from the CRM notification panel.

---

# 21. Lead Search, Filters & Table

Create a professional lead table with:

- Lead ID
- Customer Name
- Phone
- City
- Lead Source
- Status
- Team
- Employee
- Last Call
- Last Call Outcome
- Next Follow-up
- Assignment Expiry
- Priority
- Created Date

Filters:

- Search by name
- Search by phone
- Search by lead ID
- Team
- Team Leader
- Employee
- Lead Status
- Lead Source
- Priority
- Follow-up Date
- Import Batch
- Assignment Date
- Assignment Expiry
- Created Date

Use:

- Pagination
- Server-side filtering
- Sorting
- Responsive tables
- Bulk actions
- Export CSV

Do not load thousands of records into the browser at once.

---

# 22. CRM Admin Settings

Create a settings module.

Settings should include:

- Company Name
- Company Logo
- Timezone
- Working Hours
- Idle Detection Threshold
- Activity Heartbeat Interval
- Lead Assignment Default Duration
- Lead Assignment Expiry Notifications
- Follow-up Reminder Settings
- Employee Activity Retention
- Lead Duplicate Detection Rules
- Lead Status Configuration
- Call Outcome Configuration
- Team Permissions
- Employee Permissions

---

# 23. Database Structure

Create a properly normalized database structure using migrations.

Suggested tables:

- users
- roles or role permissions
- teams
- team_members
- leads
- lead_import_batches
- lead_import_errors
- lead_assignments
- lead_assignment_history
- lead_status_history
- lead_notes
- calls
- follow_ups
- work_sessions
- work_session_breaks
- activity_events
- activity_summaries
- notifications
- audit_logs
- crm_settings

Use:

- Foreign keys
- Indexes
- Unique constraints where appropriate
- Soft deletes where appropriate
- Timestamps
- Database transactions for lead distribution and reassignment

Do not store everything in one table.

Do not rely only on the `users.role` field if a more flexible role-permission structure is appropriate.

Implement efficient queries and avoid N+1 problems.

---

# 24. Security Requirements

Security is extremely important.

Implement:

- Role-based access control.
- Server-side authorization on every protected route.
- Policy/Gate checks.
- CSRF protection.
- Secure password hashing.
- Session security.
- Rate limiting.
- Input validation.
- SQL injection prevention.
- XSS protection.
- CSV upload validation.
- File size limits.
- Protected lead access.
- Protected team access.
- Audit logging.
- Secure employee account management.

An employee must not be able to manipulate a URL to view another employee's leads.

A Team Leader must not be able to manipulate a URL to access another team's data.

Lead access must be verified on the backend based on active assignments and the current user role.

---

# 25. Audit Logs

Create an Audit Log system.

Track important actions:

- Login
- Logout
- User Created
- User Updated
- User Deactivated
- Team Created
- Team Updated
- Employee Assigned to Team
- CSV Imported
- Leads Distributed
- Leads Reassigned
- Assignment Extended
- Lead Status Changed
- Lead Note Added
- Call Attempt Created
- Follow-up Created
- Follow-up Completed
- Work Session Started
- Break Started
- Break Ended
- Work Session Ended
- Settings Updated

Audit record fields:

- User
- Action
- Entity Type
- Entity ID
- Previous Data (where appropriate)
- New Data (where appropriate)
- Timestamp
- IP Address
- Browser / User Agent (limited)
- Description

Audit logs must be read-only for ordinary employees.

---

# 26. UI/UX Design

Design the CRM as a modern professional business dashboard.

Use a clean design inspired by premium SaaS CRM products.

## Design Style

- Clean white or light-gray backgrounds.
- Dark sidebar.
- Subtle blue/indigo primary color.
- Professional typography.
- Soft shadows.
- Rounded cards.
- Clear status badges.
- Consistent spacing.
- Responsive mobile layout.
- Desktop-first layout for sales employees.
- Fast and minimal page loading.
- Avoid excessive animations.
- Avoid crowded dashboard cards.

## Layout

Sidebar:

- Dashboard
- Leads
- Follow-ups
- Calls
- Teams (authorized users only)
- Employees (authorized users only)
- Lead Imports (Super Admin only)
- Lead Distribution (Super Admin only)
- Reports
- Live Activity (authorized users only)
- Notifications
- Settings (Super Admin only)

Topbar:

- Page title
- Search
- Notifications
- User Profile
- Role Badge

Create distinct layouts and navigation permissions for each role.

---

# 27. Recommended Pages

Build the following pages:

### Authentication

- Login
- Forgot Password
- Reset Password

### Super Admin

- Admin Dashboard
- Lead Management
- CSV Import
- Import History
- Import Details
- Lead Distribution
- Team Management
- Team Details
- Employee Management
- Employee Details
- Live Activity Monitoring
- Call Logs
- Follow-up Management
- Reports
- Audit Logs
- Settings

### Team Leader

- Team Leader Dashboard
- My Team
- Team Members
- Team Leads
- Team Call History
- Team Follow-ups
- Team Reports
- Team Activity

### Employee

- Employee Dashboard
- My Leads
- Lead Details
- My Calls
- My Follow-ups
- My Performance
- My Work Sessions
- Notifications
- My Profile

---

# 28. Lead Workflow

Implement the following workflow:

1. Super Admin uploads a CSV file.
2. CRM validates the CSV.
3. CRM displays preview and duplicate checks.
4. Super Admin confirms the import.
5. Leads are saved in the database.
6. Super Admin selects leads.
7. Super Admin distributes selected leads to teams.
8. Super Admin defines assignment visibility duration.
9. Teams receive the leads.
10. Team Leader distributes leads among employees.
11. Employee clicks Start Work.
12. Employee works on assigned leads.
13. Employee calls the customer using their own phone via Microsoft Phone Link where supported.
14. Employee updates call outcome.
15. Employee writes call notes.
16. Employee schedules a follow-up.
17. Employee updates lead status.
18. Team Leader monitors progress.
19. Super Admin monitors all teams.
20. Assignment expires according to the configured date.
21. Leads become unavailable for active work by the expired team.
22. Super Admin can extend or reassign the leads.
23. All lead history remains permanently available according to company retention rules.

---

# 29. Work Session Workflow

Employee:

1. Login.
2. Open Dashboard.
3. Click Start Work.
4. CRM starts work session.
5. Active time tracking begins.
6. CRM tab visibility tracking begins.
7. Employee calls and manages leads.
8. Employee clicks Take Break.
9. Break time is recorded.
10. Employee clicks Resume Work.
11. Active work tracking resumes.
12. Employee clicks End Work.
13. Session is closed.
14. Session summary is calculated and saved.

Team Leader:

- Views employee status.
- Views work session.
- Views activity summary.
- Views calls and leads worked.

Super Admin:

- Views all employees.
- Filters by team.
- Filters by date.
- Compares working time and performance.

---

# 30. Development Requirements

Before coding:

1. Inspect the project.
2. Check Laravel version.
3. Check PHP version.
4. Check existing database.
5. Check existing authentication.
6. Check installed packages.
7. Check current folder structure.
8. Identify reusable components.
9. Create a development plan.
10. Identify risks and dependencies.

Then implement the system module by module.

Do not build everything in a single giant controller.

Use:

- Controllers
- Services
- Form Requests
- Models
- Policies
- Middleware
- Jobs
- Events
- Notifications
- Blade components
- API routes where appropriate

Use clean code and maintainable architecture.

---

# 31. Implementation Order

Build the application in this order:

Phase 1: Project inspection, architecture, and database design.

Phase 2: Authentication, roles, permissions, and user management.

Phase 3: Teams and Team Leader management.

Phase 4: Lead database, lead CRUD, search, filters, and pagination.

Phase 5: CSV lead import, preview, validation, duplicate detection, and import history.

Phase 6: Lead distribution, team visibility, expiry, reassignment, and history.

Phase 7: Lead details, notes, status history, and activity timeline.

Phase 8: Calling interface, Phone Link workflow, call attempts, call outcomes, and notes.

Phase 9: Follow-up system and reminders.

Phase 10: Work sessions, Start Work, Break, Resume, and End Work.

Phase 11: Active CRM time, idle tracking, tab switching, and heartbeat tracking.

Phase 12: Team Leader dashboard and employee dashboard.

Phase 13: Super Admin dashboard and live activity monitoring.

Phase 14: Performance reports and audit logs.

Phase 15: Security testing, performance optimization, and final UI polish.

---

# 32. Testing Requirements

Test every role separately.

Test:

- Super Admin can access all company data.
- Team Leader can access only their own team.
- Employee can access only their assigned leads.
- Employees cannot access another employee's leads through URL manipulation.
- Team Leaders cannot access another team's leads.
- CSV imports handle valid and invalid rows.
- Duplicate lead handling works.
- Lead distribution works correctly.
- Assignment expiry works.
- Expired leads are not accessible for active work by the expired team.
- Assignment extension works.
- Reassignment preserves history.
- Call attempts are recorded.
- Notes are saved.
- Follow-ups work.
- Work session Start Work works.
- Break works.
- Resume works.
- End Work works.
- Active time calculations are correct.
- Tab hidden time calculations are correct.
- Idle detection works.
- Heartbeat timeout is handled.
- Multiple work sessions are handled.
- Dashboard statistics are accurate.
- Reports are accurate.
- Database permissions and access controls are enforced.

---

# 33. Final Delivery

At completion, provide:

1. Complete working application.
2. Database migrations.
3. Models and relationships.
4. Seeders.
5. Admin account setup.
6. Role and permission configuration.
7. Controllers.
8. Services.
9. Middleware.
10. Policies.
11. Blade views.
12. CSS and JavaScript.
13. CSV import functionality.
14. Lead assignment functionality.
15. Calling workflow.
16. Work session tracking.
17. Employee activity tracking.
18. Dashboards.
19. Reports.
20. Audit logs.
21. Installation instructions.
22. Environment configuration.
23. Queue setup instructions if required.
24. Cron/scheduler instructions if required.
25. Testing instructions.
26. User guide for Super Admin.
27. User guide for Team Leaders.
28. User guide for Employees.

Do not leave unfinished placeholder buttons.

Do not use fake dashboard numbers in the completed system.

Every button, filter, table, modal, form, chart, and workflow must work.

If any feature cannot be implemented directly due to browser, Windows, Phone Link, or hardware limitations, explain the limitation clearly and implement the best practical alternative.

Prioritize secure backend logic, reliable tracking, clean UX, accurate data, and maintainable code.