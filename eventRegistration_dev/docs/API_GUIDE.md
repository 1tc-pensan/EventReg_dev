# API Használati Útmutató

## Gyors Áttekintés

Ez a dokumentáció egy **gyakorlati útmutató** az Event Registration API használatához. Tartalmazza az összes elérhető endpoint-ot, használati példákat és hibaüzeneteket.

---

## 🔐 Authentikáció

### Token Beszerzése

**Regisztráció után automatikus bejelentkezés:**
```bash
POST /api/register
Content-Type: application/json

{
  "name": "Kovács János",
  "email": "janos@example.com",
  "password": "jelszó123",
  "password_confirmation": "jelszó123",
  "phone": "+36301234567"
}
```

**Válasz:**
```json
{
  "message": "User created successfully",
  "user": {
    "id": 1,
    "name": "Kovács János",
    "email": "janos@example.com",
    "phone": "+36301234567"
  }
}
```

**Bejelentkezés:**
```bash
POST /api/login
Content-Type: application/json

{
  "email": "janos@example.com",
  "password": "jelszó123"
}
```

**Válasz:**
```json
{
  "message": "Login successful",
  "user": { ... },
  "access": {
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}
```

### Token Használata

Minden védett endpoint-nál a Header-ben küld el:

```bash
Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxx
```

---

## 👤 Felhasználói Műveletek

### Saját Profil Lekérése

```bash
GET /api/me
Authorization: Bearer {token}
```

**Válasz:**
```json
{
  "user": {
    "id": 1,
    "name": "Kovács János",
    "email": "janos@example.com",
    "phone": "+36301234567"
  },
  "stats": {
    "eventsCount": 3,
    "eventsPendingCount": 1
  }
}
```

### Profil Frissítése

```bash
PUT /api/me
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Kovács János",
  "phone": "+36309876543",
  "password": "újjelszó123",
  "password_confirmation": "újjelszó123"
}
```

**Válasz:**
```json
{
  "message": "Profile updated successfully",
  "user": { ... }
}
```

### Kijelentkezés

```bash
POST /api/logout
Authorization: Bearer {token}
```

**Válasz:**
```json
{
  "message": "Logout successful"
}
```

---

## 📅 Események

### Események Listázása

**User:** Csak saját eseményeket látja (ahol regisztrált)  
**Admin:** Az összes eseményt látja

```bash
GET /api/events
Authorization: Bearer {token}
```

**Válasz (User):**
```json
[
  {
    "id": 5,
    "title": "Laravel Meetup",
    "description": "Havi találkozó",
    "date": "2026-02-15T18:00:00.000000Z",
    "location": "Budapest",
    "max_attendees": 50,
    "pivot": {
      "status": "pending",
      "registered_at": "2026-01-15T10:30:00.000000Z"
    }
  }
]
```

**Válasz (Admin):**
```json
[
  {
    "id": 1,
    "title": "Összes esemény",
    "description": "...",
    "date": "2026-03-20T19:00:00.000000Z",
    "location": "Debrecen",
    "max_attendees": 100,
    "created_at": "...",
    "updated_at": "..."
  }
]
```

### Jövőbeli Események

```bash
GET /api/events/upcoming
Authorization: Bearer {token}
```

Csak azokat az eseményeket adja vissza, ahol `date >= ma`.

### Múltbeli Események

```bash
GET /api/events/past
Authorization: Bearer {token}
```

Csak azokat az eseményeket adja vissza, ahol `date < ma`.

### Események Szűrése

```bash
GET /api/events/filter?status=pending&date_from=2026-02-01&date_to=2026-02-28
Authorization: Bearer {token}
```

**Query Paraméterek:**
- `status` - Regisztrációs státusz (pending, approved, rejected)
- `date_from` - Kezdő dátum (Y-m-d H:i:s)
- `date_to` - Záró dátum (Y-m-d H:i:s)

**Megjegyzés:** User csak saját regisztrációit szűrheti, Admin mindent.

### Esemény Részletei

```bash
GET /api/events/{id}
Authorization: Bearer {token}
```

