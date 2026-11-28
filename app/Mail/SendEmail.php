<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendEmail extends Mailable
{
    use SerializesModels;

    public string $emailSubject;
    public array $data;
    public string $bladeView;

    public function __construct(
        string $emailSubject,
        array $data,
        string $bladeView
    ) {
        $this->emailSubject = $emailSubject;
        $this->data = $data;
        $this->bladeView = $bladeView;
    }

    public function build()
    {
        return $this
            ->subject($this->emailSubject)
            ->view($this->bladeView)
            ->with($this->data);
    }
}