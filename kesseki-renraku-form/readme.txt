=== Kesseki Form - 欠席れんらくフォーム ===
Contributors: sustain
Tags: form, school, absence, contact form, japanese
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An absence report form for cram schools and lesson studios in Japan. Parents report from their phone and staff see a list in the dashboard.

== Description ==

This plugin adds a simple form that parents can use to report an absence, a late arrival or an early leave. The form and the admin screens are written in Japanese.

Add the shortcode `[kesseki_form]` to any page to show the form.

* Each report is sent to the staff by email and saved as a list in the dashboard.
* Staff can mark each report as handled or not handled.
* Class names, report types and the guide text can be changed on the settings page.
* Parents can receive a copy of the report by email.
* Reports are deleted for good after the number of days you choose. The default is 90 days.
* Parents do not need an account.

= Privacy =

Reports are saved in the database of your own site. The plugin does not send any data to external servers. Only users who can edit posts of other users can read the reports. To limit repeated submissions, a hashed form of the IP address is kept for one minute. All reports are deleted when you delete the plugin.

= What it does not do =

* It does not schedule make-up lessons.
* It does not export reports to CSV.
* It does not manage a student list.

== Installation ==

1. Activate the plugin.
2. Open the settings page under the new menu, then enter the email address and the class names.
3. Create a page, add `[kesseki_form]` to the content and publish it.
4. Send one test report and check that the email arrives.

== Frequently Asked Questions ==

= The email does not arrive =

Check the spam folder first. The report is still saved in the dashboard even when the email does not arrive.

= I use a caching plugin =

Exclude the page with the form from the cache. An old copy of the page can ask the parent to enter the report again.

== Changelog ==

= 1.0.0 =
* First release.
