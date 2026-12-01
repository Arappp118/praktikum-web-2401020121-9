<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pembaca;
    protected Kategori $kategori;
    protected Buku $buku;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'mahasiswa@example.test',
            'password' => Hash::make('LatihanWeb123!'),
            'role' => 'admin',
        ]);

        $this->pembaca = User::create([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'password' => Hash::make('BacaWeb123!'),
            'role' => 'pembaca',
        ]);

        $this->kategori = Kategori::create([
            'nama' => 'Pemrograman',
        ]);

        $this->buku = Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->kategori->id,
        ]);
    }

    public function test_admin_sees_write_controls_on_buku_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku');

        $response->assertStatus(200);
        $response->assertSee('Masuk sebagai Mahasiswa Praktikum (admin)');
        $response->assertSee('Tambah Buku');
        $response->assertSee('Aksi');
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');
    }

    public function test_pembaca_does_not_see_write_controls_on_buku_index(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku');

        $response->assertStatus(200);
        $response->assertSee('Masuk sebagai Pembaca Uji (pembaca)');
        $response->assertSee('Dasar PHP');
        $response->assertDontSee('Tambah Buku');
        $response->assertDontSee('<th>Aksi</th>', false);
        $response->assertDontSee('Ubah');
        $response->assertDontSee('Hapus');
    }

    public function test_pembaca_gets_403_on_write_routes(): void
    {
        $this->actingAs($this->pembaca)
            ->get('/buku/create')
            ->assertStatus(403);

        $this->actingAs($this->pembaca)
            ->post('/buku', [
                'kode' => 'BK099',
                'judul' => 'Buku Ilegal',
                'kategori_id' => $this->kategori->id,
            ])
            ->assertStatus(403);

        $this->actingAs($this->pembaca)
            ->get('/buku/' . $this->buku->id . '/edit')
            ->assertStatus(403);

        $this->actingAs($this->pembaca)
            ->put('/buku/' . $this->buku->id, [
                'kode' => 'BK001',
                'judul' => 'Judul Diubah Pembaca',
                'kategori_id' => $this->kategori->id,
            ])
            ->assertStatus(403);

        $this->actingAs($this->pembaca)
            ->delete('/buku/' . $this->buku->id)
            ->assertStatus(403);

        $this->assertDatabaseCount('bukus', 1);
        $this->assertDatabaseHas('bukus', ['kode' => 'BK001', 'judul' => 'Dasar PHP']);
    }

    public function test_admin_can_access_create_and_store_valid_buku(): void
    {
        $this->actingAs($this->admin)
            ->get('/buku/create')
            ->assertStatus(200)
            ->assertSee('Tambah Buku');

        $response = $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK002',
            'judul' => 'Belajar Laravel',
            'kategori_id' => $this->kategori->id,
        ]);

        $response->assertRedirect(route('buku.index'));
        $this->assertDatabaseHas('bukus', ['kode' => 'BK002', 'judul' => 'Belajar Laravel']);
    }

    public function test_admin_cannot_store_duplicate_kode(): void
    {
        $response = $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat Kode',
            'kategori_id' => $this->kategori->id,
        ]);

        $response->assertSessionHasErrors(['kode']);
        $this->assertDatabaseCount('bukus', 1);
    }

    public function test_blade_escapes_html_tags_in_judul(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK003',
            'judul' => '<b>Uji</b>',
            'kategori_id' => $this->kategori->id,
        ])->assertRedirect(route('buku.index'));

        $response = $this->actingAs($this->pembaca)->get('/buku');
        $response->assertStatus(200);
        $response->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false);
        $response->assertDontSee('<b>Uji</b>', false);
    }
}
