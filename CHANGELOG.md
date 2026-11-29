# Changelog

## [Unreleased] — from 2f20ecf to 0fc9f21 (2026-11-29)

### Added
- Signed SQL filters: a raw SQL `where` passed in a link is only accepted if the server signed it (HMAC). The key comes from the new `signing_secret` config setting. If that is empty, it falls back to the database and default admin passwords from the environment.
- Security token support: the sorter and one-field editor pages now send a CSRF token with every change.

### Changed
- Updating a field and saving a sort order now require a POST request with a valid security token. The old GET links are rejected with a 403. The bundled JavaScript was updated to match.
- Filtering and sorting requests are validated against the model's real database fields. Unknown fields or malformed sort strings get a 400 error. Array `where` filters are cleaned in the same way.
- The class to update must now be a `DataObject` subclass.
- The field to update can no longer be a system field (`ID`, `ClassName`, `Created`, `LastEdited`, `Version` or `RecordID`).
- Values passed to page JavaScript (URLs and the token) are now JSON-encoded.
- Code modernisation: Silverstripe 5 upgrade steps, `::create()` factories, and stricter type and null handling. `writeAndPublish` now warns instead of failing on non-DataObjects.

### Fixed
- Escaped record titles, field names and new values in the "Record updated" feedback to prevent HTML/script injection.
- Removed the unreachable code after the `return` in the sort action.
- `updatefield` now returns an explicit value on all code paths.
- Record ID lookup no longer treats an ID of 0 as missing in an inconsistent way.

### ⚠️ Review carefully
- **Security and behaviour change:** any custom code, bookmarks or integrations that call the update or sort endpoints with GET, or without the token, will now get a 403.
- **Signed `where` links:** existing links that carry a raw SQL `where` without a signature now return a 400. If no `signing_secret` is set and the environment has no database or admin password, signing is disabled and these filters are always rejected. Set `signing_secret` explicitly. Changing the secret or the passwords invalidates previously generated links.
- Strict filter, sort and field validation may break existing custom filters and sorts. These include sorts that use expressions or related-table columns, and filters on non-database fields.
- A raw SQL `where` can no longer be supplied by a visitor, which is intentional.
- `IsFiltered()` now returns the request value directly, not a strict boolean, which could affect callers that expect a bool.
- The updated code assumes Silverstripe 5 and PHP 8 (`str_starts_with`, `::class` on an object).


To save time and speed up development, we do not maintain a change log.

Please see commit log on github for changes or contact Sunny Side Up for more information.
