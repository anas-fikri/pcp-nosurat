<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    public const DIVISION = 'division';
    public const DEPARTMENT = 'department';
    public const SUB_DEPARTMENT = 'sub_department';

    /** Urut dari tingkat teratas. */
    public const LEVELS = [
        self::DIVISION => 'Divisi',
        self::DEPARTMENT => 'Departemen',
        self::SUB_DEPARTMENT => 'Sub Departemen',
    ];

    protected $attributes = [
        'level' => self::DEPARTMENT,
        'is_active' => true,
    ];

    protected $fillable = [
        'organization_id',
        'parent_id',
        'level',
        'code',
        'name',
        'description',
        'head_user_id',
        'management_code',
        'letter_counter',
        'counter_reset_year',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'letter_counter' => 'integer',
    ];

    /**
     * Aturan hierarki dijaga di model supaya berlaku untuk semua jalur tulis.
     */
    protected static function booted(): void
    {
        static::saving(fn (Department $unit) => $unit->assertValidHierarchy());
    }

    private function assertValidHierarchy(): void
    {
        $fail = fn (string $field, string $message) => throw ValidationException::withMessages([$field => $message]);

        if (! isset(self::LEVELS[$this->level])) {
            $fail('level', 'Level unit tidak dikenal.');
        }

        if (! $this->exists || $this->isDirty(['parent_id', 'level', 'organization_id'])) {
            $parentLevel = [self::DEPARTMENT => self::DIVISION, self::SUB_DEPARTMENT => self::DEPARTMENT][$this->level] ?? null;

            if ($parentLevel === null && $this->parent_id) {
                $fail('parent_id', 'Divisi adalah tingkat teratas dan tidak boleh punya induk.');
            }

            if ($parentLevel !== null) {
                $parent = $this->parent_id ? self::find($this->parent_id) : null;
                if (! $parent) {
                    $fail('parent_id', self::LEVELS[$this->level].' wajib memiliki induk '.self::LEVELS[$parentLevel].'.');
                }
                if ($parent->level !== $parentLevel) {
                    $fail('parent_id', 'Induk '.self::LEVELS[$this->level].' harus berupa '.self::LEVELS[$parentLevel].'.');
                }
                if ((int) $parent->organization_id !== (int) $this->organization_id) {
                    $fail('parent_id', 'Induk harus berada di organisasi yang sama.');
                }
            }
        }

        if ($this->exists && $this->isDirty(['level', 'organization_id']) && $this->children()->exists()) {
            $fail('level', 'Level atau organisasi tidak bisa diubah selama unit masih memiliki unit di bawahnya.');
        }

        // Surat lama tetap milik organisasi lama, jadi unitnya tidak boleh pindah.
        if ($this->exists && $this->isDirty('organization_id') && $this->getOriginal('organization_id') && $this->letters()->withTrashed()->exists()) {
            $fail('organization_id', 'Organisasi tidak bisa diubah karena unit sudah memiliki surat.');
        }

        if ($this->isDirty('is_active') || ! $this->exists) {
            if ($this->is_active && $this->parent_id && ! self::whereKey($this->parent_id)->where('is_active', true)->exists()) {
                $fail('is_active', 'Unit tidak bisa aktif karena induknya tidak aktif.');
            }
            if (! $this->is_active && $this->exists && $this->children()->active()->exists()) {
                $fail('is_active', 'Nonaktifkan dulu unit di bawahnya.');
            }
        }

        if (! $this->exists || $this->isDirty(['code', 'parent_id', 'level', 'organization_id'])) {
            // Divisi dan departemen unik per organisasi, sub departemen unik per departemen.
            // Unit terhapus ikut dihitung karena kodenya sudah tercetak di nomor surat.
            $taken = self::withTrashed()
                ->where('organization_id', $this->organization_id)
                ->where('code', $this->code)
                ->when($this->exists, fn ($q) => $q->whereKeyNot($this->id))
                ->when(
                    $this->level === self::SUB_DEPARTMENT,
                    fn ($q) => $q->where('parent_id', $this->parent_id),
                    fn ($q) => $q->where('level', '!=', self::SUB_DEPARTMENT)
                )
                ->exists();
            if ($taken) {
                $fail('code', "Kode {$this->code} sudah dipakai (termasuk oleh unit yang sudah dihapus).");
            }
        }
    }

    /**
     * Get the organization that owns the department.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the parent department.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }

    /**
     * Get child departments.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Department::class, 'parent_id');
    }

    /**
     * Get the department head.
     */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    /**
     * Get all users in this department (PRIMARY RELATIONSHIP).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get all letters from this department.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /**
     * Get all positions in this department.
     */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    /**
     * Get letter numbering configs for this department.
     */
    public function numberingConfigs(): HasMany
    {
        return $this->hasMany(LetterNumberingConfig::class);
    }

    /**
     * Scope active departments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Unit ini beserta induknya, dari divisi ke bawah.
     */
    public function lineage(): Collection
    {
        $units = collect([$this]);
        // Dibatasi jumlah level supaya data lama yang berputar tidak menggantung proses.
        for ($unit = $this->parent; $unit && $units->count() < count(self::LEVELS); $unit = $unit->parent) {
            $units->prepend($unit);
        }

        return $units;
    }

    /**
     * Get full department path (for hierarchical display).
     */
    public function getFullPathAttribute(): string
    {
        return $this->lineage()->pluck('name')->implode(' > ');
    }

    /**
     * Kode lengkap untuk nomor surat, misalnya OPS-ICT-DEV.
     */
    public function getCodePathAttribute(): string
    {
        return $this->lineage()
            ->map(fn (Department $unit) => strtoupper($unit->code))
            ->implode(config('numbering.unit_separator'));
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    /**
     * Pemilik counter nomor. Sub departemen berbagi counter dengan departemennya,
     * sesuai aturan "nomor urut per departemen per tahun".
     */
    public function counterUnitId(): int
    {
        return $this->level === self::SUB_DEPARTMENT && $this->parent_id ? (int) $this->parent_id : (int) $this->id;
    }

    /**
     * Id unit ini dan semua unit di bawahnya, termasuk yang nonaktif atau terhapus
     * supaya surat lamanya tetap terbaca.
     */
    public static function idsWithDescendants(int|string|null $id): array
    {
        if (! $id) {
            return [];
        }

        $ids = $frontier = [(int) $id];
        while ($frontier) {
            $frontier = self::withTrashed()->whereIn('parent_id', $frontier)->whereNotIn('id', $ids)
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    /**
     * Unit aktif untuk dropdown, terurut mengikuti hierarki.
     */
    public static function options(array $organizationIds): Collection
    {
        return self::with(['organization', 'parent.parent'])
            ->whereIn('organization_id', $organizationIds)
            ->active()
            ->get()
            ->sortBy(fn (Department $unit) => [$unit->organization_id, $unit->code_path])
            ->values();
    }
}
