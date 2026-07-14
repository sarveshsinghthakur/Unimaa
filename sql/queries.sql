-- =====================================================
-- Guised Up - SQL Challenge Queries
-- Real Connections Feed Assessment
-- =====================================================
-- These queries are written for MySQL 8.0+
-- Schema: users, posts, interactions (type: view/reply/reaction)
-- =====================================================


-- #D1: Top 10 most active users in the last 7 days
-- Ranked by total interactions (views + replies + reactions)
-- 
-- This counts all interaction types equally. If we wanted to weight them
-- differently (e.g., reactions worth more than views), we could use a 
-- CASE expression inside a SUM.

SELECT 
    u.id AS user_id,
    u.name,
    u.email,
    COUNT(i.id) AS total_interactions,
    SUM(CASE WHEN i.type = 'view' THEN 1 ELSE 0 END) AS view_count,
    SUM(CASE WHEN i.type = 'reply' THEN 1 ELSE 0 END) AS reply_count,
    SUM(CASE WHEN i.type = 'reaction' THEN 1 ELSE 0 END) AS reaction_count
FROM users u
INNER JOIN interactions i ON u.id = i.user_id
WHERE i.created_at >= NOW() - INTERVAL 7 DAY
GROUP BY u.id, u.name, u.email
ORDER BY total_interactions DESC
LIMIT 10;


-- #D2: Posts from users a given user interacts with most
-- Ordered by interaction frequency, limited to last 30 days
--
-- We first figure out which authors this user engages with the most,
-- then pull those authors' recent posts in that priority order.

SELECT 
    p.id AS post_id,
    p.content,
    p.created_at,
    p.user_id AS author_id,
    author.name AS author_name,
    freq.interaction_count
FROM posts p
INNER JOIN users author ON p.user_id = author.id
INNER JOIN (
    -- Subquery: count how often our user interacts with each post author
    SELECT 
        posts.user_id AS author_id,
        COUNT(interactions.id) AS interaction_count
    FROM interactions
    INNER JOIN posts ON interactions.post_id = posts.id
    WHERE interactions.user_id = ?  -- bind: target user_id
    GROUP BY posts.user_id
) freq ON p.user_id = freq.author_id
WHERE p.created_at >= NOW() - INTERVAL 30 DAY
ORDER BY freq.interaction_count DESC, p.created_at DESC;


-- #D3: Posts viewed 100+ times but with zero reactions
-- These are "ignored viral" posts — lots of views but nobody reacted.
-- Could indicate content that's seen but not engaging, or possibly spam.

SELECT 
    p.id AS post_id,
    p.user_id AS author_id,
    view_counts.view_count,
    p.created_at
FROM posts p
INNER JOIN (
    -- Count views per post, only posts with 100+ views
    SELECT post_id, COUNT(*) AS view_count
    FROM interactions
    WHERE type = 'view'
    GROUP BY post_id
    HAVING COUNT(*) > 100
) view_counts ON p.id = view_counts.post_id
LEFT JOIN (
    -- Find posts that have at least one reaction
    SELECT DISTINCT post_id
    FROM interactions
    WHERE type = 'reaction'
) reactions ON p.id = reactions.post_id
WHERE reactions.post_id IS NULL
ORDER BY view_counts.view_count DESC;


-- #D4: Potential spam detection
-- Users who created more than 20 posts in the last 24 hours.
-- This is a simple heuristic — a real spam system would also look at
-- content similarity, account age, IP patterns, etc.

SELECT 
    u.id AS user_id,
    u.name,
    u.email,
    COUNT(p.id) AS post_count
FROM users u
INNER JOIN posts p ON u.id = p.user_id
WHERE p.created_at >= NOW() - INTERVAL 24 HOUR
GROUP BY u.id, u.name, u.email
HAVING COUNT(p.id) > 20
ORDER BY post_count DESC;