**Válasz:**
```json
{
  "id": 5,
  "title": "Laravel Meetup",
  "description": "Részletes leírás...",
  "date": "2026-02-15T18:00:00.000000Z",
  "location": "Budapest, Terem 1",
  "max_attendees": 50,
  "created_at": "...",
  "updated_at": "..."
}
```

### Esemény Létrehozása (AdminOnly)

```bash
POST /api/events
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "title": "Új Esemény",
  "description": "Leírás",
  "date": "2026-03-20 19:00:00",
  "location": "Szeged",
  "max_attendees": 80
}
```

**Validációs Szabályok:**
- `title` - kötelező, max 255 karakter
- `description` - opcionális, szöveg
- `date` - kötelező, dátum formátum, jövőbeli
- `location` - kötelező, max 255 karakter
- `max_attendees` - kötelező, legalább 1

**Válasz (201):**
```json
{
  "message": "Event created successfully",
  "event": { ... }
}
```

**Hiba (403):**
```json
{
  "message": "Admin access required"
}
```

### Esemény Módosítása (Admin Only)

```bash
PUT /api/events/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "title": "Módosított Cím",
  "max_attendees": 100
}
```

**Megjegyzés:** Minden mező opcionális, csak a megadottakat módosítja.

### Esemény Törlése (Admin Only)

```bash
DELETE /api/events/{id}
Authorization: Bearer {admin_token}
```

**Válasz:**
```json
{
  "message": "Event deleted successfully"
}
```

---

## 🎫 Regisztrációk

### Regisztráció Eseményre

```bash
POST /api/events/{eventId}/register
Authorization: Bearer {token}
```

**Működés:**
1. Ellenőrzi, hogy már regisztráltál-e
2. Létrehozza a regisztrációt `pending` státusszal
3. Rögzíti a regisztráció időpontját

**Válasz (200):**
```json
{
  "message": "Sikeres regisztráció"
}
```

**Hiba (400):**
```json
{
  "message": "Már regisztráltál erre az eseményre."
}
```

### Leiratkozás Eseményről

```bash
DELETE /api/events/{eventId}/unregister
Authorization: Bearer {token}
```

**Válasz (200):**
```json
{
  "message": "Regisztráció törölve"
}
```

**Hiba (404):**
```json
{
  "message": "Nincs regisztrációd erre az eseményre"
}
```

### Admin: Felhasználó Eltávolítása (Admin Only)

```bash
DELETE /api/events/{eventId}/users/{userId}
Authorization: Bearer {admin_token}
```

**Válasz (200):**
```json
{
  "message": "Felhasználó eltávolítva az eseményről"
}
```

**Hiba (403):**
```json
{
  "message": "Admin access required"
}
```

**Hiba (404):**
```json
{
  "message": "User not found in this event"
}
```

---

## 👥 Admin: Felhasználók Kezelése

### Összes Felhasználó Listázása (Admin Only)

```bash
GET /api/users
Authorization: Bearer {admin_token}
```

**Válasz:**
```json
[
  {
    "id": 1,
    "name": "Kovács János",
    "email": "janos@example.com",
    "phone": "+36301234567",
    "is_admin": false,
    "created_at": "2026-01-10T08:00:00.000000Z"
  },
  {
    "id": 2,
    "name": "Nagy Anna",
    "email": "anna@example.com",
    "phone": null,
    "is_admin": false,
    "created_at": "2026-01-11T10:30:00.000000Z"
  }
]
```

### Felhasználó Megtekintése (Admin Only)

```bash
GET /api/users/{id}
Authorization: Bearer {admin_token}
```

**Válasz:**
```json
{
  "id": 1,
  "name": "Kovács János",
  "email": "janos@example.com",
  "phone": "+36301234567",
  "is_admin": false,
  "events": [
    {
      "id": 5,
      "title": "Laravel Meetup",
      "pivot": {
        "status": "pending",
        "registered_at": "2026-01-15T10:30:00.000000Z"
      }
    }
  ]
}
```

### Felhasználó Létrehozása (Admin Only)

