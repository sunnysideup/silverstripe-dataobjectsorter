# Breaking changes: 5 -> main

Compared: `5` (0fc9f21) -> `main` (018be53), generated 2026-12-07.

## Summary

The `main` branch requires Silverstripe 6 (framework ^6.3.10, recipe-cms ^6.0) and changes error handling in the controllers from fatal `user_error` calls to thrown exceptions.

## Breaking changes

### PHP

- Error handling changed in `DataObjectSortBaseClass`, `DataObjectOneFieldUpdateController`, `DataObjectOneRecordUpdateController`: invalid class name, missing field, missing record, missing form fields and similar cases now throw `RuntimeException` instead of raising `user_error(..., E_USER_ERROR)`. Code or tests that relied on the old error handler behaviour must catch exceptions instead.
- `DataObjectOneFieldUpdateController`: the "you need to be logged in" case now throws `InvalidArgumentException` instead of `user_error`. Callers should expect an exception (HTTP 500 unless handled).
- `DataObjectSortBaseClass::SecureSingletonToBeUpdated()` now loads the record via `$className::get()->setUseCache(true)->first()` instead of `DataObject::get_one()`. The record returned may differ slightly (ordering/caching) (unconfirmed).
- Subclasses that override `init()`, `Link()` or `show()` should be checked for compatibility with the Silverstripe 6 parent signatures (these methods now carry `#[Override]`).

### Composer

- `silverstripe/recipe-cms` constraint changed from `^4 || ^5` to `^6.0`; `silverstripe/framework` `^6.3.10` was added. Sites on Silverstripe 4 or 5 cannot install this branch; upgrade to Silverstripe 6 first.
