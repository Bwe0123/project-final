<?php
/**
 * API of the contact form. Guests can send messages too.
 */

declare(strict_types=1);

final class MessageController
{
    /** The same options as in the <select> of the contact page. */
    private const TOPICS = ['Question about a booking', 'Suggest a new route', "I'm a guide", 'Something else'];

    /** POST /api/messages */
    public function store(Request $request): array
    {
        $form = new Validator($request->body());

        (new MessageRepository())->create([
            'userId' => Auth::user()['id'] ?? null,
            'name' => $form->textBetween('name', 2, 80, 'Tell us your name', 'Name is too short'),
            'email' => $form->email(),
            'topic' => $form->oneOf('topic', self::TOPICS, 'Choose what your message is about'),
            'message' => $form->textBetween('message', 20, 1000, 'Write your message', 'Please write a bit more — at least 20 characters'),
        ]);
        return ['ok' => true];
    }
}
