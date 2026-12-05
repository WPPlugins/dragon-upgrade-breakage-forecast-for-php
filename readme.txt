=== Dragon Upgrade Breakage Forecast for PHP - Deprecated Code & Fatal Error Report ===
Contributors: dragoncoreltd
Tags: php compatibility, php upgrade, php 8.6, php 8.5, deprecated
Requires at least: 6.2
Tested up to: 7.1
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

PHP 8.2 stops getting security fixes on 31 December 2026. See which plugins and themes break on PHP 8.3 to 8.6 before you switch. Local.

== Description ==

Your host wants you on a newer PHP version. Before you change it, you want one answer: **will my site still work?**

Pick the PHP version you plan to move to, press Start scan, and the checker reads every plugin, must-use plugin and theme on your site. Then it gives you:

* **One verdict for your site:** "Ready for PHP 8.4", "Ready for PHP 8.4, with deprecation notices to clean up", or "Not ready for PHP 8.4". When a file or a plugin could not be checked, or a scan did not finish, it says so instead of "Ready".
* **One verdict for each plugin and theme,** worst first, with how many problems will break it and how many are only deprecation notices.
* **What to do first:** the active plugins and themes that will break, each with its next step. "An update is available: update, then scan again", "Not from WordPress.org: ask whoever maintains it", or "Contact the author with the findings below". An update that needs a newer PHP than your site runs is not offered as available: the plugin's row says which PHP it needs ("Version 6.2.6 needs PHP 8.3"), just as WordPress will not install it until you switch. When the PHP you check for is new enough for it, the next step is to update right after you switch.
* **The detail behind every finding:** the file and line, a plain-words explanation, the message PHP itself prints, a suggested fix and a link to the PHP manual.

Inactive plugins and themes are scanned too, but listed apart and left out of the site verdict, so an old plugin you never use does not hold you back.

It checks for PHP 8.1, 8.2, 8.3, 8.4, 8.5 and 8.6, and on a site that runs PHP 7.4 it includes the PHP 8.0 changes as well.

= What it checks =

**Will break** (a fatal error, or code that stops working as intended):

* Functions PHP 8.0 removed, such as `each()`, `create_function()`, `money_format()` and `get_magic_quotes_gpc()`.
* Calls with too few arguments, such as `mktime()` with none or `parse_str()` with one.
* Old syntax PHP 8.0 no longer compiles: the `(real)` and `(unset)` casts, `$text{0}` offsets, nested ternaries without parentheses, the `__autoload()` function and `parent::` in a class without a parent.
* Classes and functions named with words PHP reserved for itself (`mixed`, `match`, `never`).
* PHP 4 style constructors, which PHP 8.0 no longer calls.
* Calling a non-static method statically.
* Replacing the whole `$GLOBALS` array, which PHP 8.1 no longer allows.
* `$php_errormsg`, which PHP 8.0 no longer fills in.

**Deprecated, still works** (PHP writes a notice to the error log, and a later version is expected to remove it):

