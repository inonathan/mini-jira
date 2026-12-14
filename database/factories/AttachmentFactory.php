<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Attachment> */
class AttachmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
            'path' => 'tickets/'.fake()->unique()->uuid().'.pdf',
            'original_name' => 'rapport.pdf',
            'mime_type' => 'application/pdf',
            'size' => 2048,
        ];
    }
}
