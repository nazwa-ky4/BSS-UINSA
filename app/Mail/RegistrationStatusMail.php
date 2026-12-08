<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $namaLengkap,
        public readonly string $status,
        public readonly ?string $noRekening = null,
        public readonly ?string $alasanPenolakan = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->status === 'Aktif'
            ? 'Pendaftaran Nasabah Diterima — BSS UINSA'
            : 'Pendaftaran Nasabah Ditolak — BSS UINSA';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        if ($this->status === 'Aktif') {
            $html = sprintf(
                '<p>Assalamu\'alaikum %s,</p>'
                .'<p>Selamat! Pendaftaran Anda sebagai nasabah <strong>Bank Sampah Syariah (BSS) UINSA</strong> telah <strong>DITERIMA</strong> dan akun Anda kini aktif.</p>'
                .'<p>Nomor Rekening Anda: <strong>%s</strong></p>'
                .'<p>Silakan masuk ke portal nasabah melalui tautan berikut: <a href="%s">%s</a></p>'
                .'<p>Terima kasih telah bergabung bersama BSS UINSA.</p>',
                e($this->namaLengkap),
                e($this->noRekening ?? '-'),
                e(url('/masuk')),
                e(url('/masuk'))
            );
        } else {
            $html = sprintf(
                '<p>Assalamu\'alaikum %s,</p>'
                .'<p>Mohon maaf, pengajuan pendaftaran Anda sebagai nasabah <strong>Bank Sampah Syariah (BSS) UINSA</strong> saat ini <strong>DITOLAK</strong>.</p>'
                .'<p><strong>Alasan penolakan:</strong> %s</p>'
                .'<p>Anda dapat melakukan pendaftaran ulang menggunakan email yang sama dan bukti pembayaran yang valid melalui tautan berikut: <a href="%s">%s</a></p>',
                e($this->namaLengkap),
                e($this->alasanPenolakan ?? '-'),
                e(url('/daftar')),
                e(url('/daftar'))
            );
        }

        return new Content(htmlString: $html);
    }
}
