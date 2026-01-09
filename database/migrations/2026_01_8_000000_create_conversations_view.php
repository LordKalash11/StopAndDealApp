
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE MATERIALIZED VIEW conversations AS
            SELECT 
                ROW_NUMBER() OVER (ORDER BY m.listing_id, m.user1_id, m.user2_id) as id,
                m.listing_id,
                m.user1_id,
                m.user2_id,
                m.last_message_id,
                m.last_message_at,
                m.messages_count,
                m.unread_count_user1,
                m.unread_count_user2
            FROM (
                SELECT 
                    listing_id,
                    LEAST(sender_id, recipient_id) as user1_id,
                    GREATEST(sender_id, recipient_id) as user2_id,
                    MAX(id) as last_message_id,
                    MAX(created_at) as last_message_at,
                    COUNT(*) as messages_count,
                    SUM(CASE WHEN recipient_id = LEAST(sender_id, recipient_id) AND read_at IS NULL THEN 1 ELSE 0 END) as unread_count_user1,
                    SUM(CASE WHEN recipient_id = GREATEST(sender_id, recipient_id) AND read_at IS NULL THEN 1 ELSE 0 END) as unread_count_user2
                FROM messages
                WHERE deleted_at IS NULL
                GROUP BY listing_id, LEAST(sender_id, recipient_id), GREATEST(sender_id, recipient_id)
            ) m
        ");
        
        // Index sur la vue matérialisée
        DB::statement('CREATE UNIQUE INDEX conversations_unique_idx ON conversations (listing_id, user1_id, user2_id)');
        DB::statement('CREATE INDEX conversations_user1_idx ON conversations (user1_id, last_message_at DESC)');
        DB::statement('CREATE INDEX conversations_user2_idx ON conversations (user2_id, last_message_at DESC)');
    }

    public function down(): void
    {
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS conversations');
    }
};