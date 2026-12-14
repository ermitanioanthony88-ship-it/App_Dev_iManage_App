# iManage mobile app

Flutter client for the iManage hotel room management API.

## Configure the API URL

The default URL works with the Android emulator and a local PHP server. To use
a physical device or another server, pass its reachable address at build/run
time, keeping the application path:

```sh
flutter run --dart-define=API_BASE_URL=http://<server-host>/hotel-room-manager/public
```

The phone and server must be able to reach each other, and Apache must be
reachable through the server's firewall. The Android manifest allows cleartext
traffic for local HTTP development; use HTTPS and remove that allowance for
production.

## Run

From this directory:

```sh
flutter pub get
flutter run
```

The app posts `login` and `password` to `/api/auth/login`, stores the returned
Bearer token in Android secure storage, and uses it for authenticated API
requests. Each registration creates a separate property and its Admin account.
The app keeps one active session on the device; sign out before another account
uses the app. Both the web app and Flutter app use the same PHP API and database.

After importing the database dump, apply `database/migrations/002_api_tokens.sql`
if the database does not already have API tokens, then apply
`database/migrations/003_property_scoped_guests.sql` once to an existing
database. The full SQL dump already includes both API tokens and property-scoped
guests.

The dashboard and navigation drawer retain the current iManage layout. Room,
room type, bed/unit, building/floor, guest, reservation, housekeeping, and
maintenance lists support add, edit, and delete actions. Reservations also
support cancellation, check-in, and check-out. Pull down on a list to refresh.
