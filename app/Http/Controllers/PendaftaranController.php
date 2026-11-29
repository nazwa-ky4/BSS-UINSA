<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\RegistrationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PendaftaranController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    public function showForm()
    {
        return view('bss');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'no_hp' => ['required', 'string', 'max:25'],
            'nim_nip_identitas' => ['nullable', 'string', 'max:40'],
            'kategori' => ['nullable', 'in:Mahasiswa,Dosen,Tenaga Kependidikan,Tendik'],
            'alamat' => ['nullable', 'string'],
            'metode_pembayaran' => ['nullable', 'in:Tunai di loket,Transfer'],
            'password' => ['required', 'min:8', 'confirmed'],
            'bukti_pembayaran' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        try {
            $this->registrationService->submit($data, $request->file('bukti_pembayaran'));

            return redirect('/daftar')->with('success', 'Pendaftaran berhasil dikirim. Menunggu verifikasi dari Bendahara.');
        } catch (DomainException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan pendaftaran nasabah', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat mengirim pendaftaran.');
        }
    }

    public function verify(Request $request, int $id)
    {
        try {
            $result = $this->registrationService->verify($id, $request->user());
            $nasabah = $result['nasabah'];

            return back()->with('success', "Pendaftaran {$result['user']->nama_lengkap} diverifikasi. Akun aktif dengan nomor rekening {$nasabah->no_rekening}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pendaftaran tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memverifikasi pendaftaran nasabah', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat memverifikasi pendaftaran.');
        }
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        try {
            $this->registrationService->reject($id, $request->user(), $data['alasan']);

            return back()->with('success', 'Pendaftaran ditolak. Calon nasabah dapat melakukan registrasi ulang dengan bukti pembayaran valid.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pendaftaran tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menolak pendaftaran nasabah', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menolak pendaftaran.');
        }
    }
}
