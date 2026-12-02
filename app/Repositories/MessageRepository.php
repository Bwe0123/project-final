<?php
/**
 * SQL for "messages" — the contact form. The admin reads them in the admin panel.
 */

declare(strict_types=1);

final class MessageRepository extends Repository
{
    public function create(array $message): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO messages (user_id, name, email, topic, message)
             VALUES (:userId, :name, :email, :topic, :message)
             RETURNING id',
            [
                'userId' => $message['userId'],
                'name' => $message['name'],
                'email' => $message['email'],
                'topic' => $message['topic'],
                'message' => $message['message'],
            ]
        );
    }

    /** Unread messages first, then the newest. */
    public function findAll(): array
    {
        $rows = $this->fetchAll('SELECT * FROM messages ORDER BY is_read, sent_at DESC');

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'userId' => $row['user_id'] === null ? null : (int) $row['user_id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'topic' => $row['topic'],
            'message' => $row['message'],
            'isRead' => (bool) $row['is_read'],
            'sentAt' => self::toIsoDateTime($row['sent_at']),
        ], $rows);
    }

    public function setRead(int $id, bool $isRead): bool
    {
        return $this->execute('UPDATE messages SET is_read = :isRead WHERE id = :id', ['id' => $id, 'isRead' => $isRead]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM messages WHERE id = :id', ['id' => $id]) > 0;
    }
}
