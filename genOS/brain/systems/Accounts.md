# Accounts

## Purpose
Sign-up, sign-in, profile changes, preferences and account deletion.

## Status
`active`

## Responsibilities
- Session-based authentication
- Profile, password and temperature unit changes
- Limiting repeated sign-in and sign-up attempts
- Loading the signed-in user through the repository on every request

## Dependencies
- [[CloudPersistence]]
- [[ServerlessRuntime]]

## Runtime References
- `clim8bit-backend/app/Http/Controllers/AuthController.php`
- `clim8bit-backend/app/Http/Controllers/ProfileController.php`
- `clim8bit-backend/app/Http/Controllers/UserPreferenceController.php`
- `clim8bit-backend/app/Auth/`
- `clim8bit-backend/tests/Feature/AccountTest.php`

## Invariants
- Changing the email or password, or deleting the account, requires the current password (inferred from code; confirm)
- Deleting an account also deletes its favorites and recent searches (inferred from code; confirm)

## Notes
- The page gets the signed-in user from the server session, not from browser storage.
- Known limit: another Vercel instance may keep an existing session alive until it expires after a password change or deletion elsewhere.

## Future Changes
- None known.
