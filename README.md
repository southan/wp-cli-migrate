southan/wp-cli-migrate
======================

WordPress migration tools for WP-CLI.



Quick links: [Using](#using) | [Installing](#installing) | [Contributing](#contributing) | [Support](#support)

## Using

This package implements the following commands:

### wp pull

Pull from another WordPress install.

~~~
wp pull <from> [<to>] [--content] [--database] [--config] [--uploads] [--plugins[=<plugins>]] [--themes[=<themes>]] [--exclude=<patterns>] [--yes] [--<field>=<value>]
~~~

**OPTIONS**

	<from>
		WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).

	[<to>]
		Defaults to current WordPress install if exists, else current working directory.

	[--content]
		Copy only content (directory and database). Default true if destination is already a WordPress install.

	[--database]
		Copy only database.

	[--config]
		Copy only wp-config.php.

	[--uploads]
		Copy only uploads.

	[--plugins[=<plugins>]]
		Copy only plugins.

	[--themes[=<themes>]]
		Copy only themes.

	[--exclude=<patterns>]
		Comma separated list of file patterns to exclude.

	[--yes]
		Do not prompt for confirmation.

	[--<field>=<value>]
		Additional arguments for database migration (see wp db pull).

**EXAMPLES**

    # Copy everything (including WordPress core)
    $ wp pull @live

    # Copy wp-content & database, skip uploads
    $ wp pull @live --content --no-uploads

    # Copy wp-content, skip database
    $ wp pull @live --content --no-database

    # Copy themes & plugins
    $ wp pull @live --themes --plugins



### wp push

Push this WordPress install.

~~~
wp push <to> [--content] [--database] [--config] [--uploads] [--plugins[=<plugins>]] [--themes[=<themes>]] [--exclude=<patterns>] [--yes] [--<field>=<value>]
~~~

**OPTIONS**

	<to>
		WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).

	[--content]
		Copy only content (directory and database). Default true if destination is already a WordPress install.

	[--database]
		Copy only database.

	[--config]
		Copy only wp-config.php.

	[--uploads]
		Copy only uploads directory.

	[--plugins[=<plugins>]]
		Copy only plugins.

	[--themes[=<themes>]]
		Copy only themes.

	[--exclude=<patterns>]
		Comma separated list of file patterns to exclude.

	[--yes]
		Do not prompt for confirmation.

	[--<field>=<value>]
		Additional arguments for database migration (see wp db push).

**EXAMPLES**

    # Copy wp-content & database, skip uploads
    $ wp push @live --content --no-uploads

    # Copy wp-content, skip database
    $ wp push @live --content --no-database

    # Copy themes & plugins
    $ wp push @live --themes --plugins



### wp db pull

Pull database from another WordPress install.

~~~
wp db pull <target> [--new-url=<url>] [--old-url=<url>] [--skip-url] [--skip-prefix] [--tables=<tables>] [--skip-tables=<tables>] [--network] [--all-tables] [--merge] [--yes] [--<field>=<value>]
~~~

By default all tables with the WordPress table prefix are migrated.

**OPTIONS**

	<target>
		WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).

	[--new-url=<url>]
		Defaults to current url.

	[--old-url=<url>]
		Defaults to target url.

	[--skip-url]
		Skip migrating URLs.

	[--skip-prefix]
		Skip updating the table prefix in config (if different).

	[--tables=<tables>]
		Comma-separated list of table names or patterns to migrate.

	[--skip-tables=<tables>]
		Comma-separated list of table names or patterns to ignore.

	[--network]
		All tables of a multisite install.

	[--all-tables]
		All tables in database. Overrides --network.

	[--merge]
		Do not reset the database before importing.

	[--yes]
		Do not prompt for confirmation.

	[--<field>=<value>]
		Any additional options for wp db export & import (use export- or import- prefix if ambiguous).



### wp db push

Push database to another WordPress install.

~~~
wp db push <target> [--new-url=<url>] [--old-url=<url>] [--skip-url] [--skip-prefix] [--tables=<tables>] [--skip-tables=<tables>] [--network] [--all-tables] [--merge] [--yes] [--<field>=<value>]
~~~

By default all tables with the WordPress table prefix are migrated.

