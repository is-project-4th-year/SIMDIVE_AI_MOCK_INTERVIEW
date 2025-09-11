[![Review Assignment Due Date](https://classroom.github.com/assets/deadline-readme-button-22041afd0340ce965d47ae6ef1cefeee28c7c493a6346c4f15d667ab976d596c.svg)](https://classroom.github.com/a/fY9FAi32)
[![Open in Visual Studio Code](https://classroom.github.com/assets/open-in-vscode-2e0aaae1b6195c2367325f4f02e2d04e9abb55f0b24a779b69b11b9e10269abc.svg)](https://classroom.github.com/online_ide?assignment_repo_id=19909036&assignment_repo_type=AssignmentRepo)

[Git/Github Cheatsheet.](https://philomatics.com/git-cheatsheet-release)

138386 - Mohammed Firdaws Alnuur
# SimDive

SimDive is a SaaS platform for AI-powered interview practice and career readiness.

## Features

- Step-based onboarding flow with consent and resume upload
- Personalized dashboard with interview stats and history
- AI-driven mock interview sessions and feedback
- User profile page with onboarding details
- Modern React frontend (Vite, Tailwind CSS)
- Laravel backend API

## Tech Stack

- Frontend: React, Vite, Tailwind CSS
- Backend: Laravel (PHP)
- Database: MySQL/PostgreSQL (configurable)

## Getting Started

### Prerequisites
- Node.js & npm
- PHP & Composer
- MySQL or PostgreSQL

### Setup
1. Clone the repo:
	```bash
	git clone https://github.com/is-project-4th-year/SIMDIVE_AI_MOCK_INTERVIEW.git
	cd simdive
	```
2. Install backend dependencies:
	```bash
	composer install
	cp .env.example .env
	php artisan key:generate
	# Configure DB in .env
	php artisan migrate --seed
	```
3. Install frontend dependencies:
	```bash
	cd react-frontend
	npm install
	npm run dev
	```

### Running Locally
- Backend: `php artisan serve`
- Frontend: `npm run dev` (in `react-frontend`)
- Visit: [http://localhost:3000](http://localhost:3000)

## Folder Structure

- `app/` - Laravel backend code
- `react-frontend/` - React frontend app
- `database/` - Migrations, seeders, factories
- `public/` - Public assets
- `resources/` - Blade views, CSS, JS
- `routes/` - Laravel routes
- `src/components/` - React components
- `src/pages/` - React pages



## License

MIT

[![Review Assignment Due Date](https://classroom.github.com/assets/deadline-readme-button-22041afd0340ce965d47ae6ef1cefeee28c7c493a6346c4f15d667ab976d596c.svg)](https://classroom.github.com/a/fY9FAi32)
[![Open in Visual Studio Code](https://classroom.github.com/assets/open-in-vscode-2e0aaae1b6195c2367325f4f02e2d04e9abb55f0b24a779b69b11b9e10269abc.svg)](https://classroom.github.com/online_ide?assignment_repo_id=19909036&assignment_repo_type=AssignmentRepo)

[Git/Github Cheatsheet.](https://philomatics.com/git-cheatsheet-release)

138386 - Mohammed Firdaws Alnuur
