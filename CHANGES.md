# 4.0.0

- New screen, Manage components (Site administration, Plugins, Text editors, TinyMCE editor, Components for Learning (C4L)).
- Categories can be added, renamed, reordered and deleted. Deleting a category that still has components asks where to move them.
- Every component, core or custom, can be shown or hidden, moved to another category (drag and drop, or the "Move to category" menu) and set to "Everyone" or "Staff only".
- Any number of custom components, each created and edited on its own form. The numbered settings and the "number of custom components" setting are gone.
- A custom component's icon can be a Font Awesome icon or an uploaded file.
- Upgrading keeps what the site had: the student settings become each component's "Everyone" or "Staff only", and custom components keep their number, CSS class, icon and content.
- Core component definitions now live in one file, `data/core_components.json`.

# 3.3.3

- Supported on Moodle 4.5 LTS and 5.3 LTS (Moodle 4.3 and 4.4 are no longer supported).
- Tests run on MySQL 8.4 and MariaDB for both Moodle versions.
- A release is tagged automatically when tests pass on main.
