<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Queueable;

class UserImageUploadedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $images;
    public $user;

    public function __construct($images, $user)
    {
        $this->images = $images;
        $this->user = $user;
    }

    public function build()
    {
        return $this->subject('Plenty of Feet - Images Uploaded (Pending Approval)')
            ->view('emails.user_image_uploaded');
    }
}