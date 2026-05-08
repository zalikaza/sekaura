# Chat - Auto Generate Kontak dari Database Relasi

## 📋 Ringkasan Perubahan

Sistem kontak chat telah diubah dari **menunggu percakapan pertama** menjadi **auto-generate dari relasi database**. Sekarang saat user membuka obrolan.php, kontak-kontak sudah langsung tersedia berdasarkan struktur organisasi, tanpa perlu ada pesan dulu.

## 🔄 Logika Generate Kontak per Role

### 1. **User (Sekretaris)** dapat chat dengan:
- ✅ **Semua Wali Kelas** dari kelas yang user kelola
  - Query: `user_kelas` → `kelas` → `walikelas`
  - Kondisi: Ambil wali kelas yang mengajar kelas yang user miliki di user_kelas

- ✅ **Semua Guru Piket**
  - Query: Ambil semua record dari tabel `piket`
  - Kondisi: Guru piket selalu terhubung dengan semua sekretaris

### 2. **Wali Kelas** dapat chat dengan:
- ✅ **Semua User (Sekretaris)** di kelas yang sama
  - Query: `walikelas` → `kelas` → `user_kelas` → `user`
  - Kondisi: Ambil semua sekretaris yang terdaftar di kelas yang sama

- ✅ **Semua Guru Piket**
  - Query: Ambil semua record dari tabel `piket`
  - Kondisi: Guru piket selalu terhubung dengan semua wali kelas

### 3. **Guru Piket** dapat chat dengan:
- ✅ **Semua User (Sekretaris)**
  - Query: Ambil semua record dari tabel `user`
  - Kondisi: Guru piket terhubung dengan semua sekretaris

## 📊 Database Tables Used

```
user
├── id_user (PK)
├── nama
└── [other fields]

user_kelas
├── id_user (FK)
└── id_kelas (FK)

walikelas
├── id_walikelas (PK)
├── id_kelas (FK)
└── nama_walikelas

piket
├── id_piket (PK)
└── nama_piket

kelas
├── id_kelas (PK)
└── [other fields]

percakapan (optional, for enrichment)
├── id_percakapan (PK)
├── id_pengguna_a
├── id_pengguna_b
├── id_pesan_terakhir
└── waktu_update

pesan (optional, for preview & unread)
├── id_pesan (PK)
├── id_pengirim
├── id_penerima
├── isi_pesan
├── waktu_kirim
└── sudah_dibaca
```

## 🎯 Fitur - Kontak

### Setiap Kontak Memiliki:
- **contact_role_id**: Format "role-id" (e.g., "walikelas-1", "user-5")
- **contact_name**: Nama pengguna (dari tabel yang sesuai)
- **contact_role**: Tipe role (Sekretaris, Wali Kelas, Guru Piket)
- **preview**: Preview pesan terakhir (jika ada percakapan)
- **unread_count**: Jumlah pesan belum dibaca (jika ada percakapan)
- **waktu_update**: Waktu update percakapan terakhir

### Enrichment dari Percakapan
Jika kontak sudah pernah chat (ada di tabel `percakapan`):
- ✅ Tampilkan preview pesan terakhir
- ✅ Tampilkan unread count
- ✅ Urutkan berdasarkan waktu update terbaru

Jika belum pernah chat:
- ⭕ Preview kosong
- ⭕ Unread count = 0
- ⭕ Muncul di akhir list (waktu_update = null)

## 📝 Contoh Response JSON

```json
{
  "success": true,
  "contacts": [
    {
      "contact_role_id": "walikelas-1",
      "contact_name": "Bu Rina",
      "contact_role": "Wali Kelas",
      "preview": "Anda: Assalamualaikum...",
      "unread_count": 3,
      "waktu_update": "2025-12-09 14:30:00"
    },
    {
      "contact_role_id": "piket-2",
      "contact_name": "Pak Budi",
      "contact_role": "Guru Piket",
      "preview": "Siapa sajakah yang...",
      "unread_count": 0,
      "waktu_update": "2025-12-08 10:15:00"
    },
    {
      "contact_role_id": "walikelas-3",
      "contact_name": "Ibu Maya",
      "contact_role": "Wali Kelas",
      "preview": "",
      "unread_count": 0,
      "waktu_update": null
    }
  ]
}
```

## 🚀 Keuntungan Sistem Baru

1. **✅ Kontak Otomatis** - Tidak perlu setup manual atau menunggu pesan pertama
2. **✅ Relevan** - Hanya menampilkan kontak yang sesuai dengan role & struktur organisasi
3. **✅ Up-to-date** - Preview & unread tetap sinkron dengan percakapan aktual
4. **✅ Fleksibel** - Mudah menambah/menghapus kontak hanya dengan mengubah relasi database
5. **✅ Scalable** - Bekerja untuk unlimited jumlah kontak berdasarkan struktur

## 🔧 Implementasi Detail

**File**: `fetch_kontak.php`

**Proses**:
1. Ambil role & ID login user dari `$_SESSION['user']`
2. Buat role_id format: `"{role}-{id}"`
3. **Generate kontak awal** berdasarkan role:
   - Query ke user, walikelas, piket sesuai logic per role
   - Simpan ke array `$contacts[]`
4. **Enrich dengan percakapan** (jika ada):
   - Query `percakapan` table untuk user login
   - Match dengan kontak yang sudah ada
   - Update preview, unread_count, waktu_update
5. **Sort** berdasarkan waktu_update DESC (recent first)
6. **Return JSON** dengan struktur standardized

## 📌 Notes

- Role ID menggunakan format `"{role}-{id}"` untuk identifikasi unik across tables
- Sorting: Recent conversations (dengan waktu_update) di atas, kontak baru (belum chat) di bawah
- Database fallback built-in: Jika DB error, endpoint return error JSON
- UTF-8 safe: Semua nama/text di-handle dengan proper encoding

---
**Status**: ✅ LIVE - Auto-generation active on obrolan.php
