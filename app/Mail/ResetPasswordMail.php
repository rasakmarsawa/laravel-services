<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $resetLink,
        public string $email
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your Password',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildHtml(),
        );
    }

    public function attachments(): array
    {
        return [];
    }

    private function buildHtml(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: #f8f9fa; border-radius: 8px; padding: 40px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <h1 style="color: #2c3e50; margin: 0; font-size: 28px;">Reset Your Password</h1>
        </div>
        
        <p style="font-size: 16px; color: #555; margin-bottom: 20px;">Hi there,</p>
        
        <p style="font-size: 16px; color: #555; margin-bottom: 20px;">You requested a password reset for your account. Click the button below to create a new password:</p>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="{$this->resetLink}" style="display: inline-block; background: #3498db; color: #ffffff; text-decoration: none; padding: 14px 28px; border-radius: 6px; font-size: 16px; font-weight: 600;">Reset Password</a>
        </div>
        
        <p style="font-size: 14px; color: #888; margin-bottom: 10px;">Or copy and paste this link into your browser:</p>
        <p style="font-size: 13px; color: #3498db; word-break: break-all; background: #f8f9fa; padding: 12px; border-radius: 4px; border: 1px solid #e9ecef;">{$this->resetLink}</p>
        
        <hr style="border: none; border-top: 1px solid #e9ecef; margin: 30px 0;">
        
        <p style="font-size: 14px; color: #888; margin-bottom: 10px;"><strong>This link expires in 30 minutes.</strong></p>
        
        <p style="font-size: 14px; color: #888; margin-bottom: 0;">If you didn't request this password reset, please ignore this email. Your password will remain unchanged.</p>
    </div>
    
    <div style="text-align: center; margin-top: 20px; padding: 20px;">
        <p style="font-size: 12px; color: #aaa; margin: 0;">&copy; ' . date('Y') . ' ' . config('app.name') . '. All rights reserved.</p>
    </div>
</body>
</html>
HTML;
    }

    private function buildText(): string
    {
        return "Reset Your Password\n\nHi there,\n\nYou requested a password reset for your account. Click the link below to create a new password:\n\n{$this->resetLink}\n\nThis link expires in 30 minutes.\n\nIf you didn't request this, please ignore this email.";
    }
}