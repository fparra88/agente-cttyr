<?php
/**
 * Per-WhatsApp-number conversation history. Each distinct `from` number
 * gets its own isolated thread - a chat agent sharing one global history
 * across unrelated contacts would make no sense.
 */
class ConversationStore {

    public static function getOrCreateConversation(PDO $db, $waNumber) {
        $stmt = $db->prepare('SELECT id FROM conversations WHERE wa_number = ?');
        $stmt->execute(array($waNumber));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return (int) $row['id'];
        }

        $stmt = $db->prepare('INSERT INTO conversations (wa_number, created_at) VALUES (?, ?)');
        $stmt->execute(array($waNumber, gmdate('Y-m-d H:i:s')));
        return (int) $db->lastInsertId();
    }

    public static function appendMessage(PDO $db, $conversationId, $direction, $role, $body, $providerMessageId = null, $status = null, $errorMessage = null) {
        $stmt = $db->prepare(
            'INSERT INTO messages (conversation_id, direction, role, body, provider_message_id, status, error_message, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array($conversationId, $direction, $role, $body, $providerMessageId, $status, $errorMessage, gmdate('Y-m-d H:i:s')));

        $update = $db->prepare('UPDATE conversations SET last_message_at = ? WHERE id = ?');
        $update->execute(array(gmdate('Y-m-d H:i:s'), $conversationId));
    }

    /**
     * @return array list of ['role' => ..., 'content' => ...] oldest-first,
     *               ready to splice into an OpenAI messages array.
     */
    public static function getRecentHistory(PDO $db, $conversationId, $limit = 20) {
        $stmt = $db->prepare(
            'SELECT role, body FROM messages WHERE conversation_id = ? ORDER BY id DESC LIMIT ?'
        );
        $stmt->execute(array($conversationId, $limit));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = array_reverse($rows);

        $history = array();
        foreach ($rows as $row) {
            $history[] = array('role' => $row['role'], 'content' => $row['body']);
        }
        return $history;
    }
}
