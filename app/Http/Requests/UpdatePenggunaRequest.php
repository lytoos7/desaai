<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pengguna'));
    }

    /**
     * Peran yang boleh ditetapkan oleh aktor yang sedang masuk:
     * - super_admin: semua peran;
     * - admin_desa: semua peran KECUALI super_admin;
     * - operator: tidak boleh mengubah peran — nilai harus sama dengan
     *   peran akun tujuan saat ini (operator hanya mengaktifkan akun).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $aktor = $this->user();
        /** @var User|null $target */
        $target = $this->route('pengguna');

        $peranDiizinkan = match (true) {
            $aktor->hasRole(UserRole::SUPER_ADMIN->value) => UserRole::values(),
            $aktor->isAdminDesa() => array_values(array_diff(UserRole::values(), [UserRole::SUPER_ADMIN->value])),
            default => [$target?->getRoleNames()->first() ?? UserRole::WARGA->value],
        };

        return [
            'aktif' => ['required', 'boolean'],
            'role' => ['required', Rule::in($peranDiizinkan)],
        ];
    }
}