```bash
POST /api/users
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "Új Felhasználó",
  "email": "uj@example.com",
  "password": "jelszó123",
  "password_confirmation": "jelszó123",
  "phone": "+36301234567",
  "is_admin": false
}
```

**Validáció:**
- `name` - kötelező, max 255
- `email` - kötelező, email formátum, egyedi
- `password` - kötelező, min 8 karakter, megerősítés szükséges
- `phone` - opcionális, max 20
- `is_admin` - opcionális, boolean (default: false)

**Válasz (201):**
```json
{
  "message": "User created successfully",
  "user": { ... }
}
```

### Felhasználó Módosítása (Admin Only)

```bash
PUT /api/users/{id}
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "Módosított Név",
  "is_admin": true
}
```

**Megjegyzés:** Minden mező opcionális.

**Válasz:**
```json
{
  "message": "User updated successfully",
  "user": { ... }
}
```

### Felhasználó Törlése (Admin Only)

```bash
DELETE /api/users/{id}
Authorization: Bearer {admin_token}
```

**Biztonsági Funkció:** Admin nem törölheti saját magát.

**Válasz (200):**
```json
{
  "message": "User deleted successfully"
}
```

**Hiba (400):**
```json
{
  "message": "Cannot delete your own account"
}
```

---

## 📊 Státuszok

### Regisztrációs Státuszok

| Státusz | Jelentés | Ki állítja be |
|---------|----------|---------------|
| `pending` | Függőben | Automatikus (regisztrációkor) |
| `approved` | Jóváhagyva | Admin |
| `rejected` | Elutasítva | Admin |

### Státusz Módosítása (Admin Only)

**Megjegyzés:** Jelenleg nincs dedikált endpoint, de később hozzáadható:

```bash
PUT /api/registrations/{id}/status
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "status": "approved"
}
```

---

## ❌ Hibakezelés

### HTTP Státusz Kódok

| Kód | Jelentés | Mikor fordul elő |
|-----|----------|------------------|
| 200 | OK | Sikeres GET, PUT, DELETE |
| 201 | Created | Sikeres POST |
| 400 | Bad Request | Üzleti logika hiba (pl. duplikált regisztráció) |
| 401 | Unauthorized | Helytelen bejelentkezési adatok |
| 403 | Forbidden | Nincs jogosultság (nem admin) |
| 404 | Not Found | Az erőforrás nem található |
| 422 | Unprocessable Entity | Validációs hiba |

### Gyakori Hibaüzenetek

**Validációs Hiba:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email has already been taken."],
    "password": ["The password confirmation does not match."]
  }
}
```

**Admin Jogosultság Hiány:**
```json
{
  "message": "Admin access required"
}
```

**Duplikált Regisztráció:**
```json
{
  "message": "Már regisztráltál erre az eseményre."
}
```

**Nem Létező Erőforrás:**
```json
{
  "message": "Event not found"
}
```

---

## 🔧 Használati Példák

### 1. Teljes Regisztrációs Flow (User)

```bash
# 1. Regisztráció
POST /api/register
{
  "name": "Kiss Péter",
  "email": "peter@example.com",
  "password": "titok123",
  "password_confirmation": "titok123"
}

# 2. Bejelentkezés (ha már van fiók)
POST /api/login
{
  "email": "peter@example.com",
  "password": "titok123"
}
# -> Kapunk egy tokent

# 3. Események böngészése
GET /api/events/upcoming
Authorization: Bearer {token}

# 4. Regisztráció eseményre
POST /api/events/5/register
Authorization: Bearer {token}

# 5. Saját események ellenőrzése
GET /api/events
Authorization: Bearer {token}

# 6. Leiratkozás (ha meggondoltam magam)
DELETE /api/events/5/unregister
Authorization: Bearer {token}
```

### 2. Admin Flow

```bash
# 1. Admin bejelentkezés
POST /api/login
{
  "email": "admin@example.com",
  "password": "admin123"
}

