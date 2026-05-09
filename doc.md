agar konsisten dengan uudit trail:
1. setiap migration diberi:  $table->auditColumns();
2. setiap modal extends BaseModel

# CRUD Workflow dan Audit Trail

## Laravel + Filament ERP Foundation

---

# 1. Tujuan

Dokumen ini menjelaskan:

* konsep CRUD workflow
* fungsi audit trail
* standardisasi behavior CRUD
* ekspektasi sistem
* implementasi reusable di Laravel + Filament
* arah pengembangan ERP foundation

Tujuan utama:

* seluruh menu memiliki behavior konsisten
* mengurangi duplicate logic
* mempermudah maintenance
* mempermudah scaling module
* menghindari workflow berbeda-beda antar developer

---

# 2. Konsep Dasar

Dalam ERP, CRUD bukan hanya:

* create
* read
* update
* delete

Tetapi juga:

* workflow state
* audit history
* restore state
* approval state
* active usage state
* visibility rule
* business validation

Karena itu, seluruh module harus memiliki workflow yang terstandarisasi.

---

# 3. Workflow Status

Semua tabel dianjurkan memiliki kolom:

```txt
status
previous_status
```

## Status Standard

| Status  | Fungsi                          |
| ------- | ------------------------------- |
| draft   | data belum valid digunakan      |
| saved   | data valid dan aktif digunakan  |
| deleted | data dihapus secara soft delete |

---

# 4. Fungsi Status

## draft

Data:

* belum final
* boleh belum lengkap
* tidak boleh digunakan module lain
* tidak muncul pada query aktif

Contoh:

* item belum lengkap
* employee belum selesai diinput
* supplier belum diverifikasi

---

## saved

Data:

* sudah valid
* siap digunakan
* muncul di seluruh relasi bisnis
* dianggap aktif

---

## deleted

Data:

* tidak aktif
* tidak bisa diedit
* tidak bisa duplicate
* dapat direstore

---

# 5. Previous Status

Kolom:

```txt
previous_status
```

Digunakan untuk:

* mengetahui state sebelum delete
* restore ke state sebelumnya
* menjaga consistency workflow

## Contoh

### Sebelum Delete

| status |
| ------ |
| saved  |

### Setelah Delete

| status  | previous_status |
| ------- | --------------- |
| deleted | saved           |

### Setelah Restore

| status | previous_status |
| ------ | --------------- |
| saved  | null            |

---

# 6. Audit Trail

Audit trail adalah sistem pencatatan aktivitas data.

Tujuannya:

* mengetahui siapa melakukan perubahan
* mengetahui kapan perubahan dilakukan
* membantu debugging
* membantu tracking workflow
* membantu kebutuhan compliance

---

# 7. Audit Columns Standard

Semua tabel dianjurkan memiliki:

| Column          | Fungsi              |
| --------------- | ------------------- |
| created_at      | waktu create        |
| created_by      | user create         |
| updated_at      | waktu update        |
| updated_by      | user update         |
| deleted_at      | waktu delete        |
| deleted_by      | user delete         |
| restored_at     | waktu restore       |
| restored_by     | user restore        |
| status          | workflow state      |
| previous_status | workflow sebelumnya |
| notes           | catatan tambahan    |

---

# 8. Audit Trail vs Activity Log

## Audit Columns

Digunakan untuk:

* operational workflow
* current state
* current ownership
* current lifecycle

Audit column berada langsung di tabel utama.

---

## Activity Log

Digunakan untuk:

* histori lengkap
* before/after value
* tracking perubahan field
* timeline aktivitas

Biasanya disimpan di tabel terpisah.

Contoh:

```txt
activity_logs
```

---

# 9. Kenapa Tidak Semua Menggunakan is_active

Tidak semua entity membutuhkan:

```txt
is_active
```

Contoh:

| Tabel        | Butuh is_active |
| ------------ | --------------- |
| users        | ya              |
| employees    | ya              |
| items        | ya              |
| transactions | tidak           |
| logs         | tidak           |
| audit_trails | tidak           |

Karena itu:

* status menjadi workflow utama
* is_active hanya optional business attribute

---

# 10. Standard CRUD Workflow

---

# CREATE

## Save

Flow:

```txt
klik save
→ validate mandatory field
→ status = saved
```

Ekspektasi:

* data valid
* data aktif digunakan
* data muncul di seluruh relasi

---

## Save Draft

Flow:

```txt
klik save draft
→ status = draft
```

Ekspektasi:

* data boleh belum lengkap
* data tidak muncul pada menu bisnis
* data hanya untuk persiapan input

---

## Validation

Mandatory field:

