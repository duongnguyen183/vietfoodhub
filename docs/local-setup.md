# Local setup

The accepted runtime baseline used WordPress 7.1.5, PHP 8.2.29, SCF 6.9.10 and Polylang 3.9.2. Query Monitor 4.1.2 was active for debugging. Later environment upgrades require separate verification.

## Reproduce the populated site

1. Export the existing site from LocalWP and transfer the ZIP privately. Never commit this export.
2. Import it into LocalWP on the second computer and start the site.
3. Clone this repository into a separate development folder. Copy the custom Theme and Core plugin into the imported site's corresponding directories, replacing the old versions after checking the backup.
4. Verify the active Theme, Core plugin, SCF and Polylang. Open the Vietnamese and English homepages and collections.

For a fresh installation without demo data, install WordPress and the required plugins, copy and activate the custom components, and configure content and languages. Source alone does not reproduce the populated demo.

## Continue development

Pull before starting work. Edit the repository copy and synchronize the two custom component directories to LocalWP for testing, or copy tested edits back from LocalWP before committing. Do not overwrite uncommitted changes. Commit and push only reviewed project files. Database and media changes must be transferred separately through private exports. Never commit wp-config.php or credentials.

## Tools

Install PHP, Composer, Node.js and Python 3. Run `composer install` at the repository root. On Windows use `vendor\\bin\\phpcs.bat --standard=phpcs.xml.dist -s` or run the Unix command in Git Bash. Run `bash tools/check-source.sh` from Git Bash or a Unix shell with the required tools on PATH.
