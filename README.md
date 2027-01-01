<img src="public/favicon.svg" alt="Todo Tally icon" width="80" height="80">

# Todo Tally

Every task, all accounted for.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)
![Inertia.js](https://img.shields.io/badge/Inertia.js-9553E9?style=for-the-badge&logo=inertia&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-3178C6?style=for-the-badge&logo=typescript&logoColor=white)
![Pest](https://img.shields.io/badge/Pest-F472B6?style=for-the-badge)
![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![SQL Server](https://img.shields.io/badge/SQL%20Server-CC2927?style=for-the-badge)
![Vite](https://img.shields.io/badge/Vite-646CFF?style=for-the-badge&logo=vite&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![GitHub Actions](https://img.shields.io/badge/GitHub%20Actions-181717?style=for-the-badge&logo=githubactions&logoColor=white)
![Azure Container Apps](https://img.shields.io/badge/Azure%20Container%20Apps-0078D4?style=for-the-badge)
![GitHub Packages](https://img.shields.io/badge/GitHub%20Packages-181717?style=for-the-badge&logo=github&logoColor=white)
![Azure SQL](https://img.shields.io/badge/Azure%20SQL-0078D4?style=for-the-badge)
![Claude Code](https://img.shields.io/badge/Claude%20Code-D97757?style=for-the-badge)
![Dependabot](https://img.shields.io/badge/Dependabot-025E8C?style=for-the-badge&logo=dependabot&logoColor=white)

## Contents

- [Overview](#overview)
    - [The Problem](#the-problem)
    - [The Idea](#the-idea)
- [Features](#features)
    - [Save the Tasks You Repeat](#save-the-tasks-you-repeat)
    - [See Them in One List](#see-them-in-one-list)
    - [Change or Delete Them](#change-or-delete-them)
    - [Keep It to Yourself](#keep-it-to-yourself)
- [How It Works](#how-it-works)
    - [Architecture](#architecture)
    - [From Merge to Production](#from-merge-to-production)
- [Getting Started](#getting-started)
    - [Prerequisites](#prerequisites)
    - [Setup](#setup)
    - [Optional Settings](#optional-settings)
    - [Running the Tests](#running-the-tests)
- [License](#license)

## Overview

### The Problem

Many everyday tasks and habits are the same from one day to the next. Writing them out each time is slow, and it makes them easy to forget. At the end of the day, it can also be hard to say what you got done.

### The Idea

Todo Tally is for planning what you do each day and ticking it off. The tasks and habits you repeat are saved as templates, so you write each one out once and use it again.

Today the app covers the templates. Daily lists, and ticking tasks off, are planned but not built yet.

## Features

### Save the Tasks You Repeat

Create a task template for anything you do often, such as "Water the plants". Each one has a name and, if you want one, a description, such as "Kitchen and living room".

No two of your templates can have the same name, so you don't end up with the same task twice. Capital letters make no difference, but emoji do: "Plants" and "Plants 🌱" can both exist.

### See Them in One List

The Task Templates page lists all your templates in alphabetical order, with their descriptions.

### Change or Delete Them

- **Edit** a template's name and description when the way you do the task changes.
- **Delete** a template you no longer need. The app asks you to confirm first, because it can't be undone.

### Keep It to Yourself

Everyone has their own account and only sees and changes their own templates. You can protect your account with two-factor sign-in or a passkey.

## How It Works

### Architecture

```mermaid
flowchart TB
    Pages["Vue pages<br/>in the browser"]

    subgraph Laravel["Laravel app"]
        Auth["Fortify<br/>accounts and sign-in"]
        Controllers["Controllers<br/>validation and policies"]
        Model["Task template model"]
    end

    DB[("SQL Server<br/>users and<br/>task templates")]

    Pages <-->|Inertia| Auth
    Pages <-->|Inertia| Controllers
    Controllers <--> Model
    Auth <--> DB
    Model <--> DB
```

Todo Tally is a single [Laravel](https://laravel.com/) app. Its pages are [Vue](https://vuejs.org/) components, and [Inertia.js](https://inertiajs.com/) passes data between them and Laravel's controllers, so there is no separate API. [Laravel Fortify](https://laravel.com/docs/13.x/fortify) handles accounts and sign-in.

Controllers check each request, and policies make sure a template belongs to the user before it is changed or deleted. Anyone else gets a "not found" page, so they can't tell it exists. Templates are kept in a [SQL Server](https://www.microsoft.com/sql-server) table, which also makes sure a user never has two with the same name.

### From Merge to Production

```mermaid
flowchart TB
    PR["Pull request"] -->|tests workflow| Checks["Code style, types<br/>and tests"]
    Checks --> Merge["Merge to main"]
    Merge -->|deploy workflow| Image["Production<br/>Docker image"]
    Image --> GHCR["GitHub Packages"]
    GHCR --> ACA["Azure Container Apps"]
    ACA <--> SQL[("Azure SQL")]
```

[GitHub Actions](https://github.com/features/actions) checks every pull request against a real [SQL Server](https://www.microsoft.com/sql-server) database. Merging to `main` builds the production [Docker](https://www.docker.com/) image, stores it in [GitHub Packages](https://github.com/features/packages) and updates the live app on [Azure Container Apps](https://azure.microsoft.com/products/container-apps).

The app runs any new database migrations as it starts. It scales to zero when nobody is using it, and its data is kept in a serverless [Azure SQL](https://azure.microsoft.com/products/azure-sql/database) database.

## Getting Started

The app runs in [Docker](https://www.docker.com/) through [Laravel Sail](https://laravel.com/docs/13.x/sail), which provides [PHP](https://www.php.net/), [Node.js](https://nodejs.org/), [Composer](https://getcomposer.org/) and [SQL Server](https://www.microsoft.com/sql-server).

### Prerequisites

- [Git](https://git-scm.com/downloads)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)

### Setup

1. Clone the repository:

    ```bash
    git clone https://github.com/rheannemcintosh/todo-tally.git
    cd todo-tally
    ```

2. Copy the environment file. It works as it is, but `DB_PASSWORD` becomes the database password, so change it if you share your machine:

    ```bash
    cp .env.example .env
    ```

3. Install the PHP dependencies, using a throwaway container so you don't need PHP on your machine:

    ```bash
    docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
    ```

4. Start the app and its database. The first run builds the image, which takes several minutes:

    ```bash
    ./vendor/bin/sail up -d
    ```

5. Create the app key, set up the database and install the frontend dependencies:

    ```bash
    ./vendor/bin/sail artisan key:generate
    ./vendor/bin/sail artisan migrate
    ./vendor/bin/sail npm install
    ```

6. Start the frontend development server, and leave it running:

    ```bash
    ./vendor/bin/sail npm run dev
    ```

The app is at `http://localhost:8000`. Register an account, open **Task Templates** and create your first template.

To stop the app, run `./vendor/bin/sail down`. Your data is kept for next time.

### Optional Settings

The app needs no API keys. If another project already uses one of its ports, set a free one in `.env` before starting it:

| Variable          | What it sets                                                                |
| ----------------- | --------------------------------------------------------------------------- |
| `APP_PORT`        | The app's port, `8000` by default. Change the port in `APP_URL` to match.   |
| `VITE_PORT`       | The frontend development server's port, `5173` by default.                  |
| `FORWARD_DB_PORT` | The port for connecting a database client to SQL Server, `1433` by default. |

### Running the Tests

The tests need the app running and the frontend built. If the frontend development server is running, stop it with Ctrl+C first, then build:

```bash
./vendor/bin/sail npm run build
```

Check the PHP code style with [Pint](https://laravel.com/docs/13.x/pint) and its types with [Larastan](https://github.com/larastan/larastan), then run the [Pest](https://pestphp.com/) tests. They use their own database, so your data is safe:

```bash
./vendor/bin/sail composer test
```

Check the frontend's formatting, code style and types:

```bash
./vendor/bin/sail npm run check
./vendor/bin/sail npm run types:check
```

## License

Copyright © 2026 Rheanne McIntosh. All rights reserved. This repository is public to view, but no licence is granted to use, copy, modify or distribute the code.
