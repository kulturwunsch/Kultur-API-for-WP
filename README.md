# Kultur-API for Wordpress

Flexible, simple, safe. With Kultur-API for Wordpress, your association can quickly and easily exchange data between the website and the database, accept registrations and simplify processes. This wordpress plugin is initiated and maintained by Kulturwunsch Wolfenbüttel e. V. and its members.

**It only takes a quick installation from wordpress marketplace.**

## Support the project

Do you like the plugin and would you like to support the creators in continually developing it? Please donate an amount of your choice to us.

## Table of Contents

- [Kultur-API for Wordpress](#kultur-api-for-wordpress)
	- [Support the project](#support-the-project)
	- [Table of Contents](#table-of-contents)
- [Getting started](#getting-started)
	- [Requirements](#requirements)
	- [Features](#features)
	- [Installation](#installation)
- [Contribute](#contribute)
	- [New functions](#new-functions)
	- [Further development and maintenance](#further-development-and-maintenance)
		- [Structure of the plugin](#structure-of-the-plugin)
		- [Prefix of functions and keys](#prefix-of-functions-and-keys)
		- [Language in the plugin](#language-in-the-plugin)
		- [Use of the database](#use-of-the-database)
		- [WordPress standards](#wordpress-standards)
		- [Use of individual post types](#use-of-individual-post-types)
		- [Use of Taxonomy](#use-of-taxonomy)
		- [Available shortcodes](#available-shortcodes)
			- [Shortcode ka4wp_partners](#shortcode-ka4wp_partners)
		- [Cron jobs](#cron-jobs)
		- [API Endpoints](#api-endpoints)
		- [Test und Releases](#test-und-releases)
			- [Debug logs](#debug-logs)
		- [Documentation](#documentation)
		- [Changelog](#changelog)
- [Help and support](#help-and-support)
	- [Procedure for reporting a new issue](#procedure-for-reporting-a-new-issue)
	- [Contribution development guidelines](#contribution-development-guidelines)
___

# Getting started

To start, simply install the stable plugin from wordpress market place.

## Notes

This plugin was developed with the aim of adapting Wordpress websites as flexibly as possible to the needs of a cultural association. The goal is to eliminate the need for specialized knowledge or the need to regularly update static pages to provide current information. The plugin currently includes basic functions, but can be expanded at any time.

If you have ideas or suggestions, please write them in the Issues section or create a pull request. Fundamental changes to the structure or functionality must be discussed in the community before they are adopted into the base branch.

**What we won't cover:**

- Develop your own software for the administration of the association
- Creating your own interfaces to connect to the culture API

**What we cover:**

- How to get up and running fast
- Extend WordPress features for full culture integration
- How to integrate your existing API into this plugin

## Requirements

- PHP 7.4 or later
- PHP JSON extension enabled.
- PHP CURL extension enabled
- WordPress 7.0 or later

## Features

- Integrate a CRM via adapters (WUNSCH.events included, more via hooks)
- API keys via WordPress Connectors (Settings > Connectors)
- Manage event categories
- Manage imparting areas
- Manage partners
- Fluent Forms integration
	- Transfer forms via API (New cultural guests and new organization members)
	- Field mapping with required fields and additional values

Contact Form 7 integration has been removed. Existing Contact Form 7 forms no longer send data to the CRM; recreate them as Fluent Forms feeds. Fluent Forms replacements for the former event-category and imparting-area datasets are planned for the next release.

## Installation

Go to your plugin page. Then enter `Kultur-API for WP` in the search and click on install. Then you have installed the latest version of the plugin.

> [!TIP]
> We always recommend using the latest version from the WordPress marketplace, as this version is stable and has been checked for malfunctions.

___

# Contribute

The development of this plugin is supervised and coordinated by Kulturwunsch Wolfenbüttel e. V. However, it is desirable that everyone can contribute to this plugin and contribute their ideas.

## New functions

Completely new features that expand the scope of the plugin should be discussed before development. To do this, create a new issue and describe your idea. You should also mention whether it is a feature request or an idea that you can implement yourself. After a vote, the new idea can be submitted for review via a pull request. Please observe all standards.

## Further development and maintenance

### Structure of the plugin

The plugin uses a simple file structure that makes it possible to expand the range of functions between `admin` and `public` at any time.

```
.
├── .github
│   └── workflows
├── .wordpress-org
├── admin
│   ├── css
│   ├── fluentforms
│   ├── img
│   ├── js
│   ├── partials
│   └── class-ka4wp-admin.php
├── includes
│   ├── Adapters
│   ├── Migration
│   └── class-ka4wp.php
├── public
│   ├── css
│   ├── js
│   └── partials
├── tests
├── index.php
├── kultur-api-for-wp.php
└── uninstall.php
```

### Prefix of functions and keys

This plugin works with prefixes. All custom entries (posts, taxonomy, pages, etc.) as well as all functions within the plugin must contain the prefix `ka4wp_`. This is the only way to ensure that there are no compatibility problems with other plugins and to show at all times whether it is a function of this plugin or the function is being used from outside.

### Language in the plugin

This plugin is designed for multilingualism. All texts that this plugin displays must be defined using a text domain. After deployment, new language strings can then be translated via the WordPress developer platform. The text domain of this plugin is `kultur-api-for-wp`.

> [!IMPORTANT]
> All original texts must be in english and the text must be assigned to text domain `kultur-api-for-wp`. A translation into another language (e.g. German) is then carried out via the developer platform.

### Use of the database

This plugin currently does not use its own database tables. If possible, all data should be written into existing standard fields. This increases maintainability and compatibility with later WordPress versions. If it is unavoidable to use existing tables and fields, the WordPress database functions must be used. In addition to the general WordPress table prefix, all tables must also have the `ka4wp_` prefix. **You also need to make sure that the tables are also removed when you uninstall the plugin.**

### WordPress standards

WordPress already offers functions for many possible actions in the core package. These can be viewed and checked [here](https://developer.wordpress.org/reference/functions/). In order to keep this plugin compatible for the future, these functions should be used wherever possible. The advantage is that the functions are maintained and updated by the WordPress team. If standard functions do not offer the desired scope, you are allowed to create your own functions in the respective scope (`Admin` or `Public`).

### Use of individual post types

The legacy `ka4wp` custom post type remains registered for compatibility with existing data and taxonomies, but its editor is hidden. CRM credentials are now managed through WordPress Connectors.

| Type               | Description                                                                                           |
|--------------------|-------------------------------------------------------------------------------------------------------|
| `ka4wp` 		 | Legacy CRM interface records retained for migration and compatibility. New connections are configured in WordPress Connectors.|
### Use of Taxonomy

This plugin uses the Taxonomy function to store and provide standardized data. A new taxonomy can be created for each type of data and expanded with metadata. The following table shows which types currently exist and which fields have been expanded.

| Slug               | Description                                             | Additional meta data                                  |
|--------------------|---------------------------------------------------------|-------------------------------------------------------|
| `eventcategories`  | Saves all event categories and a description of them    | api_managed, enabled, timestamp, shortcut, databse_id |
| `impartingareas`   | Saves all imparting areas and a description of it       | api_managed, enabled, timestamp, databse_id           |
| `partners`         | Saves api-enabled partners with details (adress f.e.)   | api_managed, enabled, timestamp, databse_id           |


### Available shortcodes

Shortcodes are a good way to display data with a simple piece of code. With options inside the syntax is the view manageble. At the moment only the `ka4wp_partners` shortcode is available.

#### Shortcode ka4wp_partners

The table show you the options how to configure the shortcode:

| Datafield      | Default value     | Possible values                               | Description                                                 |
|----------------|-------------------|-----------------------------------------------|-------------------------------------------------------------|
| `partnertype`  | \* (All partners) | `organizer`, `socialpartner`, `otherpartner` | Which type of partner should queried from the database      |
| `style`        | grid              | `grid` or `table`                             | Which design should used (table oder flexible grid)         |
| `view_logo`    | 1                 | 1 or 0                                        | If the partner logo should displayed                        |
| `view_phone`   | 1                 | 1 or 0                                        | If the partners phone number should displayed               |
| `view_adress`  | 1                 | 1 or 0                                        | If the partners postal adress should displayed              |
| `view_website` | 1                 | 1 or 0                                        | If a button to visit the partners website should displayed  |
| `grid_xs`      | 2                 | Number between 1 and 12                       | Partners per row below 576px                                |
| `grid_sm`      | 3                 | Number between 1 and 12                       | Partners per row from 576px                                 |
| `grid_lg`      | 4                 | Number between 1 and 12                       | Partners per row from 992px                                 |
| `grid_xl`      | 4                 | Number between 1 and 12                       | Partners per row from 1200px                                |

The grid has its own `ka4wp-partners-grid` and `ka4wp-partner-card` CSS classes and does not require the theme to provide grid or card styles. Out-of-range column counts use the respective defaults.

#### Elementor and WPBakery

When Elementor or WPBakery is active, add the **Kultur-API Partners** widget or element in the respective editor. Both use the same partner output as the shortcode. Choose one or more partner types (leave the selection empty for all), grid or table, visible fields, and the number of grid columns at each breakpoint. These are viewport breakpoints, independent of Elementor's responsive breakpoint settings.

The integrations are optional; the existing shortcode works without either builder. Elementor renders the widget on the server, including in its editor preview. WPBakery uses the `[ka4wp_partners_builder]` shortcode for its element; that shortcode remains available if WPBakery is later deactivated.
### Cron jobs

Cron jobs can be generated in this plugin. Cron jobs are executed cyclically, depending on the system settings, and carry out actions. All cron jobs must be implemented in such a way that they are terminated and deleted when the plugin is deactivated or uninstalled. In addition, a check must be carried out when reactivating the plugin in order to reschedule any existing cron jobs.

### CRM adapters

A CRM is described by an adapter (`KA4WP\Adapters\AdapterInterface`, usually extending `AbstractAdapter`). An adapter defines its id, credentials, base url and endpoints. The user selects the active CRM in the plugin settings and enters the API key in **Settings > Connectors**; the key can also be provided by the environment variable or PHP constant `KA4WP_<ADAPTER_ID>_API_KEY`.

Register your own adapter:

```php
add_action('ka4wp/register_adapters', function (\KA4WP\Adapters\AdapterRegistry $registry) {
	$registry->register(new My_Crm_Adapter());
});
```

Endpoint format (array key = endpoint key):

| Key | Description |
|-----|-------------|
| `name`, `description` | Labels shown to the user |
| `path`, `method` | Path appended to the base url, HTTP method |
| `type` | `submit` (form data), `load` (fetch data) or `check` (connection test) |
| `fields` | List of `['name' => ..., 'value' => ..., 'required' => bool]` mapping targets |

Available hooks:

| Hook | Type | Description |
|------|------|-------------|
| `ka4wp/register_adapters` | action | Register adapters |
| `ka4wp/adapter_base_url` | filter | Change the base url (args: url, adapter id, is test) |
| `ka4wp/fluentforms_payload` | filter | Change the data sent from Fluent Forms |
| `ka4wp/adapter_response` | action | Runs after the CRM answered |

### Synchronization log

The **Logging** settings tab provides an opt-in log of background synchronizations and connection tests. It records the adapter, endpoint key, source, HTTP status, request duration and processing result separately. Form submissions are excluded. Empty responses are not processed, matching the existing synchronization behavior; a partially failed synchronization does not remove missing taxonomy terms.

Administrators can disable logging, choose retention from 1 to 365 days (default: 30), and delete the log. Disabling logging does not delete existing entries. Retention also applies to existing entries after the setting is shortened. Cleanup runs daily and when viewing the log, independently of whether logging is enabled; WP-Cron may run late on low-traffic sites. The latest 100 entries are displayed; cleanup limits storage to 1,000 entries.

Synchronization outcomes are recorded for any active adapter implementing `AdapterInterface`. Connection tests and request-body capture are supported by the shared `AbstractAdapter`; adapters implementing the interface directly must provide their own equivalent instrumentation.

When `WP_DEBUG` is true, administrators may additionally enable redacted request and response bodies for one hour. This does not change the API environment. Debug bodies expire after at most seven days, or the shorter configured retention period. Only explicitly recognized boolean flags are retained, all other fields and keys are redacted; unsupported formats are omitted. Bodies are limited to 16 KiB, and truncation is indicated. Headers, query strings, credentials, raw errors and form submissions are never included in this log. Even redacted bodies can be sensitive and should be handled accordingly.

The table is private to the WordPress database and accessible through the plugin settings only to users with `manage_options`. A database or cleanup failure is reported in the server error log and as an administrator notice without blocking synchronization. On uninstall, the log follows the existing option to retain plugin data.

### Updates and migrations

Data migrations live in `KA4WP\Migration\Migrator` as versioned, repeatable steps. Never delete legacy data in a step; add a new step for each breaking change.


### Test und Releases

Run the PHPUnit unit tests with:

```sh
composer install
composer test
```

The tests cover the versioned migration, adapter registry and HTTP request client. WordPress functions are stubbed for these unit tests; they do not replace integration testing in a WordPress installation.

#### Debug logs

The existing plugin debug logger writes to PHP's error log when the WordPress development mode is `plugin` or `all`, or when both `WP_DEBUG` and `WP_DEBUG_LOG` are enabled. It is separate from the synchronization log above.

### Documentation

The documentation of this plugin is an important part of the development. Within the plugin, all features are labeled with the version in which they were added and a brief description of what it does. New features must also contain this information. If there are fundamental changes or if new core functions are to be implemented, it is essential to adapt the README.md file.

### Changelog


# Help and support

In this area you will find help and common errors. Before reporting an error, please check whether it has already been reported.

**Before reporting your issue, make sure that the issue you are experiencing aren't already answered by searching the [closed issues](https://github.com/kulturwunsch/Kultur-API-for-WP/issues?q=is%3Aissue+is%3Aclosed) page on GitHub.**

To avoid confusion and to help you resolve your issue as quickly as possible, you should provide a detailed explanation of the problem you are experiencing.

## Procedure for reporting a new issue

1. Go to [this page](https://github.com/kulturwunsch/Kultur-API-for-WP/issues/new) to create a new issue.
2. Add a title that describes your problems in as few words as possible.
3. Fill all provided fields to help us support you.

Remember that a more detailed issue-description and debug-info might suck to write, but it will help others understand and resolve your issue without asking for the information.

**Note:** Please be as detailed as possible in the description when creating a new issue. This will help others to more easily understand- and solve your issue. Providing the necessary steps to reproduce the error within your description, adding useful debugging info etc. will help others quickly resolve the issue you are reporting.

## Contribution development guidelines

- Please try to follow the PSR-2 codestyle guidelines.

- Please create your pull requests to the development base that matches the version number you want to change.

- Create detailed descriptions for your commits, as these will be used in the changelog for new releases.

- When changing existing functionality, please ensure that the unit-tests working.

- When adding new stuff, please remember to add new unit-tests for the functionality.

---
