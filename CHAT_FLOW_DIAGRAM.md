# 📱 Chat Kontak - Visual Flow Diagram

## Database Relationships

```
┌─────────────────────────────────────────────────────────────────┐
│                    SISTEM CHAT AUTO-GENERATE                     │
└─────────────────────────────────────────────────────────────────┘

1️⃣  USER (SEKRETARIS) ROLE
    ├─ Punya: user_kelas (user_id) → kelas (id)
    ├─ Target Chat:
    │  ├─ Semua WALIKELAS di kelas yang dipilih
    │  │  Query: user_kelas → kelas → walikelas
    │  │  [User-1] → [Kelas-1] → [Walikelas-1]
    │  │
    │  └─ Semua GURU PIKET (static, always available)
    │     Query: SELECT * FROM piket
    │     [Piket-1], [Piket-2], ...
    │
    └─ Result: Kontrol [Wali-1, Wali-2, Piket-1, Piket-2, ...]

2️⃣  WALIKELAS ROLE
    ├─ Punya: walikelas (id) → kelas (id)
    ├─ Target Chat:
    │  ├─ Semua USER di kelas yang sama
    │  │  Query: walikelas → kelas → user_kelas → user
    │  │  [Wali-1] → [Kelas-1] → [User-1, User-2, User-3]
    │  │
    │  └─ Semua GURU PIKET (static, always available)
    │     Query: SELECT * FROM piket
    │     [Piket-1], [Piket-2], ...
    │
    └─ Result: Kontak [User-1, User-2, User-3, Piket-1, Piket-2, ...]

3️⃣  GURU PIKET ROLE
    ├─ Target Chat:
    │  └─ Semua USER (SEKRETARIS)
    │     Query: SELECT * FROM user
    │     [User-1], [User-2], [User-3], ...
    │
    └─ Result: Kontak [User-1, User-2, User-3, ...]
```

## Data Flow

```
┌──────────────────┐
│  Browser Request │
│  fetch_kontak.php│
└────────┬─────────┘
         │
         ↓
┌────────────────────────────┐
│  Check: $_SESSION['user']  │
│  role = ? (user/wali/piket)│
│  id = ?                    │
└────────┬───────────────────┘
         │
         ↓
    ┌────────────────┐
    │ IF role='user' │
    └────────┬───────┘
             │
    ┌────────┴──────────────────┐
    │                           │
    ↓                           ↓
┌──────────────────┐  ┌──────────────────┐
│ Query Walikelas  │  │ Query All Piket  │
│ dari kelas user  │  │                  │
└────────┬─────────┘  └────────┬─────────┘
         │                     │
         └──────────┬──────────┘
                    ↓
         ┌──────────────────────┐
         │ Merge 2 hasil query  │
         │ → $contacts array    │
         └──────────┬───────────┘
                    │
                    ↓
         ┌──────────────────────┐
         │ Enrich: For each     │
         │ kontak, check:       │
         │ - Ada percakapan?    │
         │ - Preview message?   │
         │ - Unread count?      │
         └──────────┬───────────┘
                    │
                    ↓
         ┌──────────────────────┐
         │ Sort by waktu_update │
         │ DESC (recent first)  │
         └──────────┬───────────┘
                    │
                    ↓
         ┌──────────────────────┐
         │ return JSON:         │
         │ {                    │
         │   success: true,     │
         │   contacts: [...]    │
         │ }                    │
         └──────────┬───────────┘
                    │
                    ↓
         ┌──────────────────────┐
         │ Frontend receives    │
         │ & renders kontak list│
         └──────────────────────┘
```

## Sample Database State

```
USER TABLE
┌─────────┬────────────┐
| id_user | nama       |
├─────────┼────────────┤
| 1       | Ani        |
| 2       | Budi       |
| 3       | Citra      |
└─────────┴────────────┘

USER_KELAS TABLE
┌─────────┬──────────┐
| id_user | id_kelas |
├─────────┼──────────┤
| 1       | 1        │ ← Ani mengelola Kelas 1
| 2       | 1        │ ← Budi mengelola Kelas 1
| 3       | 2        │ ← Citra mengelola Kelas 2
└─────────┴──────────┘

WALIKELAS TABLE
┌──────────────┬──────────┬─────────────────┐
| id_walikelas | id_kelas | nama_walikelas  |
├──────────────┼──────────┼─────────────────┤
| 1            | 1        | Bu Rina (XI RPL)│
| 2            | 2        | Pak Dedi (X IPA)│
└──────────────┴──────────┴─────────────────┘

PIKET TABLE
┌──────────┬─────────────┐
| id_piket | nama_piket  |
├──────────┼─────────────┤
| 1        | Pak Budi    |
| 2        | Ibu Siti    |
└──────────┴─────────────┘

KELAS TABLE
┌──────────┬──────────┐
| id_kelas | kelas    |
├──────────┼──────────┤
| 1        | XI RPL   │
| 2        | X IPA    │
└──────────┴──────────┘
```

## Contoh Kontak Generate

**Skenario: Ani (user-1) membuka chat**

```
1. Fetch kontak untuk user-1:

Query Walikelas:
  SELECT walikelas dari kelas yang user-1 kelola (kelas 1)
  → Result: Bu Rina (id=1)

Query Piket:
  SELECT * FROM piket
  → Result: Pak Budi (id=1), Ibu Siti (id=2)

2. Merge hasil:
  contacts = [
    {role_id: "walikelas-1", name: "Bu Rina", ...},
    {role_id: "piket-1", name: "Pak Budi", ...},
    {role_id: "piket-2", name: "Ibu Siti", ...}
  ]

3. Enrich dengan percakapan (jika ada):
  - Cek percakapan antara user-1 dan walikelas-1
  - Cek percakapan antara user-1 dan piket-1
  - Cek percakapan antara user-1 dan piket-2
  
  Misal ada percakapan dengan Bu Rina:
  {
    role_id: "walikelas-1",
    name: "Bu Rina",
    preview: "Anda: Assalamu'alaikum...",
    unread_count: 3,
    waktu_update: "2025-12-09 14:30:00"
  }

4. Sort by waktu_update DESC:
  [Bu Rina (dengan percakapan), Pak Budi, Ibu Siti]
```

## Kapan Kontak Muncul di List?

✅ **SEMUA Kontak yang ter-generate SELALU muncul**, termasuk:
- Yang belum ada percakapan (preview = "", unread_count = 0)
- Yang sudah ada percakapan (dengan preview & unread_count)

🔄 **Urutan**:
1. Kontak dengan percakapan (sorted by waktu_update DESC)
2. Kontak baru tanpa percakapan (di bawah)

---

**Key Point**: Tidak perlu ada percakapan untuk kontak muncul!
Cukup ada relasi database (user_kelas, walikelas, piket) maka kontak langsung tersedia.