* wajib diisi saat save
* alert muncul di field
* validasi dilakukan oleh Filament/Laravel validation

---

## Visibility Tombol

| Status | Save Draft |
| ------ | ---------- |
| draft  | tampil     |
| saved  | hidden     |

---

# UPDATE

## Status Draft

| Action     | Result         |
| ---------- | -------------- |
| save       | status = saved |
| save draft | status = draft |

---

## Status Saved

| Action     | Result             |
| ---------- | ------------------ |
| save       | status tetap saved |
| save draft | hidden             |

---

# DELETE

## Delete Saved

```txt
saved
→ delete
→ deleted
→ restore
→ saved
```

---

## Delete Draft

```txt
draft
→ delete
→ deleted
→ restore
→ draft
```

---

## Deleted State

Data deleted:

* tidak dapat edit
* tidak dapat duplicate
* tidak aktif
* tidak muncul di query normal

---

# DUPLICATE

Flow:

```txt
klik duplicate
→ buka form create
→ preload data lama
→ belum tersimpan
```

Duplicate tidak boleh:

* langsung save otomatis
* copy primary key
* copy audit columns
* copy nomor transaksi
* copy unique value

---

# 11. Kenapa Workflow Harus Dipusatkan

Jangan menaruh seluruh logic di:

```txt
Filament Resource
```


Karena akan menyebabkan:

* duplicate logic
* workflow berbeda antar menu
* maintenance sulit
* debugging sulit
* inconsistent behavior

---

# 12. Arsitektur Yang Disarankan

| Layer             | Tugas                   |
| ----------------- | ----------------------- |
| Migration         | struktur database       |
| BaseModel         | reusable model behavior |
| Trait             | reusable helper         |
| Workflow Service  | business workflow       |
| Filament Resource | UI layer                |
| Policy            | authorization           |
| Activity Log      | histori aktivitas       |

---

# 13. CrudWorkFlowService

Disarankan membuat:

```txt
CrudWorkFlowService
```

Fungsi:

* save workflow
* save draft workflow
* delete workflow
* restore workflow
* button visibility helper
* state transition helper

Tujuan:

* seluruh module memakai workflow sama
* seluruh developer memakai aturan sama
* perubahan workflow cukup dilakukan di satu tempat

---

# 14. Integrasi Dengan Filament

Filament sangat cocok untuk workflow architecture karena:

* mendukung form lifecycle
* mendukung table action
* mendukung soft delete
* mendukung restore action
* mendukung bulk action
* mendukung validation
* mendukung authorization

---

# 15. Implementasi Filament

## Form Validation

```php
TextInput::make('name')
    ->required()
```

---

## Save Workflow

```php
protected function mutateFormDataBeforeSave(array $data): array
{
    return CrudWorkFlowService::save($data);
}
```

---

## Save Draft Action

```php
Action::make('saveDraft')
```

Digunakan untuk:

* menyimpan draft
* tidak mengubah menjadi saved

---

## Delete Action

```php
DeleteAction::make()
```

Diintegrasikan dengan:

```txt
CrudWorkFlowService::delete()
```

---

## Restore Action

```php
RestoreAction::make()
```

Diintegrasikan dengan:

```txt
CrudWorkFlowService::restore()
```

---

## Duplicate Action

Menggunakan:

```txt
fillForm()
```

untuk preload data lama ke form create.

---

# 16. Query Data Aktif

Disarankan membuat scope:

```php
scopeSaved()
```

Contoh:

```php
Employee::saved()->get();
```

Tujuan:

* draft tidak ikut terbaca
* query lebih konsisten
* mengurangi duplicate where clause

---

# 17. Pengembangan Berikutnya

Setelah workflow dasar stabil, pengembangan berikutnya biasanya:

| Sistem                   | Fungsi                      |
| ------------------------ | --------------------------- |
| Approval Workflow        | approve/reject              |
| Activity Log             | histori perubahan           |
| Notification Engine      | notifikasi workflow         |
| Permission Matrix        | akses per action            |
| Dynamic Workflow         | workflow configurable       |
| Audit Timeline           | timeline aktivitas          |
| Reusable Base Resource   | standardisasi UI            |
| Workflow Transition Rule | validasi perpindahan status |

---

# 18. Prinsip Penting

Workflow yang konsisten lebih penting daripada:

* banyak fitur
* banyak module
* banyak table
* banyak automation

Karena ERP gagal bukan saat membuat CRUD pertama.

ERP gagal saat:

* workflow antar menu berbeda
* developer membuat logic sendiri-sendiri
* status tidak konsisten
* query draft bocor ke transaksi
* restore tidak jelas
* approval tidak standard

