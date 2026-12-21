<?php

namespace App\Mail;

use App\Models\CourseInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CourseInquiryReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly CourseInquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.newsletter_from.address'), config('mail.newsletter_from.name')),
            replyTo: [new Address($this->inquiry->email, $this->inquiry->name)],
            subject: "課程詢問：{$this->inquiry->course->label()}，{$this->inquiry->name}",
        );
    }

    public function content(): Content
    {
        // A plain HTML view, not Markdown, so visitor input is never rendered as links or formatting.
        return new Content(view: 'mail.course-inquiry');
    }
}
