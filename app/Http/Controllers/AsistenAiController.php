<?php

namespace App\Http\Controllers;

use App\Enums\JenisSurat;
use App\Helpers\ApiResponse;
use App\Http\Requests\AsistenSuratRequest;
use App\Http\Requests\AsistenTanyaRequest;
use App\Services\AsistenAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AsistenAiController extends Controller
{
    public function __construct(private readonly AsistenAiService $asisten)
    {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Asisten/Index', [
            'jenisSurat' => JenisSurat::options(),
            'modeDemo' => $this->asisten->modeDemo(),
            'wargaSaya' => $request->user()->warga?->only(['nama', 'nik', 'alamat']),
        ]);
    }

    public function drafSurat(AsistenSuratRequest $request): JsonResponse
    {
        $hasil = $this->asisten->drafSurat($request->validated(), $request->user()->desa);

        return ApiResponse::success($hasil, $hasil['demo'] ? 'Draf dibuat dalam Mode Demo.' : 'Draf surat berhasil dibuat.');
    }

    public function tanya(AsistenTanyaRequest $request): JsonResponse
    {
        $hasil = $this->asisten->jawabInfo($request->validated('pertanyaan'), $request->user()->desa);

        return ApiResponse::success($hasil, $hasil['demo'] ? 'Jawaban dibuat dalam Mode Demo.' : 'Jawaban berhasil dibuat.');
    }
}
