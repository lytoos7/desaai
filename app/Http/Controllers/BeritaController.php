<?php

namespace App\Http\Controllers;

use App\Http\Requests\BeritaRequest;
use App\Models\Berita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BeritaController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Berita::class);

        return Inertia::render('Kelola/BeritaIndex', [
            'beritas' => Berita::query()->where('desa_id', $request->user()->desa_id)
                ->latest()->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Berita::class);

        return Inertia::render('Kelola/BeritaForm', ['berita' => null]);
    }

    public function store(BeritaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        Berita::create([
            'desa_id' => $user->desa_id,
            'user_id' => $user->id,
            'judul' => $data['judul'],
            'slug' => $this->buatSlug($data['judul'], $user->desa_id),
            'ringkasan' => $data['ringkasan'] ?? null,
            'isi' => $data['isi'],
            'gambar' => $data['gambar'] ?? null,
            'diterbitkan_pada' => $request->boolean('terbit') ? now() : null,
        ]);

        return redirect()->route('kelola.berita.index')->with('success', 'Berita berhasil disimpan.');
    }

    public function edit(Berita $berita): Response
    {
        $this->authorize('update', $berita);

        return Inertia::render('Kelola/BeritaForm', ['berita' => $berita]);
    }

    public function update(BeritaRequest $request, Berita $berita): RedirectResponse
    {
        $data = $request->validated();

        $berita->update([
            'judul' => $data['judul'],
            'ringkasan' => $data['ringkasan'] ?? null,
            'isi' => $data['isi'],
            'gambar' => $data['gambar'] ?? null,
            'diterbitkan_pada' => $request->boolean('terbit')
                ? ($berita->diterbitkan_pada ?? now())
                : null,
        ]);

        return redirect()->route('kelola.berita.index')->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(Berita $berita): RedirectResponse
    {
        $this->authorize('delete', $berita);

        $berita->delete();

        return back()->with('success', 'Berita berhasil dihapus.');
    }

    /** Slug unik per desa; tabrakan di desa yang sama diberi akhiran urut. */
    private function buatSlug(string $judul, ?int $desaId): string
    {
        $dasar = Str::slug($judul) ?: 'berita';
        $slug = $dasar;
        $i = 2;

        while (Berita::query()->where('desa_id', $desaId)->where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }
}
