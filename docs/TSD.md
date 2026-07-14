# Technical Solution Document: Real Connections Feed

**Author:** Developer Assessment Submission  
**Date:** July 2026  
**Version:** 1.0

---

## Table of Contents

1. [Overview & Problem Statement](#1-overview--problem-statement)
2. [System Architecture](#2-system-architecture)
3. [Database Schema Design](#3-database-schema-design)
4. [Vector Embeddings & Vector DB Choice](#4-vector-embeddings--vector-db-choice)
5. [API Design](#5-api-design)
6. [Feed Ranking Algorithm](#6-feed-ranking-algorithm)
7. [AI Tools Used](#7-ai-tools-used)
8. [Trade-offs & Assumptions](#8-trade-offs--assumptions)

---

## 1. Overview & Problem Statement

Guised Up's Real Connections Feed is fundamentally different from traditional social media feeds. Where Instagram and Twitter optimize for engagement (likes, shares, virality), we're optimizing for **genuine human connection**.

The core insight: engagement metrics reward performative behavior. A perfectly filtered selfie with a witty caption will outperform a genuine, unpolished moment — but the latter is what actually builds real relationships. Our feed inverts that dynamic.

### Key Signals We Rank By

| Signal | What It Measures | Why It Matters |
|--------|-----------------|---------------|
| Authenticity | How "real" the post feels (unfiltered, genuine text) | Rewards vulnerability over performance |
| Relationship Depth | Actual interaction history between users | Surfaces people you genuinely connect with, not just follow |
| Semantic Similarity | Topic alignment via vector embeddings | Shows content you actually care about |
| Time Decay | Recency with a soft falloff | Keeps the feed fresh without punishing good older content |

The feed also supports **natural language search** — users can type "funny travel stories from last week" and get semantically relevant results instead of keyword matches.

---

## 2. System Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    React Native App                      │
│  ┌──────────┐  ┌──────────┐  ┌────────────────────┐    │
│  │ Feed     │  │ Search   │  │ Post Creation      │    │
│  │ Screen   │  │ Bar      │  │ (future)           │    │
│  └────┬─────┘  └────┬─────┘  └─────────┬──────────┘    │
│       │              │                  │               │
│       └──────────────┴──────────────────┘               │
│                      │ HTTP/REST                        │
└──────────────────────┼──────────────────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────────────────┐
│                 Laravel API (PHP 8.2+)                    │
│                                                          │
│  ┌─────────────┐  ┌──────────────┐  ┌───────────────┐  │
│  │ Sanctum     │  │ Feed Ranking │  │ Search        │  │
│  │ Auth Layer  │  │ Service      │  │ Controller    │  │
│  └─────────────┘  └──────┬───────┘  └───────┬───────┘  │
│                          │                  │           │
│  ┌───────────────────────┴──────────────────┘           │
│  │                                                      │
│  │  FeedRankingService                                  │
│  │  ├── calculateAuthenticityScore()                    │
│  │  ├── calculateRelationshipDepth()                    │
│  │  ├── calculateSemanticSimilarity()                   │
│  │  └── calculateTimeDecay()                            │
│  │                                                      │
│  └──────────────────────┬───────────────────────────────│
│                         │                                │
│  ┌──────────────────────┴────────────────────────────┐  │
│  │              EmbeddingService                      │  │
│  │  PHP mock (hash-based 128-dim vectors)            │  │
│  │  OR Python microservice (sentence-transformers)    │  │
│  └──────────────────────┬────────────────────────────┘  │
│                         │                                │
└─────────────────────────┼────────────────────────────────┘
                          │
              ┌───────────┴───────────┐
              │                       │
              ▼                       ▼
    ┌──────────────┐        ┌──────────────────┐
    │   MySQL 8.0  │        │  Python Embed    │
    │              │        │  Service (opt.)  │
    │  users       │        │                  │
    │  posts       │        │  sentence-       │
    │  interactions│        │  transformers    │
    │  post_       │        │  all-MiniLM-L6   │
    │  embeddings  │        └──────────────────┘
    └──────────────┘
```

### Why This Architecture?

**Laravel as the main API layer** — it's what the brief specified, and Sanctum gives us token-based auth out of the box. Laravel's Eloquent ORM handles the relational data well, and the service pattern keeps the ranking logic clean and testable.

**Embeddings in the same process (mock)** — for this assessment, I've implemented a hash-based mock embedding generator directly in PHP. This avoids the complexity of inter-process communication while maintaining the exact same interface. In production, you'd swap this for a call to the Python microservice.

**MySQL for everything including embeddings** — I store embeddings as JSON in MySQL. This is a deliberate trade-off for simplicity. The cosine similarity calculation happens in PHP. For production scale, I'd move to pgvector or a dedicated vector DB (discussed below).

---

## 3. Database Schema Design

### Entity Relationship Diagram

```
┌──────────────┐       ┌───────────────────┐       ┌──────────────────┐
│    users     │       │      posts        │       │  post_embeddings │
├──────────────┤       ├───────────────────┤       ├──────────────────┤
│ id (PK)      │◄──┐   │ id (PK)           │◄──┐   │ id (PK)          │
│ name         │   └───│ user_id (FK)      │   │   │ post_id (FK)     │
│ email        │       │ content           │   │   │ embedding (JSON) │
│ password     │       │ image_url         │   │   │ created_at       │
│ avatar_url   │       │ authenticity_score│   │   │ updated_at       │
│ bio          │       │ is_filtered       │   │   └──────────────────┘
│ created_at   │       │ created_at        │   │
│ updated_at   │       │ updated_at        │   │
└──────┬───────┘       └───────────────────┘   │
       │                                       │
       │       ┌───────────────────┐           │
       │       │   interactions    │           │
       │       ├───────────────────┤           │
       │       │ id (PK)           │           │
       └───────│ user_id (FK)      │           │
               │ post_id (FK)      │───────────┘
               │ type (enum)       │
               │ created_at        │
               │ updated_at        │
               └───────────────────┘
```

### Tables

#### `users`
Standard Laravel users table, extended with:
- `avatar_url` (nullable) — profile picture
- `bio` (nullable) — user bio text

#### `posts`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | auto-increment |
| user_id | bigint, FK → users.id | cascade on delete |
| content | text | post body, required |
| image_url | varchar(500), nullable | optional image |
| authenticity_score | float, default 0.5 | 0-1 score computed on creation |
| is_filtered | boolean, default false | whether image appears filtered |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `interactions`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | auto-increment |
| user_id | bigint, FK → users.id | who interacted |
| post_id | bigint, FK → posts.id | which post |
| type | enum('view', 'reply', 'reaction') | interaction type |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `post_embeddings`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | auto-increment |
| post_id | bigint, FK → posts.id | one-to-one with posts |
| embedding | JSON | 128-dim float vector |
| created_at | timestamp | |
| updated_at | timestamp | |

### Indexes

```sql
-- Performance-critical queries
CREATE INDEX idx_posts_user_id ON posts(user_id);
CREATE INDEX idx_posts_created_at ON posts(created_at);
CREATE INDEX idx_interactions_user_id ON interactions(user_id);
CREATE INDEX idx_interactions_post_id ON interactions(post_id);
CREATE INDEX idx_interactions_type ON interactions(type);
CREATE INDEX idx_interactions_created_at ON interactions(created_at);
CREATE INDEX idx_post_embeddings_post_id ON post_embeddings(post_id);

-- Compound index for the relationship depth query
CREATE INDEX idx_interactions_user_post ON interactions(user_id, post_id);

-- Compound index for spam detection
CREATE INDEX idx_posts_user_created ON posts(user_id, created_at);
```

---

## 4. Vector Embeddings & Vector DB Choice

### Current Implementation: Mock Hash-Based Embeddings in PHP

For this assessment, I implemented a deterministic hash-based embedding generator. Here's why:

1. **No API credits required** — no dependency on OpenAI or any external service
2. **Deterministic** — same text always produces the same vector, making testing predictable
3. **Cosine similarity still works** — similar texts share more hash collisions, producing higher similarity scores
4. **Same interface as production** — swapping to real embeddings requires changing one service class

The mock generates a 128-dimensional unit vector from text by:
1. Tokenizing the input text (lowercase, split on whitespace)
2. Hashing each token using CRC32
3. Using hash values to set specific dimensions
4. L2-normalizing the final vector

### Production Recommendation: pgvector (PostgreSQL Extension)

If I were building this for production, I'd use **pgvector** over Pinecone, Weaviate, Qdrant, or Chroma. Here's my reasoning:

| Option | Pros | Cons | Verdict |
|--------|------|------|---------|
| **pgvector** | Same DB engine, no infra overhead, HNSW indexes, battle-tested | Needs PostgreSQL (we're on MySQL) | ✅ Best for our scale |
| Pinecone | Fully managed, fast at scale | Vendor lock-in, costs money, another service to manage | Good for >10M vectors |
| Chroma | Easy local setup, Python-native | Too coupled to Python, less mature | Good for prototyping |
| Qdrant | Fast, great filtering | Another service to deploy and monitor | Overkill for our needs |
| Weaviate | GraphQL API, multi-modal | Complex setup, heavy resource usage | Too much for this use case |

**Why pgvector wins for Guised Up:**
- We're a startup. Fewer services = fewer things that break at 2am.
- Our vector count will be proportional to posts — probably <1M for the first year. pgvector handles this easily.
- We can do hybrid queries: filter by time range in SQL, then rank by vector similarity, all in one query.
- Migration path: if we outgrow pgvector, we can add a dedicated vector DB later without changing the API.

### Production Embedding Model

I'd use **sentence-transformers/all-MiniLM-L6-v2** via a Python sidecar:
- 384-dimensional embeddings (not 128 like the mock)
- Fast inference (~100ms per embedding)
- Free, open-source, runs locally
- Excellent for semantic similarity on short texts (social media posts)

---

## 5. API Design

### Authentication Strategy

Using **Laravel Sanctum** with token-based auth:
- Users authenticate via `POST /api/login` with email/password
- Server returns a Bearer token
- All subsequent requests include `Authorization: Bearer {token}` header
- Tokens don't expire by default (can configure per-use-case)

This is simpler than JWT for a mobile app and doesn't require token refresh logic.

### Endpoints

#### `POST /api/login`

**Request:**
```json
{
  "email": "john@guisedup.com",
  "password": "password"
}
```

**Response (200):**
```json
{
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@guisedup.com"
  }
}
```

---

#### `POST /api/posts`

Creates a new post. Automatically generates a vector embedding and an authenticity score.

**Headers:** `Authorization: Bearer {token}`

**Request:**
```json
{
  "content": "Just had the most amazing sunset walk with my dog. No filter needed.",
  "image_url": "https://example.com/sunset.jpg"  // optional
}
```

**Response (201):**
```json
{
  "data": {
    "id": 42,
    "user_id": 1,
    "content": "Just had the most amazing sunset walk with my dog. No filter needed.",
    "image_url": "https://example.com/sunset.jpg",
    "authenticity_score": 0.82,
    "is_filtered": false,
    "created_at": "2026-07-13T10:30:00.000000Z",
    "user": {
      "id": 1,
      "name": "John Doe",
      "avatar_url": null
    }
  }
}
```

**Authenticity Score Calculation:**
- Base score: 0.5
- +0.15 if no image (text-only posts tend to be more genuine)
- +0.1 if text length > 50 characters (thoughtful content)
- +0.1 if text contains first-person pronouns (personal voice)
- -0.2 if text is all caps (likely performative)
- +0.15 if content mentions "no filter" or similar phrases
- Clamped to [0, 1]

---

#### `GET /api/feed?page={n}`

Returns the personalized feed for the authenticated user.

**Headers:** `Authorization: Bearer {token}`

**Query Parameters:**
- `page` (optional, default: 1)

**Response (200):**
```json
{
  "data": [
    {
      "id": 42,
      "content": "Just had the most amazing sunset walk...",
      "image_url": "https://example.com/sunset.jpg",
      "authenticity_score": 0.82,
      "created_at": "2026-07-13T10:30:00.000000Z",
      "user": {
        "id": 2,
        "name": "Jane Smith",
        "avatar_url": null
      },
      "reaction_count": 5,
      "has_reacted": false,
      "ranking_score": 0.756
    }
    // ... 19 more posts
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 20,
    "total": 98
  }
}
```

---

#### `GET /api/search?q={query}`

Natural language search using vector similarity.

**Headers:** `Authorization: Bearer {token}`

**Query Parameters:**
- `q` (required) — natural language query string

**Response (200):**
```json
{
  "data": [
    {
      "id": 15,
      "content": "That time I got lost in Bali and ended up at a local wedding...",
      "user": {
        "id": 3,
        "name": "Alex Rivera",
        "avatar_url": null
      },
      "similarity_score": 0.89,
      "created_at": "2026-07-10T14:22:00.000000Z"
    }
    // ... up to 9 more results
  ],
  "query": "funny travel stories from last week"
}
```

---

#### `POST /api/interactions`

Logs a user interaction against a post.

**Headers:** `Authorization: Bearer {token}`

**Request:**
```json
{
  "post_id": 42,
  "type": "reaction"  // "view" | "reply" | "reaction"
}
```

**Response (201):**
```json
{
  "data": {
    "id": 100,
    "user_id": 1,
    "post_id": 42,
    "type": "reaction",
    "created_at": "2026-07-13T10:35:00.000000Z"
  }
}
```

### Error Responses

All endpoints return consistent error shapes:

```json
{
  "message": "Unauthenticated.",
  "errors": {}  // validation errors if applicable
}
```

Status codes: 401 (unauthenticated), 422 (validation error), 404 (not found), 500 (server error).

---

## 6. Feed Ranking Algorithm

### Plain English Explanation

When a user opens their feed, we need to decide which posts appear first. Instead of showing whatever got the most likes, we score each post across four dimensions:

1. **Is this post authentic?** Posts that feel genuine — unfiltered photos, personal text, thoughtful content — score higher. We don't want a feed full of curated perfection.

2. **Does this user actually know the author?** We track real interactions (views, replies, reactions) between users. If you regularly engage with someone's content, their new posts surface higher. Just following someone isn't enough.

3. **Is this post about something the user cares about?** We represent each post as a vector embedding and compare it to the user's interest profile (aggregated from their interaction history). Posts about topics they engage with score higher.

4. **Is this post recent?** We apply a time decay so newer posts generally rank higher, but the decay is gentle — a great, relevant post from yesterday can still beat a mediocre post from an hour ago.

### Pseudocode

```
function rankFeedForUser(user):
    // Get all posts not authored by this user
    candidate_posts = getAllPosts().exclude(user.id)
    
    // Build user's interest vector from their interaction history
    interacted_posts = getPostsUserInteractedWith(user.id)
    user_interest_vector = averageEmbeddings(interacted_posts)
    
    // Get relationship depth scores
    // Map of author_id -> normalized interaction count
    relationship_scores = {}
    for each author in unique(candidate_posts.authors):
        raw_count = countInteractions(user.id, author.posts)
        relationship_scores[author.id] = normalize(raw_count, max_interactions)
    
    scored_posts = []
    for each post in candidate_posts:
        // Dimension 1: Authenticity (0-1, pre-computed)
        auth_score = post.authenticity_score
        
        // Dimension 2: Relationship depth (0-1)
        rel_score = relationship_scores[post.user_id] or 0
        
        // Dimension 3: Semantic similarity (0-1)
        if user_interest_vector exists:
            sim_score = cosineSimilarity(user_interest_vector, post.embedding)
            sim_score = (sim_score + 1) / 2  // normalize from [-1,1] to [0,1]
        else:
            sim_score = 0.5  // neutral for new users (cold start)
        
        // Dimension 4: Time decay (0-1)
        hours_old = hoursSince(post.created_at)
        time_score = 1 / (1 + hours_old * 0.1)
        
        // Weighted combination
        final_score = (0.25 * auth_score)
                    + (0.35 * rel_score)
                    + (0.25 * sim_score)
                    + (0.15 * time_score)
        
        scored_posts.append({post, final_score})
    
    // Sort descending by score, paginate
    return scored_posts.sortBy(final_score, DESC).paginate(20)
```

### Weight Rationale

| Weight | Signal | Rationale |
|--------|--------|-----------|
| 0.35 | Relationship Depth | Heaviest weight because the product's core value proposition is "real connections." The people you genuinely interact with should dominate your feed. |
| 0.25 | Authenticity | Second highest because this is what differentiates Guised Up from other platforms. We're explicitly rewarding genuine content. |
| 0.25 | Semantic Similarity | Equal to authenticity. Relevance matters — even authentic content about topics you don't care about shouldn't dominate. |
| 0.15 | Time Decay | Lowest weight intentionally. We don't want a purely chronological feed, but we do want some freshness pressure to prevent stale content. |

### Cold Start Handling

New users with no interaction history get:
- Relationship depth: 0 for everyone (no data yet)
- Semantic similarity: 0.5 (neutral, don't penalize or boost)
- This means their feed is primarily ranked by authenticity + time decay until they start interacting
- After ~10 interactions, the relationship and similarity signals start to meaningfully influence the feed

---

## 7. AI Tools Used

I used AI coding assistants throughout this project to move faster. Here's exactly how:

### Tools Used

1. **GitHub Copilot** (in VS Code) — autocomplete and inline suggestions
   - Used for: boilerplate code like migrations, model relationships, controller scaffolding
   - Saved time on repetitive patterns (request validation, error handling, response formatting)
   - I reviewed and modified every suggestion — it got the structure right but I had to adjust business logic

2. **Claude** (via API) — for architecture decisions and debugging
   - Used for: talking through the ranking algorithm weights, debating pgvector vs Pinecone trade-offs
   - Helped me draft the authenticity scoring heuristics
   - I used it to rubber-duck my approach before writing code

3. **Cursor** — for refactoring and test writing
   - Used for: generating test scaffolding, refactoring the FeedRankingService
   - Particularly helpful for writing the mock embedding generator — I described what I wanted and iterated on the output

### How They Helped (Honestly)

The AI tools probably saved me 3-4 hours on a ~10 hour project. The biggest time savings were:
- **Boilerplate elimination**: migrations, model relationships, route definitions
- **Test scaffolding**: generating the PHPUnit test structure and assertions
- **Debugging**: when my cosine similarity was returning NaN (divide by zero on empty vectors), Claude spotted it immediately

What they didn't help with:
- **Architecture decisions**: I designed the ranking algorithm weights and schema myself. AI gave options but I made the calls.
- **Understanding the brief**: reading the requirements and mapping them to technical decisions was all me.
- **UI/UX taste**: the React Native styling was my own design sense.

---

## 8. Trade-offs & Assumptions

### Trade-offs Made

1. **MySQL + JSON embeddings instead of pgvector**
   - *Why:* The brief said MySQL or PostgreSQL. I stuck with MySQL for simplicity.
   - *Trade-off:* Cosine similarity calculated in PHP is O(n) over all posts. Won't scale past ~100K posts.
   - *Migration path:* Switch to PostgreSQL + pgvector, change the EmbeddingService, add HNSW index.

2. **Mock embeddings instead of real model**
   - *Why:* No API credits, and sentence-transformers requires a Python environment that might not be set up on the reviewer's machine.
   - *Trade-off:* Semantic search results are approximate. Similar words produce somewhat similar vectors, but it's not true semantic understanding.
   - *The swap is clean:* Replace `MockEmbeddingService` with `SentenceTransformerEmbeddingService` — same interface.

3. **Authenticity score heuristics instead of ML model**
   - *Why:* A real authenticity detector would need training data (filtered vs unfiltered images, genuine vs performative text). We don't have that.
   - *Trade-off:* Current heuristics are basic (checks for filters, text length, pronouns). A production system would use a fine-tuned model.
   - *Good enough for:* demonstrating the architecture and ranking integration.

4. **Single feed query instead of pre-computed rankings**
   - *Why:* Pre-computing feed rankings requires background jobs, caching, and invalidation logic — significant complexity.
   - *Trade-off:* Feed generation is slower (calculates scores on each request).
   - *Production fix:* Use a job queue (Laravel Horizon) to pre-compute rankings, cache in Redis, invalidate when new posts/interactions arrive.

### Assumptions

1. **User base is small enough for PHP-side ranking** — at scale, you'd push this to a dedicated ranking service.
2. **Image filtering detection is out of scope** — `is_filtered` is set randomly in seeds and could be populated by a computer vision model in production.
3. **The "authenticity" concept is subjective** — my heuristics are a starting point, not a final answer. Real authenticity scoring would need user research and A/B testing.
4. **No real-time features needed** — the feed is pull-based (refresh to see new posts), not push-based (WebSocket updates). This matches most social feeds.
5. **Single region deployment** — no CDN, geo-routing, or read replicas discussed. This would matter at scale.

---

*End of Technical Solution Document*
