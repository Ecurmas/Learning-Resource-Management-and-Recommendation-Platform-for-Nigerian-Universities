# Learning Resource Management Platform for Nigerian Universities

Modular PHP/MySQL system with signup/login, session-based student profiles, institutional knowledge, learning resource recommendations, REST APIs, and responsive student/admin UIs.

## Structure

- `backend/api/index.php` REST front controller
- `backend/auth` signup, login, logout, current session, and university-session bridging
- `backend/chatbot` OpenAI integration, chatbot service, chat logs
- `backend/knowledge` approved institutional guidance used as chatbot memory
- `backend/recommendation` resource matching and recommendation logging
- `backend/student` student profiles and academic challenge tracking
- `backend/admin` resource and log management service
- `backend/config` environment and database configuration
- `frontend` chat and recommendation interface
- `database/schema.sql` MySQL schema and starter resources

## Setup

1. Create a MySQL database by importing `database/schema.sql`.
2. Copy `.env.example` to `.env`.
3. Set `OPENAI_API_KEY` in `.env`.
4. Confirm the database values in `.env` match your XAMPP MySQL setup.
5. Run `database/migration_002_profiles_challenges.sql` if you already installed an older version.
6. Run `database/migration_003_auth_history.sql` if you already installed an older version.
7. Run `database/migration_004_institutional_memory_staff_sessions.sql` if you already installed an older version.
8. Visit `http://localhost/student_support/frontend/`.
9. Create the first account. The first account in a fresh installation becomes admin automatically.
10. Visit `http://localhost/student_support/frontend/admin.html` for the admin console.
11. Visit `http://localhost/student_support/frontend/staff.html` for the lecturer workspace.

The API also works through `backend/api/index.php`, for example:

`http://localhost/student_support/backend/api/index.php/chat/send`

If Apache rewrite is enabled, these clean endpoints also work:

`http://localhost/student_support/chat/send`

## API Examples

### POST `/auth/signup`

Request:

```json
{
  "full_name": "Ada Student",
  "email": "ada@example.edu",
  "password": "StrongPass123",
  "department": "Computer Science",
  "level": "200",
  "current_courses": ["CSC201", "MTH101"]
}
```

### POST `/auth/login`

Request:

```json
{
  "email": "ada@example.edu",
  "password": "StrongPass123"
}
```

### GET `/auth/me`

Returns the currently signed-in user. All student APIs now use the PHP session user, so the frontend does not send `user_id`.

### POST `/chat/send`

Request:

```json
{
  "message": "How should I prepare for my calculus exam?"
}
```

Response:

```json
{
  "response": "Create a revision plan that covers limits, derivatives, integration, and past questions...",
  "keywords": ["calculus", "exam", "derivatives", "integration"],
  "support_category": "exam_preparation",
  "urgency": "medium",
  "support_challenges": ["weak revision plan", "limited practice"],
  "recommended_actions": ["Create a daily revision timetable", "Practice past questions"],
  "recommendations": []
}
```

The chatbot identifies the student's academic support challenge, logs it, and returns recommendations in the same response.

### POST `/recommend`

Request:

```json
{
  "keywords": ["calculus", "exam"]
}
```

Response:

```json
{
  "recommendations": [
    {
      "title": "Calculus Lecture Notes",
      "course": "MTH101",
      "type": "PDF",
      "link": "https://ocw.mit.edu/courses/18-01sc-single-variable-calculus-fall-2010/",
      "description": "Single-variable calculus notes, worked examples, and practice material.",
      "difficulty": "beginner",
      "score": 8,
      "reason": "Matched MTH101 with exam_preparation and calculus."
    }
  ]
}
```

### POST `/profile`

Request:

```json
{
  "department": "Computer Science",
  "level": "200",
  "current_courses": ["CSC201", "MTH101"],
  "learning_style": "practice",
  "preferred_resource_types": ["PDF", "VIDEO"],
  "support_needs": ["exam preparation", "time management"],
  "academic_goals": "Improve exam performance and understand data structures."
}
```

### GET `/profile?user_id=1`

Returns the signed-in student's stored profile used for personalization.

