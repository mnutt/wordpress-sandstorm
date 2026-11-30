## 7.1.5 (package 45)
- Show when the current public snapshot was generated and remove Site Health Status from the dashboard.

## 7.1.5 (package 44)
- Open the WordPress dashboard when visiting the grain root.

## 7.1.5 (package 43)
- Preserve publishing consent on legacy upgrades, verify published pages during export, report publication errors and missing assets, and recover from incompatible legacy themes.

## 7.1.5 (package 42)
- Place public site generation and domain settings at the top of the right dashboard column by default, and add spacing above Save Changes.

## 7.1.5 (package 41)
- Split public site generation and domain settings into high-priority dashboard widgets. Publishing a new post, switching themes, and saving theme changes also refresh an existing snapshot.

## 7.1.5 (package 40)
- Choose a custom publishing domain in the dashboard and use it for public links and snapshot feeds.

## 7.1.5 (package 39)
- Restore WordPress admin asset bundling and remove package-level gzip for scripts and stylesheets.

## 7.1.5 (package 38)
- Precompress packaged WordPress core and integration scripts and styles, and serve admin assets directly from nginx.

## 7.1.5 (package 37)
- Precompress TinyMCE at build time so nginx sends its compressed content length.

## 7.1.5 (package 36)
- Log nginx request duration and response size for static WordPress core scripts and stylesheets in the grain log.

## 7.1.5 (package 35)
- Compress WordPress core JavaScript and stylesheets during transfer to speed up the first editor load.

## 7.1.5 (package 34)
- Restore editor and other query-bearing grain URLs when reloading Sandstorm.

## 7.1.5 (package 33)
- Fix media uploads when nginx buffers request bodies in the Sandstorm sandbox.

## 7.1.5 (package 32)
- Refresh an existing public snapshot in the background after a published post or page is edited, unpublished, or deleted.

## 7.1.5 (package 31)
- Use the last exported post or page as its canonical link in WordPress. Keep previews private and show Preview before the first export.

## 7.1.5 (package 30)
- Keep the Sandstorm grain URL in sync with WordPress pages, editor routes, queries and fragments.

## 7.1.5 (package 29)
- Download official plugin and theme ZIP files through Powerbox in grains without public DNS.

## 7.1.5 (package 28)
- Publish internal links, media and feed addresses on the public site, including sites using Plain permalinks. Remove WordPress password controls from profiles.

## 7.1.5 (package 27)
- Omit the bundled Akismet anti-spam plugin from new grains.

## 7.1.5 (package 26)
- Keep routine admin screens and local ZIP uploads offline. Open the WordPress.org directory or choose Check again to request access deliberately.

## 7.1.5 (package 25)
- Remove WordPress logout controls from the toolbar, comment forms, profile screens, widgets, and Login/out blocks.

## 7.1.5 (package 24)
- Add “View public site” to the site-name menu on the grain front page and dashboard.

## 7.1.5 (package 23)
- Start PHP-FPM without creating a named pipe and send rebuild diagnostics to the grain log.

## 7.1.5 (package 22)
- Open the published Sandstorm site from WordPress admin and block editor site links.

## 7.1.5 (package 21)
- Support public site rebuilds on filesystems without directory exchange. Show rebuild results in the dashboard and forward PHP-FPM and export diagnostics to the grain log.

## 7.1.5
- Update WordPress from 4.9.8 to 7.1.5, with PHP 8.4 and a maintained SQLite driver.
- Migrate a copy of the legacy database on startup. Legacy plugins remain installed and start inactive.

## v2023.03.02 (4.9.8)
- Fix certificate error when downloading plugins and theme updates.
## v2023.02.22 (4.9.8)
- Fix hang on launching existing WordPress blogs.
## v2023.02.20 (4.9.8)
- Add support for external network requests using the Sandstorm Powerbox.
- Updated environment and fixed bitrot
## v2018.09.11 (4.9.8)
- Add Finnish FI translation #36
## v2018.09.10 (4.9.8)
- Wordpress localistaion for the top 10 languages. Big thanks to [@jeau](https://github.com/jeau)!
- Localised Sandstorm Widget on Dashboard (EN, FR, DE, contributions welcome). Thanks [@jeau](https://github.com/jeau)!
- Update to Wordpress upstream version 4.9.8
- Updated environment (OS, dependencies etc.)
## v2018.06.25 (4.9.6)
- Issue #11 fixed
## v2018.06.15 (4.9.6)
- No solved issues included, this is a maintenance update
- Update to Wordpress upstream version 4.9.6
- Privacy and Maintenance Release, for Details see: [LINK](https://wordpress.org/news/2018/05/wordpress-4-9-6-privacy-and-maintenance-release/)
- Updated Vagrant file template
- Updated setup.sh template
### v2018.04.12 (4.9.5)
- a lot of plugin and template issues have been solved by updating to the latest Wordpress version 4.9.5
- Updated environment (spk based on Debian Buster / Testing incl. php7.2 & latest SQLite)
- Updated Wordpress importer plugin
- Updated SQLite integration plugin
### v2016.06.07 (4.4.2)
- Fix bug where image uploads would fail to show up in the published site.
### v2016.04.11 (4.4.2)
- Update to upstream version 4.4.2.
- Use X-Sandstorm-User-Picture for avatars.
### v2015.10.21 (4.3.2-alpha)
- Update to upstream version 4.3.2-alpha.
- Metadata: adjust action title and noun phrase to avoid repeitition.
### v2015.08.23 (4.3)
- Add to the description a paragraph about static publishing.
### v2015.08.22 (4.3)
- Add metadata.
- Update to upstream version 4.3.
