# Todo List App

Full-stack Todo List application built with Laravel 11 and Next.js 14.

## Features

- User authentication (register, login, logout)
- Create, read, update, and delete todos
- Task prioritization (low, medium, high)
- Upload PDF files with todos
- Mark todos as complete/incomplete
- Filter todos by priority
- Pagination support

## Requirements

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0

## Setup

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

Update `.env` with your MySQL credentials:
```
DB_CONNECTION=mysql
DB_DATABASE=todo_app
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Frontend

```bash
cd frontend
npm install
npm run dev
```

Create `.env.local`:
```
NEXT_PUBLIC_API_BASE_URL=http://localhost:8000
```

## Usage

1. Start backend: `php artisan serve` (runs on port 8000)
2. Start frontend: `npm run dev` (runs on port 3000)
3. Open http://localhost:3000 in your browser
4. Register an account and start managing your todos

## Tech Stack

- Laravel 11 (PHP 8.2+)
- Next.js 14
- MySQL 8.0
- Laravel Sanctum (Authentication)
- Zod (Validation)
- Tailwind CSS

