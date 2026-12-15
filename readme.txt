=== Tribu – Groups for Tutor LMS ===
Contributors: oviedokarla
Tags: tutor lms, groups, teams, enrollment, lms
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Groups and teams for the free version of Tutor LMS: bulk enrollment, group leaders and team progress reports.

== Description ==

Tribu adds groups to Tutor LMS. Create a group, assign its courses and add its members: everyone is enrolled automatically, including people you add later. Give the group one or more leaders and they can follow their team's progress from the Tutor LMS student dashboard.

It is built for companies training their staff, schools with classrooms, academies selling seats to organisations and anyone teaching cohorts instead of individual learners.

**Features**

* Groups with any number of courses and members.
* Automatic enrollment of every member in the group's courses (also for paid courses, since the seats are arranged by you).
* Add members one by one or paste a list (email, first name, last name). Rows copied from a spreadsheet work.
* Optionally create accounts for new emails; they receive the standard WordPress email to set their password.
* Group leaders: a "My groups" tab in the Tutor LMS student dashboard with the progress of each member in each course.
* Leaders can add or remove members (you decide in the settings).
* Progress report per group with average progress and completed courses, and CSV export for admins and leaders.
* Optional: cancel enrollments when a member is removed (keeps courses given by another of their groups).
* `[tribu_leader_dashboard]` shortcode to place the leader dashboard on any page or Elementor layout.
* Works with the free version of Tutor LMS. Tutor LMS Pro is not required.
* If the Insignio – Certificados e Insignias para Tutor LMS plugin is active, leaders see a link to each member's certificate.

Tribu is not affiliated with or endorsed by Themeum or Tutor LMS.

**Developers**

Actions: `tribu_member_added`, `tribu_member_removed`, `tribu_member_enrolled`.

= Tribu Pro =

The optional [Tribu Pro](https://karlaoviedo.com/plugins/) adds:

* Seat limits per group and an invitation link or code, so people join on their own.
* A deadline per group, with automatic reminder emails 7 days and 1 day before, and a list of late members for the leaders.
* A weekly progress summary emailed to every group leader.

Everything in the free version keeps working without Pro.

== Installation ==

1. Install and activate Tutor LMS.
2. Install and activate Tribu from Plugins → Add New, or upload the plugin folder to `/wp-content/plugins/`.
3. Go to Tribu → Add group, choose the courses, add the members and the leaders, and publish.

== Frequently Asked Questions ==

= Do I need Tutor LMS Pro? =

No. Tribu works with the free version of Tutor LMS.

= Where do group leaders see the progress? =

In the Tutor LMS student dashboard, in the "My groups" tab (only visible to leaders). You can also use the `[tribu_leader_dashboard]` shortcode on any page.

= What happens with paid courses? =

Members of a group are enrolled directly, without going through the checkout, because the seats are arranged by the site administrator.

= Does removing a member cancel their enrollment? =

Only if you enable it in Tribu → Settings. Courses that another group of the same person includes are kept.

= Can leaders create new accounts? =

No. Leaders can only add people who already have an account. Administrators can create accounts when adding members.

== Screenshots ==

1. Group edit screen: courses, members and leaders.
2. Group report with progress per member and course.
3. "My groups" tab in the Tutor LMS student dashboard for group leaders.
4. Settings.
5. Groups list with members, courses and leaders.

== Changelog ==

= 1.1.1 =
* Clearer message when a group has no seats left.

= 1.1.0 =
* New: Tribu Pro is available (seats and invitation links, deadlines with email reminders, weekly summary for group leaders).
* New: developer hooks `tribu_can_add_member` and `tribu_leader_dashboard_after_report`.
* Uses the Freemius SDK to manage the optional Pro upgrade. No data is collected unless the site administrator opts in.

= 1.0.0 =
* First release.
