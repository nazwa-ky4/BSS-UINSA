<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $namaLengkap,
        public readonly string $otpCode,
        public readonly int $ttlMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Reset Kata Sandi — BSS UINSA',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<p>Assalamu\'alaikum %s,</p><p>Kode OTP reset kata sandi Anda adalah: <strong>%s</strong></p><p>Kode ini berlaku selama %d menit dan hanya dapat digunakan satu kali.</p>',
                e($this->namaLengkap),
                e($this->otpCode),
                $this->ttlMinutes
            ),
        );
    }
}
