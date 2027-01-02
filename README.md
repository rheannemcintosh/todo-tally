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
    - [What Comes Next](#what-comes-next)
- [Features](#features)
    - [Save the Tasks You Repeat](#save-the-tasks-you-repeat)
    - [Start a List for Your Day](#start-a-list-for-your-day)
    - [Fit the List to the Day](#fit-the-list-to-the-day)
    - [Tick Things Off](#tick-things-off)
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

Most of what fills a day happens again and again: brushing your teeth in the morning and the evening, making each meal, emptying the dishwasher. People who like to track all of it end up copying the same tasks into a new list every day.

No two days are quite the same, either. A day in the office or away from home needs a different version of the same routine, so the list has to be corrected by hand. Anything that isn't daily relies on remembering when it was last done. Other apps can repeat a task, but they don't fit the list to the kind of day you're having. [The full problem statement](product/problem-statement.md) sets this out in detail.

Todo Tally is built first for [the Thorough Tracker](product/personas.md#persona-1--the-thorough-tracker), who tracks everything they do in a day, and later for [the Household Helper](product/personas.md#persona-2--the-household-helper), who shares their home and does some of its regular tasks.

### The Idea

The [vision](product/vision.md) is a day you can set up in moments, with a list that already knows what you usually do and fits the kind of day you're having. Each task you repeat is written once, as a template. A few questions about the day, such as whether you're at home, then decide which templates go on your list.

Today the app covers the templates, a list for each day and ticking tasks off. Questions about the day are planned but not built yet, so for now you fit the list to your day by adding and removing tasks.

### What Comes Next

The [product strategy](product/strategy.md) sets the order of work. Next is putting the daily list in the order you usually do things, with a time of day for each task, and then the questions that fit it to your day. The [idea tree](product/capabilities.md) shows everything the product could do, and is also drawn as [a diagram](product/capability_tree.svg).

## Features

### Save the Tasks You Repeat

Create a task template for anything you do often, such as "Water the plants". Each one has a name and, if you want one, a description, such as "Kitchen and living room".

No two of your templates can have the same name, so you don't end up with the same task twice. Capital letters make no difference, but emoji do: "Plants" and "Plants 🌱" can both exist.

The Task Templates page lists them all in alphabetical order. You can edit one when the way you do the task changes, or delete one you no longer need. Lists you already have stay as they were.

### Start a List for Your Day

Start a list for a date, and every template marked **Add to every day** is already on it.

A day doesn't always end at midnight. Your list stays open until you start the next one, so anything you do in the early hours before going to bed still counts for the day before. Daily Lists always opens the newest list, and you can go back to earlier ones.

### Fit the List to the Day

- **Add** a task by searching your templates. You can add the same one twice, for something you do more than once that day.
- **Remove** a task that doesn't apply today. Its template and your other lists stay the same.

### Tick Things Off

Tick each task as you do it, and untick it if you change your mind. The top of the list shows how far you've got, such as "12 of 41 done". You can still tick things off on an earlier list if you forgot to.

### Keep It to Yourself

Everyone has their own account and only sees and changes their own templates and lists. You can protect your account with two-factor sign-in or a passkey.

## How It Works

### Architecture

```mermaid
flowchart TB
    Pages["Vue pages<br/>in the browser"]

    subgraph Laravel["Laravel app"]
        Auth["Fortify<br/>accounts and sign-in"]
        Controllers["Controllers<br/>validation and policies"]
        Models["Models<br/>task templates, daily lists<br/>and tasks"]
    end

    DB[("SQL Server<br/>users, task templates,<br/>daily lists and tasks")]

    Pages <-->|Inertia| Auth
    Pages <-->|Inertia| Controllers
    Controllers <--> Models
    Auth <--> DB
    Models <--> DB
```

Todo Tally is a single [Laravel](https://laravel.com/) app. Its pages are [Vue](https://vuejs.org/) components, and [Inertia.js](https://inertiajs.com/) passes data between them and Laravel's controllers, so there is no separate API. [Laravel Fortify](https://laravel.com/docs/13.x/fortify) handles accounts and sign-in.

Controllers check each request, and policies make sure a template, list or task belongs to the user before it is opened, changed or deleted. Anyone else gets a "not found" page, so they can't tell it exists. Everything is kept in [SQL Server](https://www.microsoft.com/sql-server), which also makes sure a user never has two templates with the same name or two lists for the same date.

A daily list holds its date, and each task belongs to one list. The time a task was ticked off is saved too, but never decides which day it counts for. Tasks copy their template's name and description, so past lists don't change when a template is edited or deleted.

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

The live app is private. Visitors have to sign in with Microsoft before they reach it, and only one account is let in. To try Todo Tally yourself, run it on your own machine with the steps below.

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

2. Copy the environment file. It works as it is, but `DB_PASSWORD` becomes the database password, so change it if you share your machine. SQL Server won't start with a weak one, so use at least eight characters, mixing capital letters, small letters and numbers:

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

The app is at `http://localhost:8000`. Register an account, open **Task Templates** and create your first template. Then open **Daily Lists** and start a list for today.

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

Copyright © 2026–2027 Rheanne McIntosh. All rights reserved. This repository is public to view, but no licence is granted to use, copy, modify or distribute the code.
