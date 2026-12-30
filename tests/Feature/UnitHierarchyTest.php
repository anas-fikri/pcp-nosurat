<?php

namespace Tests\Feature;

use App\Models\Approver;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Position;
use App\Models\User;
use App\Services\ExcelExportService;
use App\Services\LetterNumberingService;
use DateTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UnitHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;
    private Organization $otherOrg;
    private Department $division;
    private Department $department;
    private Department $sub;
    private Department $sibling;
    private Branch $branch;
    private LetterType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = $this->organization('AAA');
        $this->otherOrg = $this->organization('BBB');
        $this->division = $this->unit('DIV', Department::DIVISION);
        $this->department = $this->unit('DEP', Department::DEPARTMENT, $this->division);
        $this->sub = $this->unit('SUB', Department::SUB_DEPARTMENT, $this->department);
        $this->sibling = $this->unit('SIB', Department::DEPARTMENT, $this->division);
        $this->branch = Branch::create(['organization_id' => $this->org->id, 'code' => 'JKT', 'name' => 'Jakarta', 'management_code' => 'JKT', 'is_active' => true]);
        $this->type = LetterType::create(['organization_id' => $this->org->id, 'code' => 'SKP', 'name' => 'Keputusan', 'management_code' => 'SKP', 'color' => '#007bff', 'is_active' => true]);
    }

    private function organization(string $code): Organization
    {
        return Organization::create(['code' => $code, 'short_name' => $code, 'full_name' => "PT {$code}", 'management_code' => $code, 'is_active' => true]);
    }

    private function unit(string $code, string $level, ?Department $parent = null, ?Organization $org = null): Department
    {
        return Department::create(['organization_id' => ($org ?? $this->org)->id, 'parent_id' => $parent?->id, 'level' => $level, 'code' => $code, 'name' => "Unit {$code}"]);
    }

    private function user(?Department $unit, array $attributes = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attributes + ['name' => "User {$n}", 'username' => "user{$n}", 'email' => "user{$n}@example.test", 'password' => 'x', 'organization_id' => $this->org->id, 'department_id' => $unit?->id, 'is_active' => true]);
    }

    private function superAdmin(): User
    {
        return $this->user(null, ['is_super_admin' => true, 'is_admin' => true]);
    }

    private function number(Department $unit, string $date = '2026-01-15'): string
    {
        return app(LetterNumberingService::class)->generateLetterNumber($this->org->id, $unit->id, $this->branch->id, $this->type->id, new DateTime($date))['number'];
    }

    private function letter(Department $unit, string $number): Letter
    {
        return Letter::create(['organization_id' => $this->org->id, 'department_id' => $unit->id, 'branch_id' => $this->branch->id, 'letter_type_id' => $this->type->id, 'number' => $number, 'subject' => $number, 'from_user_id' => $this->superAdmin()->id, 'to_recipients' => ['x'], 'letter_date' => now(), 'status' => 'active']);
    }

    private function letterForm(array $overrides = []): array
    {
        return $overrides + ['organization_id' => $this->org->id, 'letter_type_id' => $this->type->id, 'branch_id' => $this->branch->id, 'department_id' => $this->sub->id, 'subject' => 'Perihal', 'letter_date' => '2026-01-15', 'to_recipients' => ['Tujuan'], 'status' => 'pending_approval'];
    }

    private function assertRejected(string $field, callable $action): void
    {
        try {
            $action();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());

            return;
        }
        $this->fail("Seharusnya ditolak pada {$field}.");
    }

    // ---- Penomoran

    public function test_number_contains_every_level_and_shares_the_department_counter(): void
    {
        $this->assertSame('00001/SKP/AAA/DIV-DEP-SUB/JKT/I/2026', $this->number($this->sub));
        $this->assertSame('00002/SKP/AAA/DIV-DEP/JKT/I/2026', $this->number($this->department));
        $this->assertSame('00003/SKP/AAA/DIV-DEP-SUB/JKT/XII/2026', $this->number($this->sub, '2026-12-01'));
        $this->assertSame('00001/SKP/AAA/DIV/JKT/I/2026', $this->number($this->division));
        $this->assertSame('00001/SKP/AAA/DIV-SIB/JKT/I/2026', $this->number($this->sibling));
        $this->assertSame('00001/SKP/AAA/DIV-DEP-SUB/JKT/I/2027', $this->number($this->sub, '2027-01-02'));
    }

    public function test_legacy_department_keeps_format_and_counter_until_mapped(): void
    {
        $id = DB::table('departments')->insertGetId(['organization_id' => $this->org->id, 'code' => 'HRD', 'name' => 'HR', 'is_active' => true]);
        $legacy = Department::find($id);

        $this->assertSame('00001/SKP/AAA/HRD/JKT/I/2026', $this->number($legacy));
        $legacy->update(['name' => 'HR baru']); // tetap bisa diedit tanpa divisi
        $legacy->update(['parent_id' => $this->division->id]);
        $this->assertSame('00002/SKP/AAA/DIV-HRD/JKT/I/2026', $this->number($legacy->fresh()));
    }

    public function test_separator_is_configurable(): void
    {
        config(['numbering.unit_separator' => '/']);
        $this->assertSame('00001/SKP/AAA/DIV/DEP/SUB/JKT/I/2026', $this->number($this->sub));
    }

    // ---- Aturan hierarki

    public function test_hierarchy_rules(): void
    {
        $this->assertRejected('parent_id', fn () => $this->unit('X1', Department::DIVISION, $this->division));
        $this->assertRejected('parent_id', fn () => $this->unit('X2', Department::DEPARTMENT));
        $this->assertRejected('parent_id', fn () => $this->unit('X3', Department::DEPARTMENT, $this->department));
        $this->assertRejected('parent_id', fn () => $this->unit('X4', Department::SUB_DEPARTMENT, $this->division));
        $this->assertRejected('parent_id', fn () => $this->unit('X5', Department::DEPARTMENT, $this->division, $this->otherOrg));
        $this->assertRejected('level', fn () => $this->division->update(['level' => Department::SUB_DEPARTMENT, 'parent_id' => $this->sibling->id]));
        $this->assertRejected('is_active', fn () => $this->department->update(['is_active' => false]));
        $this->assertSame([$this->division->id, $this->department->id, $this->sub->id], $this->sub->fresh()->lineage()->pluck('id')->all());
    }

    public function test_code_uniqueness(): void
    {
        $this->assertRejected('code', fn () => $this->unit('DEP', Department::DIVISION));
        $this->assertRejected('code', fn () => $this->unit('SUB', Department::SUB_DEPARTMENT, $this->department));
        $this->assertNotNull($this->unit('SUB', Department::SUB_DEPARTMENT, $this->sibling)->id);
        $this->assertNotNull($this->unit('DIV', Department::DIVISION, null, $this->otherOrg)->id);

        $this->sub->delete();
        $this->assertRejected('code', fn () => $this->unit('SUB', Department::SUB_DEPARTMENT, $this->department));
    }

    // ---- Master data

    public function test_super_admin_manages_units_through_the_ui(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.departments.index'))->assertOk()->assertSee('DIV-DEP-SUB');
        $this->get(route('admin.departments.create'))->assertOk()->assertSee('filterParents');
        $this->get(route('admin.departments.edit', $this->sub))->assertOk()->assertSee('Unit SUB')->assertSee('filterParents');

        $this->post(route('admin.departments.store'), ['organization_id' => $this->org->id, 'level' => 'sub_department', 'parent_id' => $this->sibling->id, 'code' => 'new', 'name' => 'Baru'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.departments.index'));
        $this->assertDatabaseHas('departments', ['code' => 'NEW', 'level' => 'sub_department', 'parent_id' => $this->sibling->id]);

        $this->post(route('admin.departments.store'), ['organization_id' => $this->org->id, 'level' => 'department', 'code' => 'BAD', 'name' => 'Tanpa induk'])
            ->assertSessionHasErrors('parent_id');

        $this->put(route('admin.departments.update', $this->sub), ['organization_id' => $this->org->id, 'level' => 'sub_department', 'parent_id' => $this->department->id, 'code' => 'SUB', 'name' => 'Ganti', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Ganti', $this->sub->fresh()->name);
    }

    public function test_unit_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $this->letter($this->sub, 'L1');

        $this->delete(route('admin.departments.destroy', $this->department))->assertSessionHas('error');
        $this->delete(route('admin.departments.destroy', $this->sub))->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->department);
        $this->assertNotSoftDeleted($this->sub);

        $this->delete(route('admin.departments.destroy', $this->sibling))->assertSessionHas('success');
        $this->assertSoftDeleted($this->sibling);
    }

    public function test_other_master_data_pages_work(): void
    {
        $this->actingAs($this->superAdmin());

        foreach (['admin.organizations.show', 'admin.organizations.edit'] as $route) {
            $this->get(route($route, $this->org))->assertOk();
        }
        foreach (['admin.dashboard', 'admin.organizations.index', 'admin.branches.index', 'admin.positions.index', 'admin.users.index', 'admin.settings.index', 'user.dashboard'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->post(route('admin.positions.store'), ['code' => 'SPVOPS', 'name' => 'Supervisor', 'hierarchy_level' => 6])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('positions', ['code' => 'SPVOPS']);
    }

    // ---- Surat

    public function test_letter_is_stored_against_the_sub_department(): void
    {
        $user = $this->user($this->sub);
        $approver = Approver::create(['name' => 'Penyetuju', 'organization_id' => $this->org->id, 'hierarchy_level' => 1, 'is_active' => true]);
        $position = Position::create(['organization_id' => $this->org->id, 'code' => 'MGR', 'name' => 'Manager', 'hierarchy_level' => 4, 'is_active' => true]);
        $this->actingAs($user);

        $this->get(route('user.letters.create'))->assertOk()->assertSee('DIV-DEP-SUB')->assertSee('id="preview-number"', false);
        $this->postJson(route('user.letters.preview-number'), $this->letterForm())->assertOk()->assertJson(['number' => '00001/SKP/AAA/DIV-DEP-SUB/JKT/I/2026']);
        $this->post(route('user.letters.store'), $this->letterForm(['approver_id' => $approver->id, 'position_id' => $position->id]))->assertSessionHasNoErrors();

        $letter = Letter::sole();
        $this->assertSame('00001/SKP/AAA/DIV-DEP-SUB/JKT/I/2026', $letter->number);
        $this->assertTrue($letter->department->is($this->sub));
        $this->get(route('user.letters.show', $letter))->assertOk()->assertSee('Unit DIV &gt; Unit DEP &gt; Unit SUB', false)->assertSee('Penyetuju')->assertSee('Manager');
        $list = $this->get(route('user.letters.index'))->assertOk()->assertSee($letter->number)->getContent();
        // Tag yang tidak ditutup mematikan popup nomor surat dan konfirmasi hapus.
        $this->assertSame(substr_count($list, '<script'), substr_count($list, '</script>'));
    }

    public function test_letter_rejects_unit_of_another_organization_or_inactive_unit(): void
    {
        $foreign = $this->unit('FOR', Department::DIVISION, null, $this->otherOrg);
        $this->actingAs($this->user($this->sub));

        $this->post(route('user.letters.store'), $this->letterForm(['department_id' => $foreign->id]))->assertSessionHasErrors('department_id');
        $this->sub->update(['is_active' => false]);
        $this->post(route('user.letters.store'), $this->letterForm())->assertSessionHasErrors('department_id');
        $this->assertDatabaseCount('nosurat', 0);
    }

    public function test_failed_letter_does_not_consume_a_number(): void
    {
        $this->actingAs($this->user($this->sub));
        Letter::creating(fn () => throw new \RuntimeException('gagal'));
        $this->post(route('user.letters.store'), $this->letterForm())->assertStatus(500);
        Letter::flushEventListeners();

        $this->assertSame('00001/SKP/AAA/DIV-DEP-SUB/JKT/I/2026', $this->number($this->sub));
    }

    public function test_visibility_follows_the_hierarchy_downwards(): void
    {
        $subLetter = $this->letter($this->sub, 'SURAT-SUB');
        $deptLetter = $this->letter($this->department, 'SURAT-DEP');
        $siblingLetter = $this->letter($this->sibling, 'SURAT-SIB');

        $expected = [
            [$this->division, [200, 200, 200]],
            [$this->department, [200, 200, 403]],
            [$this->sub, [200, 403, 403]],
            [$this->sibling, [403, 403, 200]],
            [null, [403, 403, 403]],
        ];
        foreach ($expected as [$unit, $statuses]) {
            $this->actingAs($this->user($unit));
            foreach ([$subLetter, $deptLetter, $siblingLetter] as $i => $letter) {
                $this->get(route('user.letters.show', $letter))->assertStatus($statuses[$i]);
            }
            $this->get(route('user.dashboard'))->assertOk()->assertViewHas('stats', fn ($s) => $s['total'] === count(array_keys($statuses, 200)));
        }
    }

    // ---- Laporan

    public function test_export_is_limited_to_accessible_units(): void
    {
        $this->letter($this->sub, 'SURAT-SUB');
        $this->letter($this->sibling, 'SURAT-SIB');
        $seen = null;
        $this->partialMock(ExcelExportService::class, function ($mock) use (&$seen) {
            $mock->shouldReceive('exportLetters')->andReturnUsing(function ($org, $units) use (&$seen) {
                $seen = $units;

                return new Spreadsheet();
            });
        });

        $this->actingAs($this->user($this->department));
        $this->get(route('admin.reports.export'))->assertOk();
        $this->assertEqualsCanonicalizing([$this->department->id, $this->sub->id], $seen);
        $this->get(route('admin.reports.export', ['department_id' => $this->sibling->id]))->assertOk();
        $this->assertSame([], $seen);
    }

    public function test_exported_sheet_shows_number_and_full_unit(): void
    {
        $this->letter($this->sub, 'SURAT-SUB');
        $sheet = app(ExcelExportService::class)->exportLetters($this->org->id, [$this->sub->id])->getActiveSheet();
        $this->assertSame('SURAT-SUB', $sheet->getCell('B6')->getValue());
        $this->assertSame('Unit DIV > Unit DEP > Unit SUB', $sheet->getCell('F6')->getValue());
        $this->assertNull(app(ExcelExportService::class)->exportLetters($this->org->id, [])->getActiveSheet()->getCell('D6')->getValue());
    }

    // ---- User

    public function test_user_unit_must_belong_to_the_users_organization(): void
    {
        $foreign = $this->unit('FOR', Department::DIVISION, null, $this->otherOrg);
        $this->actingAs($this->superAdmin());
        $data = ['username' => 'baru', 'email' => 'baru@example.test', 'name' => 'Baru', 'password' => 'rahasia1', 'role' => 'user', 'organization_id' => $this->org->id];

        $this->post(route('admin.users.store'), $data + ['department_id' => $foreign->id])->assertSessionHasErrors('department_id');
        $this->post(route('admin.users.store'), $data + ['department_id' => $this->sub->id])->assertSessionHasNoErrors();
        $this->assertTrue(User::firstWhere('username', 'baru')->department->is($this->sub));
    }

    public function test_admin_cannot_take_over_super_admin(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($this->user($this->department, ['is_admin' => true]));
        $this->put(route('admin.users.update', $super), ['role' => 'user', 'password' => 'diambil1'])->assertForbidden();
        $this->delete(route('admin.users.destroy', $super))->assertForbidden();
    }

    // ---- Import Excel

    private function preview(array $rows): array
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray($rows, null, 'A4');
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        return $this->post(route('admin.letters.import.preview'), ['file' => new UploadedFile($path, 'a.xlsx', null, null, true)], ['Accept' => 'application/json'])->assertOk()->json('data');
    }

    private function row(mixed $date, string $unit, string $branch = 'JKT', string $org = 'AAA'): array
    {
        return [$date, 'SKP', $branch, 'Perihal', 'Kepada', 'Dari', 'Manager', 'Penyetuju', $org, $unit];
    }

    public function test_import_uses_the_unit_in_the_file_and_preview_matches_result(): void
    {
        $this->actingAs($this->user($this->sibling));
        $data = $this->preview([
            $this->row('02/01/2026', 'DIV-DEP-SUB'),
            $this->row('2026-01-03', 'DEP'),
            $this->row(46026, 'DEP/SUB'),
            $this->row('2026-01-04', ''),
        ]);
        $this->assertSame(['valid'], array_values(array_unique(array_column($data, 'status'))), json_encode($data));
        $this->assertSame('2026-01-02', $data[0]['details']['date']);
        $this->assertSame('2026-01-04', $data[2]['details']['date']);

        $this->postJson(route('admin.letters.import.store'), ['data' => $data])->assertOk()->assertJson(['count' => 4]);
        $this->assertSame(array_column($data, 'generated_number'), Letter::orderBy('id')->pluck('number')->all());
        $this->assertSame([$this->sub->id, $this->department->id, $this->sub->id, $this->sibling->id], Letter::orderBy('id')->pluck('department_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame('Penyetuju', Letter::first()->metadata['approver_name']);
    }

    public function test_import_reports_bad_rows_instead_of_guessing(): void
    {
        $this->unit('SUB', Department::SUB_DEPARTMENT, $this->sibling);
        $this->actingAs($this->user($this->sibling));
        $data = $this->preview([
            $this->row('2026-01-02', 'TIDAKADA'),
            $this->row('2026-01-02', 'SUB'),
            $this->row('2026-01-02', 'DEP', 'XXX'),
            $this->row('13/13/2026', 'DEP'),
            $this->row('2026-01-02', 'DEP', 'JKT', 'BBB'),
        ]);
        $this->assertSame(['error'], array_values(array_unique(array_column($data, 'status'))));
        foreach (['tidak ditemukan', 'lebih dari satu', 'Cabang', 'Tanggal', 'akses'] as $i => $text) {
            $this->assertStringContainsString($text, $data[$i]['message']);
        }
    }

    public function test_import_store_rejects_tampered_relations(): void
    {
        $foreign = $this->unit('FOR', Department::DIVISION, null, $this->otherOrg);
        $this->actingAs($this->user($this->sub));
        $data = $this->preview([$this->row('2026-01-02', 'DEP')]);
        $data[0]['details']['department_id'] = $foreign->id;

        $this->postJson(route('admin.letters.import.store'), ['data' => $data])->assertStatus(500);
        $this->assertDatabaseCount('nosurat', 0);
    }

    public function test_import_template_downloads(): void
    {
        $this->actingAs($this->user($this->sub));
        $this->assertNotEmpty($this->get(route('admin.letters.import.template'))->assertOk()->streamedContent());
    }

    // ---- Audit

    public function test_audit_command(): void
    {
        $this->artisan('units:audit')->expectsOutputToContain('Organisasi aktif tanpa unit aktif')->assertExitCode(1);
        $this->unit('DIV', Department::DIVISION, null, $this->otherOrg);
        $this->artisan('units:audit')->assertExitCode(0);
    }
}