* Dynamic properties: storing a value in an object property the class never declares (PHP 8.2).
* Parameters with a type and a `null` default that do not say the type may be null (PHP 8.4).
* Methods of classes that implement a built-in interface such as `ArrayAccess`, `Countable` or `Iterator`, or extend a built-in class, without the return type PHP 8.1 added to the method they override.
* Classes that implement `Serializable` without `__serialize()` and `__unserialize()` (PHP 8.1).
* Deprecated functions, such as `strftime()`, `utf8_encode()`, `libxml_disable_entity_loader()`, `curl_close()` and `imagedestroy()`.
* Deprecated constants, such as `FILTER_SANITIZE_STRING`, `E_STRICT` and some `PDO::` driver constants.
* Deprecated ways of calling a function, such as `get_class()` with no argument or `fgetcsv()` without its escape argument.
* `${var}` inside strings, and callbacks written as `"self::method"` or `array( 'parent', 'method' )` (PHP 8.2).
* `trigger_error()` with `E_USER_ERROR`, and a class named `_` (PHP 8.4).
* A required parameter after an optional one.
* The backtick shell operator, long cast names such as `(integer)`, `case X;` with a semicolon, the `$http_response_header` variable and `null` as an array key (PHP 8.5).
* For PHP 8.6: `spl_object_hash()`, `is_integer()`, `is_long()`, `is_double()`, `doubleval()`, `strcoll()`, `metaphone()` and the `mb_ereg*()` functions; `SORT_LOCALE_STRING`; a third argument to `define()`; `return` inside a `finally` block; a constructor or destructor that returns a value or uses `yield`; names PHP now reserves (`let` and `is` for classes, functions, constants and imports, such as the `Is` class bundled copies of the Guzzle library declare, `_` for constants, `readonly` for functions and `namespace` for class constants); `is_a()` with a class name string; `__debugInfo()` declared to return null; and session handlers without `create_sid()` and `validateId()`.

= How it stays precise =

A checker that cries wolf is worse than none, so this one is built to report only what PHP will really do.

* **It reads code with PHP's own tokenizer.** No bundled parser, no `exec()`, no outside service. It never runs the code it reads.
* **It understands the code around a call.** A method, a static call or a function a plugin declares in its own namespace is not mistaken for a removed PHP function, and a plugin that ships its own copy of a removed function is not flagged for calling it.
* **It skips code that only runs on older PHP,** such as a branch behind a PHP version check, or a removed function behind a `function_exists()` check. Problems PHP reports while it compiles the file are the exception: PHP reports them whether the line runs or not, so the checker does too.
* **Every rule was reproduced on real PHP 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 and 8.6.** Each one has test files that were run on those PHP versions, and where PHP prints a message, the message you see is the one it printed. A few entries for extensions the test images do not include follow the PHP manual instead (LDAP, ODBC, Enchant, PostgreSQL, mhash and XML-RPC), or PHP 8.5's own reflection data (the MySQL and PostgreSQL PDO driver constants).
* **It was tested on real plugins.** 2,013 findings in 916 PHP files of the 120 most-installed WordPress.org plugins and themes (PHP 7.4 to 8.6), every one checked by hand.

= What it cannot see =

It reads code and never runs it, so some changes are out of its reach:

* Changes that depend on the values at run time: passing `null` to a built-in function parameter that does not accept it, losing precision when a float becomes an integer, or comparing a string with a number.
* Deprecated methods on objects, such as `ReflectionProperty::setAccessible()` or `ArrayIterator::asort()`, because the checker cannot always tell which class an object belongs to.
* Deprecated argument values, such as the `HTML-ENTITIES` encoding name passed to `mb_convert_encoding()`.
* A `foreach` over `$GLOBALS` by reference, which PHP 8.1 changed without any notice or error.

Two shapes are left out on purpose, so that nothing PHP would stay silent on is reported: a property a parent class writes when any of its subclasses declares it (PHP reports it only for objects of a class that does not declare it), and `Class::method()` called on a non-static method from a file's top-level code or from a closure (PHP allows it when that code runs inside a method of the class, as a template included from one does).

Test your site on the new PHP version too, ideally on a staging copy first, and watch the error log.

= Never hangs =

A scan runs in short steps of a few seconds each, inside a memory budget, designed for the time and memory limits of shared hosting. You see which plugin it is checking, how many of its files are done, and how far through the plugins and themes it is. You can pause, resume or cancel at any time, and if you leave the screen, the scan carries on from where it stopped when you come back. Files over 1 MB are skipped and listed, never read. So is a file that needs more memory than the request has (the result says so, and raising memory_limit to 256M lets the checker read it) and a file that is too complex to check in one go: one with an extreme number of tokens or nesting, or one that takes too long to check on its own (10 seconds at the most).

= WP-CLI =