# 2. Új esemény létrehozása
POST /api/events
Authorization: Bearer {admin_token}
{
  "title": "Laravel Workshop",
  "description": "Gyakorlati workshop",
  "date": "2026-03-15 10:00:00",
  "location": "Budapest, IT Center",
  "max_attendees": 30
}

# 3. Összes esemény megtekintése
GET /api/events
Authorization: Bearer {admin_token}

# 4. Felhasználók listázása
GET /api/users
Authorization: Bearer {admin_token}

# 5. Esemény módosítása
PUT /api/events/10
Authorization: Bearer {admin_token}
{
  "max_attendees": 50
}

# 6. Felhasználó eltávolítása eseményről
DELETE /api/events/10/users/5
Authorization: Bearer {admin_token}
```

---

## 🎯 Best Practice-ek

### 1. Token Tárolás Frontend-en
```javascript
// LocalStorage
localStorage.setItem('token', response.access.token);

// Használat
const token = localStorage.getItem('token');
fetch('/api/events', {
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
});
```

### 2. Hibakezelés
```javascript
fetch('/api/events/5/register', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
})
.then(response => {
  if (!response.ok) {
    return response.json().then(err => {
      throw new Error(err.message);
    });
  }
  return response.json();
})
.then(data => {
  console.log('Sikeres regisztráció:', data);
})
.catch(error => {
  console.error('Hiba:', error.message);
  alert(error.message);
});
```

### 3. Dátum Formázás
```javascript
// Backend-nek Y-m-d H:i:s formátumot küldj
const date = new Date('2026-03-15T10:00:00');
const formatted = date.toISOString().slice(0, 19).replace('T', ' ');
// "2026-03-15 10:00:00"
```

### 4. Admin Ellenőrzés Frontend-en
```javascript
// Login után tárold el
const userData = response.user;
if (userData.is_admin) {
  // Mutass admin funkciókat
  showAdminPanel();
} else {
  // Normál user felület
  showUserPanel();
}
```

---

## 📝 Megjegyzések és Különbségek

### Controller Működési Logika

**EventController:**
- **User:** Csak saját eseményeit látja (ahol regisztrált)
- **Admin:** Minden eseményt lát
- `checkAdmin()` helper dönti el a láthatóságot

**UserController:**
- `me()` - Saját profil + statisztikák (események száma, pending státuszú események)
- `updateMe()` - Email is módosítható (unique validációval)
- Admin CRUD minden felhasználón

**RegistrationController:**
- Pivot tábla használat (many-to-many)
- Soft delete a regisztráció törlésekor
- Admin moderációs lehetőség

### Fontos Tudnivalók

1. **Pivot Mezők:** A registrations tábla pivot mező: `status`, `registered_at`
2. **Soft Delete:** A törlések nem fizikailag történnek
3. **Admin Check:** Minden controller-ben van `checkAdmin()` helper
4. **Dátum Formátum:** Backend: `Y-m-d H:i:s`, Frontend: ISO 8601
5. **Password:** Min 8 karakter, megerősítés szükséges

---

## 🚀 Quick Start - Curl Példák

### Regisztráció és Login
```bash
# Regisztráció
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","email":"test@test.com","password":"password123","password_confirmation":"password123"}'

# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@test.com","password":"password123"}'
```

### Események
```bash
# Jövőbeli események
curl -X GET http://localhost:8000/api/events/upcoming \
  -H "Authorization: Bearer YOUR_TOKEN"

# Regisztráció eseményre
curl -X POST http://localhost:8000/api/events/5/register \
  -H "Authorization: Bearer YOUR_TOKEN"

# Leiratkozás
curl -X DELETE http://localhost:8000/api/events/5/unregister \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Admin Műveletek
```bash
# Esemény létrehozása
curl -X POST http://localhost:8000/api/events \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title":"New Event","date":"2026-03-20 19:00:00","location":"Budapest","max_attendees":50}'

# Felhasználók listázása
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer ADMIN_TOKEN"
```

---

**Dokumentáció verzió:** 2.0  
**Utolsó frissítés:** 2026. január 15.  
**Státusz:** Használatra kész  
**API Base URL:** `http://localhost:8000/api`
