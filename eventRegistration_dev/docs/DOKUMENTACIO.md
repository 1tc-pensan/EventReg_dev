# Esemény Regisztrációs Rendszer - Dokumentáció

## Projekt Áttekintés

**Projekt neve:** Event Registration System (Esemény Regisztrációs Rendszer)  
**Típus:** REST API Backend  
**Framework:** Laravel 11  
**Verzió:** Fejlesztési fázis  
**Utolsó frissítés:** 2026. január 15.

---

## Tartalomjegyzék

1. [Bevezetés](#bevezetés)
2. [Technológiai Stack](#technológiai-stack)
3. [Adatbázis Struktúra](#adatbázis-struktúra)
4. [Modellek](#modellek)
5. [API Végpontok](#api-végpontok)
6. [Jelenlegi Fejlesztési Állapot](#jelenlegi-fejlesztési-állapot)
7. [Telepítés és Konfiguráció](#telepítés-és-konfiguráció)
8. [Tesztelés](#tesztelés)
9. [Következő Lépések](#következő-lépések)

---

## Bevezetés

Ez a rendszer egy eseménykezelő és regisztrációs platform backendje, amely lehetővé teszi:
- Felhasználók regisztrációját és autentikációját
- Események létrehozását, szerkesztését és törlését (admin jogosultsággal)
- Felhasználók jelentkezését eseményekre
- Regisztrációk kezelését és státuszok nyomon követését

---

## Technológiai Stack

### Backend Framework
- **Laravel 11.x** - PHP web application framework
- **PHP 8.2+** - Programozási nyelv

### Authentikáció
- **Laravel Sanctum** - Token-alapú API authentikáció

### Adatbázis
- **MySQL** (XAMPP környezet)
- **Eloquent ORM** - Adatbázis kezelés

### Fejlesztői Eszközök
- **Composer** - PHP dependency manager
- **Artisan** - Laravel CLI
- **PHPUnit** - Tesztelési framework
- **Faker** - Teszt adatok generálása

### Additional Packages
- **Guzzle** - HTTP client
- **Monolog** - Logging
- **Carbon** - Dátum/idő kezelés

---

## Adatbázis Struktúra

### 1. Users (Felhasználók)
```sql
- id (bigint, primary key)
- name (varchar 255)
- email (varchar 255, unique)
- phone (varchar 20, nullable)
- password (varchar 255)
- is_admin (boolean, default: false)
- email_verified_at (timestamp, nullable)
- remember_token (varchar 100, nullable)
- created_at (timestamp)
- updated_at (timestamp)
- soft_deletes
```

**Cél:** Felhasználói adatok tárolása, authentikáció és jogosultságkezelés.

### 2. Events (Események)
```sql
- id (bigint, primary key)
- title (varchar 255)
- description (text, nullable)
- date (datetime)
- location (varchar 255)
- max_attendees (integer)
- created_at (timestamp)
- updated_at (timestamp)
- deleted_at (timestamp, nullable) - soft delete
```

**Cél:** Események tárolása minden részletével.

### 3. Registrations (Regisztrációk)
```sql
- id (bigint, primary key)
- user_id (foreign key -> users.id, cascade delete)
- event_id (foreign key -> events.id, cascade delete)
- status (enum: 'függőben', 'elfogadva', 'elutasítva', default: 'függőben')
- registered_at (timestamp)
- created_at (timestamp)
- updated_at (timestamp)
- deleted_at (timestamp, nullable) - soft delete
- UNIQUE constraint (user_id, event_id)
```

**Cél:** Felhasználók és események közötti kapcsolat, regisztrációs státusz követése.

### 4. Personal Access Tokens (Sanctum)
```sql
- id (bigint, primary key)
- tokenable_type (varchar 255)
- tokenable_id (bigint)
- name (varchar 255)
- token (varchar 64, unique)
- abilities (text, nullable)
- last_used_at (timestamp, nullable)
- expires_at (timestamp, nullable)
- created_at (timestamp)
- updated_at (timestamp)
```

**Cél:** API token-ek kezelése Sanctum authentikációhoz.

---

## Modellek

### User Model
**Fájl:** `app/Models/User.php`

**Kapcsolatok:**
- `hasMany(Registration)` - Egy felhasználó több regisztrációval rendelkezhet
- `belongsToMany(Event)` through registrations - Egy felhasználó több eseményen is részt vehet

**Fillable mezők:** name, email, password, phone, is_admin

**Soft Delete:** Igen

---

### Event Model
**Fájl:** `app/Models/Event.php`

**Kapcsolatok:**
- `hasMany(Registration)` - Egy eseményhez több regisztráció tartozhat
- `belongsToMany(User)` through registrations - Egy eseményen több felhasználó részt vehet

**Fillable mezők:** title, date, location, description, max_attendees

**Castok:**
- `date` -> datetime

**Soft Delete:** Igen

---

### Registration Model
**Fájl:** `app/Models/Registration.php`

**Kapcsolatok:**
- `belongsTo(User)` - Minden regisztráció egy felhasználóhoz tartozik
- `belongsTo(Event)` - Minden regisztráció egy eseményhez tartozik

**Fillable mezők:** user_id, event_id, status, registered_at

**Soft Delete:** Igen

---

## API Végpontok

### Authentikáció (Nyilvános)

#### POST /api/register
Új felhasználó regisztrációja.

**Request body:**
```json
{
  "name": "string (required, max 255)",
  "email": "string (required, email, unique)",
  "password": "string (required, min 6, confirmed)",
  "password_confirmation": "string (required)",
  "phone": "string (optional, max 20)"
}
```

**Response (201):**
```json
{
  "message": "User created successfully",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+36301234567"
  }
}
```

---

#### POST /api/login
Felhasználó bejelentkezése.

**Request body:**
```json
{
  "email": "string (required, email)",
  "password": "string (required)"
}
```

**Response (200):**
```json
{
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+36301234567",
    "is_admin": false
  },
  "access": {
    "token": "1|xxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}
```

**Response (401):**
```json
{
  "message": "Invalid email or password"
}
```

---

#### GET /api/ping
API működési teszt.

**Response (200):**
```json
{
  "message": "API működik"
}
```

---

### Védett Végpontok (Sanctum Authentikáció)

**Header szükséges minden kéréshez:**
```
Authorization: Bearer {token}
```

---

### Felhasználói Profil

#### GET /api/me
Bejelentkezett felhasználó adatainak lekérése.

**Response (200):**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+36301234567",
  "is_admin": false
}
```

---

#### PUT /api/me
Saját profil módosítása.

**Request body:**
```json
{
  "name": "string (optional)",
  "phone": "string (optional)",
  "password": "string (optional, min 6, confirmed)"
}
```

**Státusz:** Jelenleg nincs implementálva (UserController.updateMe)

---

#### POST /api/logout
Kijelentkezés (aktuális token törlése).

**Response (200):**
```json
{
  "message": "Logout successful"
}
```

---

### Események

#### GET /api/events
Az összes esemény listázása.

**Státusz:** Nincs implementálva (EventController.index)

---

#### GET /api/events/upcoming
Jövőbeli események listázása.

**Státusz:** Nincs implementálva (EventController.upcoming)

---

#### GET /api/events/past
Múltbeli események listázása.

**Státusz:** Nincs implementálva (EventController.past)

---

#### GET /api/events/filter
Események szűrése.

**Státusz:** Nincs implementálva (EventController.filter)

---

#### POST /api/events (Admin csak)
Új esemény létrehozása.

**Request body:**
```json
{
  "title": "string (required)",
  "description": "string (optional)",
  "date": "datetime (required)",
  "location": "string (required)",
  "max_attendees": "integer (required)"
}
```

**Státusz:** Nincs implementálva (EventController.store)

---

#### PUT /api/events/{id} (Admin csak)
Esemény módosítása.

**Státusz:** Nincs implementálva (EventController.update)

---

#### DELETE /api/events/{id} (Admin csak)
Esemény törlése (soft delete).

**Státusz:** Nincs implementálva (EventController.destroy)

---

### Regisztrációk

#### POST /api/events/{event}/register
Felhasználó jelentkezése egy eseményre.

**Státusz:** Nincs implementálva (RegistrationController.register)

**Várható válasz:**
```json
{
  "message": "Successfully registered for event",
  "registration": {
    "id": 1,
    "event_id": 5,
    "user_id": 2,
    "status": "függőben",
    "registered_at": "2026-01-15T10:30:00Z"
  }
}
```

---

#### DELETE /api/events/{event}/unregister
Felhasználó leiratkozása egy eseményről.

**Státusz:** Nincs implementálva (RegistrationController.unregister)

---

#### DELETE /api/events/{event}/users/{user} (Admin csak)
Admin által felhasználó eltávolítása eseményről.

**Státusz:** Nincs implementálva (RegistrationController.adminRemoveUser)

---

### Felhasználók Kezelése

#### GET /api/users
Összes felhasználó listázása.

**Státusz:** Nincs implementálva (UserController.index)

---

#### GET /api/users/{id}
Egy felhasználó adatainak lekérése.

**Státusz:** Nincs implementálva (UserController.show)

---

#### POST /api/users
Új felhasználó létrehozása.

**Státusz:** Nincs implementálva (UserController.store)

---

#### PUT /api/users/{id}
Felhasználó adatainak módosítása.

**Státusz:** Nincs implementálva (UserController.update)

---

#### DELETE /api/users/{id}
Felhasználó törlése.

**Státusz:** Nincs implementálva (UserController.destroy)

---

## Jelenlegi Fejlesztési Állapot

### ✅ Elkészült Komponensek

1. **Projekt Alapok**
   - Laravel 11 telepítés
   - XAMPP környezet konfiguráció
   - Laravel Sanctum telepítés és konfiguráció
   - .env fájl beállítása

2. **Adatbázis**
   - Migrációk elkészítve (users, events, registrations, personal_access_tokens)
   - Model osztályok létrehozva és kapcsolatok definiálva
   - Factory-k elkészítve (UserFactory, EventFactory, RegistrationFactory)
   - Seeder-ek elkészítve (DatabaseSeeder, UserSeeder, EventSeeder, RegistrationSeeder)
   - Soft delete implementálva

3. **Authentikáció**
   - Regisztráció (POST /api/register) ✅ Működik
   - Bejelentkezés (POST /api/login) ✅ Működik
   - Kijelentkezés (POST /api/logout) ✅ Működik
   - Token-alapú védelem Sanctum-mal ✅ Működik

4. **API Routing**
   - routes/api.php konfiguráció elkészült
   - Publikus és védett útvonalak elkülönítve
   - Middleware védelemmel (auth:sanctum)

5. **Controllerek Váz**
   - AuthController - Teljes implementáció ✅
   - EventController - Váz létrehozva, metódusok üresek
   - RegistrationController - Váz létrehozva, metódusok üresek
   - UserController - Váz létrehozva, metódusok üresek

---

### ⚠️ Folyamatban / Nincs Implementálva

1. **EventController metódusok:**
   - [ ] index() - Események listázása
   - [ ] upcoming() - Jövőbeli események
   - [ ] past() - Múltbeli események
   - [ ] filter() - Események szűrése
   - [ ] store() - Esemény létrehozása (admin)
   - [ ] update() - Esemény módosítása (admin)
   - [ ] destroy() - Esemény törlése (admin)

2. **RegistrationController metódusok:**
   - [ ] register() - Jelentkezés eseményre
   - [ ] unregister() - Leiratkozás eseményről
   - [ ] adminRemoveUser() - Admin általi felhasználó eltávolítása

3. **UserController metódusok:**
   - [ ] me() - Saját profil lekérése
   - [ ] updateMe() - Saját profil módosítása
   - [ ] index() - Felhasználók listázása
   - [ ] show() - Felhasználó megtekintése
   - [ ] store() - Felhasználó létrehozása
   - [ ] update() - Felhasználó módosítása
   - [ ] destroy() - Felhasználó törlése

4. **Jogosultságkezelés:**
   - [ ] Admin middleware / policy
   - [ ] Csak admin hozhat létre/módosíthat/törölhet eseményeket
   - [ ] User csak saját regisztrációit kezelheti

5. **Validációk:**
   - [ ] Event validáció (max_attendees ellenőrzés)
   - [ ] Registration validáció (kapacitás ellenőrzés, duplikált regisztráció)
   - [ ] Dátum validáció (múltbeli események)

6. **Üzleti Logika:**
   - [ ] Max résztvevők számának ellenőrzése
   - [ ] Email értesítések
   - [ ] Státusz kezelés (függőben, elfogadva, elutasítva)

7. **Tesztelés:**
   - [ ] Feature tesztek
   - [ ] Unit tesztek
   - [ ] API endpoint tesztek

---

## Telepítés és Konfiguráció

### 1. Előfeltételek
- XAMPP (PHP 8.2+, MySQL)
- Composer
- Git

### 2. Projekt Klónozása
```bash
git clone <repository-url>
cd eventRegistration_dev
```

### 3. Függőségek Telepítése
```bash
composer install
npm install
```

### 4. Környezeti Változók
Másolja át a `.env.example` fájlt `.env` névre:
```bash
cp .env.example .env
```

Konfigurálja az adatbázis kapcsolatot:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_registration
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Alkalmazás Kulcs Generálása
```bash
php artisan key:generate
```

### 6. Adatbázis Előkészítés
```bash
# XAMPP MySQL indítása után
php artisan migrate
php artisan db:seed
```

### 7. Szerver Indítása
```bash
php artisan serve
```

Az API elérhető: `http://localhost:8000/api`

---

## Tesztelés

### Manuális API Tesztelés

**1. Teszt a ping endpointtal:**
```bash
curl http://localhost:8000/api/ping
```

**2. Regisztráció:**
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+36301234567"
  }'
```

**3. Bejelentkezés:**
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'
```

**4. Token használata:**
```bash
curl http://localhost:8000/api/me \
  -H "Authorization: Bearer {your_token_here}"
```

### Automatizált Tesztek
```bash
php artisan test
```

**Megjegyzés:** A tesztek jelenleg üresek (ExampleTest.php fájlok).

---

## Következő Lépések

### Prioritás 1 - Alapvető Funkciók
1. **EventController implementáció:**
   - index, upcoming, past metódusok
   - CRUD műveletek admin jogosultsággal

2. **RegistrationController implementáció:**
   - Felhasználó regisztrációja eseményre
   - Kapacitás ellenőrzés
   - Duplikáció ellenőrzés

3. **UserController implementáció:**
   - me() és updateMe() metódusok
   - Felhasználói CRUD

### Prioritás 2 - Jogosultságkezelés
1. Admin middleware/policy létrehozása
2. Jogosultságok ellenőrzése minden védett endpoint-on
3. User csak saját adatait módosíthatja szabály

### Prioritás 3 - Üzleti Logika
1. Max résztvevő szám ellenőrzés
2. Státusz kezelés (függőben, elfogadva, elutasítva)
3. Email értesítések (új regisztráció, státusz változás)
4. Múltbeli események kezelése

### Prioritás 4 - Tesztelés és Dokumentáció
1. Feature tesztek írása
2. Unit tesztek írása
3. API dokumentáció (Swagger/OpenAPI)
4. Postman kollekció

### Prioritás 5 - Frontend Integráció
1. CORS konfiguráció
2. Frontend fejlesztés (opcionális)
3. WebSocket support (valós idejű frissítések)

---

## Fejlesztői Megjegyzések

### Adatbázis Egyedi Tulajdonságok
- **Soft Delete:** Minden fő táblán (users, events, registrations)
- **Unique Constraint:** user_id + event_id a registrations táblában
- **Cascade Delete:** Registration törlődik, ha user vagy event törlődik
- **Status Enum:** Magyar nyelvű értékek (függőben, elfogadva, elutasítva)

### Biztonsági Megfontolások
- Jelszavak hash-elve (bcrypt)
- Token-alapú authentikáció (Sanctum)
- CSRF védelem
- SQL injection védelem (Eloquent ORM)
- Validáció minden input-on

### Performance Optimalizáció
- Eloquent kapcsolatok eager loading-ja szükséges (N+1 probléma elkerülése)
- Indexek az adatbázisban (user_id, event_id, email)
- Cache használata jövőbeli fejlesztésekben

---

## Kapcsolat és Támogatás

**Projekt:** Event Registration System  
**Fejlesztő:** [Név]  
**Email:** [email]  
**Repository:** [URL]

---

**Utolsó frissítés:** 2026. január 15.  
**Verzió:** 0.1.0-dev  
**Státusz:** Fejlesztés alatt