`wp upgrade-breakage-forecast-for-php scan --target=8.4` scans every plugin and theme and prints the verdict and the table. `wp upgrade-breakage-forecast-for-php report` prints the last result again, and `--package=plugin:akismet` (a key from the table's Key column, or a plugin's name when no other plugin or theme has it) prints the findings of one plugin or theme. Both take `--format=table`, `json` or `csv`. A scan started from WP-CLI shows its progress on the screen too, and can be cancelled there.

The CLI often runs a different PHP version from the site itself, so the scan checks from the site's PHP: the version recorded the last time Tools > Upgrade Breakage Forecast for PHP was opened. Pass `--from=7.4` to set it yourself. If neither is known, the scan checks from the CLI's own PHP and prints a warning. The result says "Checked the changes from PHP X to Y".

Exit codes: `0` nothing found that will break (deprecation notices included; the Skipped column lists any files not checked), `1` not ready, `2` the scan failed, did not finish, nothing was checked, or the arguments were wrong. That makes it easy to use in a deployment script.

= Site Health =

A Site Health test tells you when your site runs an older PHP version than WordPress recommends and has not been scanned, when the last scan found something that will break or could not check everything, when the last scan is 30 days old or more, when it checked from a different PHP version than your site now runs, and when your site has moved on to the PHP version you checked for, so it is time to check the next one.

= Export =

Download every finding as a CSV file, with the plugin or theme, file, line, problem, PHP version and PHP's message, to send to a developer or a plugin's author.

= Updating plugins to fix what it finds? =

Dragon Safe Updates, a sibling plugin, takes a snapshot before every plugin and theme update and rolls a broken update back automatically.

== External services ==

None. The scan runs entirely on your own server and nothing is sent anywhere: no account, no telemetry, no outside service. The screen links to the PHP manual, make.wordpress.org and dragoncore.ltd, and those links open only when you click them.

== Installation ==

1. Install the plugin from the Plugins screen, or upload the `dragon-upgrade-breakage-forecast-for-php` folder to `/wp-content/plugins/`.
2. Activate it.
3. Go to Tools > Upgrade Breakage Forecast for PHP, choose the PHP version you plan to move to, and press Start scan.

== Frequently Asked Questions ==

= Why so few results? =

Because it reports only what PHP will really do. It leaves out code behind a working version check, functions a plugin declares for itself, methods that only share a name with a removed function, and anything it cannot be sure about. Each finding it does show is something PHP will act on when that line runs. It also cannot see changes that depend on values at run time (see below), so a short list is not a promise: test on the new PHP version as well.

= Why is WordPress core not scanned? =

WordPress tests its own code against every PHP version it supports, and publishes its compatibility on make.wordpress.org; the screen links to that page. Keep WordPress up to date before you change PHP.

= What can it not see? =

Changes that depend on values at run time (such as `null` passed where PHP no longer accepts it, or string and number comparisons), deprecated methods on objects such as `setAccessible()`, deprecated argument values, and a `foreach` over `$GLOBALS` by reference. It reads code and never runs it. See "What it cannot see" above.

= I think a finding is wrong =

Please tell us in this plugin's support forum on WordPress.org, with the plugin or theme, its version, the file and line, and the PHP version you checked for. Every finding is meant to be something PHP really does, so a wrong one is a bug we want to fix.

= My site runs PHP 7.4, can I use it? =

Yes. The checker itself runs on PHP 7.4 and later, so you can check your site before you leave 7.4. For a 7.4 site it also includes the PHP 8.0 changes, which is where most of the breaking ones are.

= Does it change my files? =

No. It only reads them. It never runs, includes, writes, moves or deletes a file of any plugin or theme. What it stores is its own: the scan result and its settings in options, and the findings in its own database table.

= Does it work on multisite? =

Yes. On a multisite network only network administrators can run a scan, because a scan reads every plugin on the network. A plugin or theme counts as active when it is active on any site of the network.

= How is this different from other PHP compatibility tools? =