### GET `/challenges`

Returns academic support challenges identified from chatbot conversations.

### GET `/history`

Returns previous chatbot conversations and previous resource recommendations for the signed-in student.

### POST `/chat/new`

Creates a new conversation session.

### GET `/chat/session?session_id=1`

Returns messages for a conversation session. The student UI restores the latest session after refresh.

### POST `/knowledge`

Staff/admin endpoint for approved institutional guidance.

```json
{
  "title": "How to make school fee payment",
  "category": "school_fees",
  "course": "",
  "question_patterns": ["How do I pay school fees?", "AAUA school fees payment"],
  "approved_answer": "1. Log in to the official student portal...",
  "keywords": ["school fees", "payment", "portal"],
  "is_active": true
}
```

### Admin Resource API

- `GET /admin/resources`
- `POST /admin/resources`
- `PUT /admin/resources/{id}`
- `DELETE /admin/resources/{id}`
- `GET /admin/logs`
- `GET /admin/students`
- `GET /staff/analytics`

Create resource request:

```json
{
  "title": "Data Structures Notes",
  "course": "CSC201",
  "type": "PDF",
  "link": "https://example.com/data-structures.pdf",
  "description": "Stacks, queues, linked lists, trees, and exam practice.",
  "department": "Computer Science",
  "level": "200",
  "learning_style": "practice",
  "difficulty": "intermediate",
  "keywords": ["data structures", "stacks", "queues", "trees", "csc201"],
  "is_active": true
}
```

## Study Objectives Coverage

- Student academic support challenges are identified by the chatbot and saved in `academic_challenges`.
- Real-time academic support is handled by `/chat/send` through OpenAI with structured JSON output.
- Approved institutional guidance is retrieved from `knowledge_base` and passed to the chatbot as authoritative context.
- Personalized learning materials are produced by combining chatbot keywords, requested course/material, current profile, and resource metadata.
- Recommendations are filtered so explicit course/material requests do not receive unrelated resources.
- Admins manage resources, institutional knowledge, students, and support logs through separated dashboard tabs.
- Lecturers can upload their own materials and view analytics for their resources.

## University System Integration

When embedded in an existing university portal, the API can use the existing PHP session instead of standalone signup/login. Before calling this app, the university system can set one of these session shapes:

```php
$_SESSION['student_profile'] = [
    'student_id' => 'U2026/1234',
    'full_name' => 'Ada Student',
    'email' => 'ada@student.university.edu',
    'department' => 'Computer Science',
    'level' => '200',
    'current_courses' => ['CSC201', 'MTH101'],
];
```

or:

```php
$_SESSION['student_id'] = 'U2026/1234';
$_SESSION['student_name'] = 'Ada Student';
$_SESSION['student_email'] = 'ada@student.university.edu';
$_SESSION['student_department'] = 'Computer Science';
$_SESSION['student_level'] = '200';
$_SESSION['student_courses'] = ['CSC201', 'MTH101'];
```

`/auth/me` will detect that session, create or resolve the local user, sync the student profile, and all chatbot/recommendation APIs will use that profile automatically.

## Security Notes

- The OpenAI API key is read server-side from `.env` or environment variables.
- SQL uses prepared statements.
- The frontend renders dynamic content with `textContent` to avoid injecting HTML.
- Basic file-backed rate limiting is applied per IP and endpoint bucket.
- Passwords are stored with PHP `password_hash`.
- Student, chat, recommendation, and admin APIs are session protected.
- Do not use an API key found in a public GitHub repository. If a key was exposed publicly, revoke it and create a new key in your OpenAI account.
- For production, restrict `CORS_ORIGIN`, add authenticated admin access, and run behind HTTPS.

## OpenAI Integration

The chatbot uses the OpenAI Responses API with a JSON schema output format so the backend receives:

- `response`: the academic answer
- `keywords`: normalized recommendation keywords

OpenAI's current API reference describes the Responses endpoint at `POST https://api.openai.com/v1/responses`, with `instructions`, `input`, `max_output_tokens`, and structured text output through JSON schema formatting.
