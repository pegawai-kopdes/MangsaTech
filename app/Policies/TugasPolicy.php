<?php

namespace App\Policies;

use App\Models\Tugas;
use App\Models\User;

class TugasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->keanggotaanAktif() !== null;
    }

    public function view(User $user, Tugas $tugas): bool
    {
        $anggota = $user->keanggotaanAktif();

        return $anggota && $anggota->usaha_id === $tugas->usaha_id
            && ($anggota->peran === 'pemilik' || $tugas->ditugaskan_kepada === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->keanggotaanAktif()?->peran === 'pemilik';
    }

    public function update(User $user, Tugas $tugas): bool
    {
        $anggota = $user->keanggotaanAktif();

        return $anggota?->peran === 'pemilik' && $anggota->usaha_id === $tugas->usaha_id;
    }

    public function delete(User $user, Tugas $tugas): bool
    {
        return $this->update($user, $tugas);
    }

    public function updateStatus(User $user, Tugas $tugas): bool
    {
        $anggota = $user->keanggotaanAktif();

        return $anggota?->peran === 'pekerja' && $anggota->usaha_id === $tugas->usaha_id
            && $tugas->ditugaskan_kepada === $user->id;
    }
}
