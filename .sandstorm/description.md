Run a WordPress site in a Sandstorm grain. Invite collaborators through Sandstorm sharing and assign WordPress editing roles.

Write and preview changes privately. Choose **Regenerate public site** on the WordPress dashboard to publish a static snapshot at the grain’s public address or a custom domain. After the first export, the snapshot refreshes when you publish or edit posts, switch themes, or save theme changes. Sandstorm serves the snapshot while the grain is asleep.

Administrators can install themes and plugins. Extensions must support SQLite. Features that need PHP to handle public requests, such as comment submissions, search forms, and checkout, need a separate service to work on the published site.