Fondasi workflow yang benar akan jauh lebih berharga dibanding menambah puluhan module tanpa standardisasi behavior.

---

# 19. Implementasi Kode

Dokumen ini bukan hanya konsep. Semua komponen di bawah ini sudah terimplementasi dan siap digunakan.

## File Struktur

```
app/
├── Models/
│   ├── BaseModel.php              # Base model untuk semua entity
│   └── Concerns/
│       └── HasAudit.php           # Trait untuk auto audit trail
├── Providers/
│   └── AppServiceProvider.php     # Macro auditColumns() untuk migration
├── Services/
│   └── CrudWorkFlowService.php    # Service untuk workflow operations
└── Support/
    └── WorkFlowStatus.php          # Konstanta status workflow
```

## Cara Penggunaan

### 1. Migration

Gunakan `$table->auditColumns()` di setiap migration untuk membuat kolom audit standard:

```php
public function up(): void
{
    Schema::create('menu_items', function (Blueprint $table) {
        $table->id();
        $table->auditColumns();  // Membuat 11 kolom audit
        // Kolom-kolom lain...
    });
}
```

Kolom yang dibuat oleh `auditColumns()`:

| Column          | Tipe                  |
| --------------- | --------------------- |
| created_at      | timestamp             |
| created_by      | unsigned big integer  |
| updated_at      | timestamp             |
| updated_by      | unsigned big integer  |
| deleted_at      | soft delete timestamp |
| deleted_by      | unsigned big integer  |
| restored_at     | timestamp (nullable)  |
| restored_by     | unsigned big integer   |
| status          | enum (draft/saved/deleted) |
| previous_status | string (nullable)     |
| notes           | text (nullable)       |

### 2. Model

Semua model yang butuh workflow audit HARUS extends BaseModel:

```php
<?php

namespace App\Models;

class MenuItem extends BaseModel
{
    // Model sudah memiliki:
    // - HasAudit trait (auto fill created_by, updated_by, deleted_by)
    // - SoftDeletes
    // - scopeSaved()
    // - Guarded audit columns
    // - restored_at cast as datetime
}
```

### 3. CrudWorkFlowService

Gunakan service ini untuk semua operasi workflow:

```php
use App\Services\CrudWorkFlowService;

// SAVE (setiap create/update yang final)
$data = CrudWorkFlowService::save($data);
$model->update($data);

// SAVE DRAFT (setiap create/update yang belum final)
$data = CrudWorkFlowService::draft($data);
$model->update($data);

// DELETE (soft delete dengan audit)
CrudWorkFlowService::delete($model);

// RESTORE (kembalikan dengan audit)
CrudWorkFlowService::restore($model);

// DUPLICATE (siapkan data untuk copy)
$newData = CrudWorkFlowService::duplicate($model);
// Gunakan $newData untuk membuat record baru

// HELPER: Cek button visibility
CrudWorkFlowService::canSaveDraft($model)  // false jika sudah saved
CrudWorkFlowService::canEdit($model)       // false jika deleted
CrudWorkFlowService::canDuplicate($model)  // false jika deleted
```

## Aturan Penting

### Mass Assignment Protection

BaseModel sudah mengguard kolom audit berikut:

```php
protected $guarded = [
    'id',
    'created_by',
    'updated_by',
    'deleted_by',
    'restored_by',
];
```

Kolom-kolom ini tidak bisa di-set via mass assignment, hanya bisa di-set oleh sistem.

### Casts

`restored_at` di-cast sebagai datetime, sehingga otomatis menjadi instance Carbon:

```php
$model->restored_at->diffForHumans();
```

### Scope Saved

Gunakan scope `saved()` untuk mendapatkan hanya data yang aktif:

```php
MenuItem::saved()->get();  // Hanya status = 'saved'
```

Tanpa scope, data dengan status 'draft' juga akan muncul. Query default sudah menggunakan soft delete scope, jadi data 'deleted' tidak akan muncul.

---

# 20. Checklist Pengembangan Module Baru

Setiap membuat module baru, pastikan:

- [ ] Migration menggunakan `$table->auditColumns()`
- [ ] Model extends `BaseModel`
- [ ] Filament Resource menggunakan `CrudWorkFlowService` di `mutateFormDataBeforeSave()`
- [ ] Delete/Restore actions menggunakan service
- [ ] Save Draft button visibility menggunakan `canSaveDraft()`
- [ ] Edit/Delete button visibility menggunakan `canEdit()` dan `canDuplicate()`
- [ ] Table query menggunakan `scopeSaved()` jika perlu data aktif saja
- [ ] Form validation sesuai requirement