**OPTIONS**

	<target>
		WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).

	[--new-url=<url>]
		Defaults to target url.

	[--old-url=<url>]
		Defaults to current url.

	[--skip-url]
		Skip migrating URLs.

	[--skip-prefix]
		Skip updating the table prefix in wp-config.php (if different).

	[--tables=<tables>]
		Comma-separated list of table names or patterns to migrate.

	[--skip-tables=<tables>]
		Comma-separated list of table names or patterns to ignore.

	[--network]
		All tables of a multisite install.

	[--all-tables]
		All tables in database. Overrides --network.

	[--merge]
		Do not reset the database before importing.

	[--yes]
		Do not prompt for confirmation.

	[--<field>=<value>]
		Any additional options for wp db export & import (use export- or import- prefix if ambiguous).



### wp db migrate url

Update WordPress URL in database.

~~~
wp db migrate url <url> [--from=<url>] [--tables=<tables>] [--skip-tables=<tables>] [--network] [--all-tables] [--yes]
~~~

By default all tables with the WordPress table prefix are migrated.

**OPTIONS**

	<url>
		New URL.

	[--from=<url>]
		URL to replace. Defaults to home URL.

	[--tables=<tables>]
		Comma-separated list of table names or patterns to replace.

	[--skip-tables=<tables>]
		Comma-separated list of table names or patterns to ignore.

	[--network]
		All tables of a multisite install.

	[--all-tables]
		All tables in database. Overrides --network.

	[--yes]
		Do not prompt for confirmation.



### wp db migrate prefix

Migrate database table prefix.

~~~
wp db migrate prefix <prefix> [--from=<prefix>] [--skip-config] [--yes]
~~~

**OPTIONS**

	<prefix>
		New prefix.

	[--from=<prefix>]
		Prefix to migrate from. Defaults to current prefix.

	[--skip-config]
		Do not update $table_prefix in config.

	[--yes]
		Do not prompt for confirmation.

## Installing

Installing this package requires WP-CLI v2.12 or greater. Update to the latest stable release with `wp cli update`.

Once you've done so, you can install the latest stable version of this package with:

```bash
wp package install southan/wp-cli-migrate:@stable
```

To install the latest development version of this package, use the following command instead:

```bash
wp package install southan/wp-cli-migrate:dev-main
```

## Contributing

We appreciate you taking the initiative to contribute to this project.

Contributing isn’t limited to just code. We encourage you to contribute in the way that best fits your abilities, by writing tutorials, giving a demo at your local meetup, helping other users with their support questions, or revising our documentation.

For a more thorough introduction, [check out WP-CLI's guide to contributing](https://make.wordpress.org/cli/handbook/contributing/). This package follows those policy and guidelines.

### Reporting a bug

Think you’ve found a bug? We’d love for you to help us get it fixed.

Before you create a new issue, you should [search existing issues](https://github.com/southan/wp-cli-migrate/issues?q=label%3Abug%20) to see if there’s an existing resolution to it, or if it’s already been fixed in a newer version.

Once you’ve done a bit of searching and discovered there isn’t an open or fixed issue for your bug, please [create a new issue](https://github.com/southan/wp-cli-migrate/issues/new). Include as much detail as you can, and clear steps to reproduce if possible. For more guidance, [review our bug report documentation](https://make.wordpress.org/cli/handbook/bug-reports/).

### Creating a pull request

Want to contribute a new feature? Please first [open a new issue](https://github.com/southan/wp-cli-migrate/issues/new) to discuss whether the feature is a good fit for the project.

Once you've decided to commit the time to seeing your pull request through, [please follow our guidelines for creating a pull request](https://make.wordpress.org/cli/handbook/pull-requests/) to make sure it's a pleasant experience. See "[Setting up](https://make.wordpress.org/cli/handbook/pull-requests/#setting-up)" for details specific to working on this package locally.

## Support

GitHub issues aren't for general support questions, but there are other venues you can try: https://wp-cli.org/#support


*This README.md is generated dynamically from the project's codebase using `wp scaffold package-readme` ([doc](https://github.com/wp-cli/scaffold-package-command#wp-scaffold-package-readme)). To suggest changes, please submit a pull request against the corresponding part of the codebase.*
