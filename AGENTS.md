# Plugin maintenance instructions

Read README.md and readme.txt before changes. Scope is this plugin only.

- Preserve original WordPress.org slug, public APIs and stored option keys unless an explicit migration is implemented.
- Check git status and preserve user changes.
- Use an isolated WordPress test site, never a customer site.
- Review permissions, nonces, input validation, contextual escaping, PHP compatibility and direct access guards.
- Do not expose password hashes, personal information or credentials in code, logs or exports.
- Internationalize using the exact plugin slug as text domain; preserve placeholders and plural forms.
- Do not claim compatibility or passing tests without running relevant checks.
- Review interactions with other plugins when changing shared WordPress constants.
- Keep PHP changes separate from the initial source import.
- Prepare clean release packages; exclude development and agent files.
- Update version, stable tag and changelog consistently only when a release is prepared.
- Record the actual changes, validation and remaining limitations.

The sibling portfolio repository documents collection-wide audit findings and monthly maintenance. CLAUDE.md refers to this file to keep both assistants aligned.
