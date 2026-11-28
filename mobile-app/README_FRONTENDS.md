# LibraTrack frontend clients

The PHP/MySQL application remains the backend. Two independent clients now live beside it:

- `web-app`: React + TypeScript + Vite
- `mobile-app`: React Native + Expo + TypeScript

## API

The shared starter API is available at:

`http://localhost/Library_system/api/index.php?action=books`

It currently exposes the catalog endpoint and a health endpoint:

`http://localhost/Library_system/api/index.php?action=health`

Start Apache and MySQL in XAMPP before running either client. The API enables CORS for local development.

## Web app

From `web-app`:

```powershell
npm install
npm run dev
```

Copy `.env.example` to `.env` if the backend URL differs from the default.

## Expo app

From `mobile-app`:

```powershell
npm install
npx expo start
```

The starter uses `10.0.2.2` for an Android emulator to reach the host machine. For a physical phone, replace `API_URL` in `App.tsx` with the computer's LAN IP, for example `http://192.168.1.20/Library_system/api/index.php`.

## Next slices

Authentication, member dashboard, borrow/reserve actions, returns, and librarian/admin screens can be added to the same API without changing the client project structure.
