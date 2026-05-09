1. jalankan php artisan make:model NamaModel -m
2. isi kolom di migration, dan di bawah tambahkan $table->auditColumns();
3. untuk model, 
class NamaModel BaseModel
{
    protected $table = 'nama_tables';
    protected $guarded = [];
}

4. 