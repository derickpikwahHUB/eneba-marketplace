# Game Marketplace Demo

A full-stack gaming marketplace inspired by Eneba, built as an internship homework project.

## Technology
- React and TypeScript with Vite
- PHP REST API
- SQLite database

## Features
- Dynamic database-backed homepage
- Product search with typo tolerance
- Platform and region filters and price sorting
- Product details with multiple seller offers
- Account registration and login
- Shopping cart and simulated checkout
- Digital demo keys and private order history

## Run locally

From the project directory, start the PHP backend:

php -S 127.0.0.1:8000 -t backend/public

In another terminal, enter the frontend directory:

npm install
npm run dev

Open http://localhost:5173.

The SQLite database and fictional products are created automatically. This is a demo only; no real payments or game keys are provided.

## Production build

In the frontend directory, run npm run build.