It covers PHP 8.1, 8.2, 8.3, 8.4, 8.5 and 8.6, plus PHP 8.0 for sites on 7.4. It runs on your own server with PHP's own tokenizer, sends nothing to any outside service, and has no remote queue to wait for: you watch it work through your plugins step by step, and you can pause and resume it. Each finding comes with PHP's own message and a suggested fix.

= Why does it say "Nothing found that will break" instead of "Ready"? =

Because some files could not be checked, for example a file over 1 MB, a file that needs more memory than the request has, a file too complex to check in one go, or a folder the web server cannot read, or an active plugin or theme was not checked at all (the verdict names it). A scan you cancelled, or one that stopped with an error, says "Scan not finished" instead, with how many plugins and themes it checked. The checker only says "Ready" when it has read everything; the one file it skips on purpose is Composer's generated platform check, which only compares the PHP version. The "Files not checked" section lists each file and the reason.

= Is it safe to run on a live site? =

Yes. It reads files and stores the result; it changes nothing on the site. A scan works in steps of a few seconds each while the screen is open, and you can pause it at any time.

= My host says PHP 8.2 is ending. What should I do? =

PHP 8.2 stops getting security fixes on 31 December 2026 ([PHP supported versions](https://www.php.net/supported-versions.php)), and hosts move sites to a newer version around then. Pick the version your host offers, run a scan, and deal with the active plugins and themes that will break before you switch.

= Why do some plugins stop updating on an older PHP version? =

A plugin can declare the PHP version it needs, and WordPress does not install an update that needs a newer PHP than your site runs. Contact Form 7, with 10+ million active installations, needs PHP 8.3 since version 6.2 (October 2026): on PHP 8.2 or older it can update no further than 6.1.7 ([Contact Form 7](https://wordpress.org/plugins/contact-form-7/)). WooCommerce 11.6, planned for February 2027, will need PHP 8.1 ([WooCommerce developer blog](https://developer.woocommerce.com/2026/09/29/php-8-1-requirement/)). Moving to a newer PHP keeps these updates coming; a scan first tells you what else on the site has to change.

= Does it scan inactive plugins? =

Yes, but they are listed separately as "Inactive, not counted" and left out of the site verdict. Delete them, or check them before you activate them again.

= What happens to the data when I uninstall? =

It is kept, in case you reinstall. To remove the findings table and every setting on uninstall, tick "Delete all data when the plugin is uninstalled" at the bottom of the screen and press Save before you uninstall.

== Screenshots ==

1. The site verdict after a scan: ready for PHP 8.5, with deprecation notices to clean up.
2. Every plugin and theme with its own verdict, what will break, what is deprecated, the files checked and whether an update is available.
3. A plugin opened to its findings: PHP's message, the explanation, the fix and each file and line.
4. A scan in progress, with pause and cancel.

== Credits ==

The WordPress.org listing icon is drawn with glyphs from Lucide (https://lucide.dev), ISC License. Copyright (c) for portions of Lucide are held by Cole Bemis 2013-2022 as part of Feather (https://feathericons.com, MIT License). All other copyright (c) for Lucide are held by Lucide Contributors 2022. The plugin itself does not include these icons.

== Changelog ==

= 1.1.0 =
* New: checks for PHP 8.6, with every new rule reproduced on real PHP 8.6.
* Fix: the Update column no longer offers an update the site cannot install. When an update needs a newer PHP than the site runs, it says so ("Version 6.2.6 needs PHP 8.3"), and What to do first no longer tells you to update.
* Fix: on PHP 8.2 to 8.6 targets, the message for a method that overrides a built-in class's method now shows the declaration that PHP version prints.
* New: a few days after its first finished scan, or after three scans, the plugin's own screen asks for a WordPress.org review. "No thanks" or "Leave a review" hides it for good, "Maybe later" for a month, and it never shows anywhere else.

= 1.0.1 =
* Changes requested in the WordPress.org plugin review.

= 1.0.0 =
* First release.
