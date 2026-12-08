<?php

namespace App\Mail;

use App\Models\Brand;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BrandMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Brand $brand, public string $body, public bool $toSeller)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->toSeller
            ? 'Message about your brand application: '.$this->brand->name
            : 'Seller reply: '.$this->brand->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.brand-message', with: [
            'brand' => $this->brand,
            'body' => $this->body,
            'toSeller' => $this->toSeller,
            'actionUrl' => $this->toSeller ? route('seller.dashboard') : route('admin.brands.show', $this->brand->id),
        ]);
    }
}