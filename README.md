# BurmaLab_Web — Interactive Physics Simulations Lab

Interactive mechanics simulation platform aligned with Myanmar's Grades 10–12 Physics curriculum.

## Features
- **16 Interactive Simulations:** Units & Measurement, Kinematics, Newton's Second Law, Friction, Inclined Plane, Momentum & Collisions, Conservation of Energy, Projectile Motion, Uniform Circular Motion, Torque & Equilibrium, Archimedes' Principle, Atwood Machine on Incline, Double Pulley System, Hooke's Law & Springs, Banked Curves, and Fluid Dynamics.
- **Mobile-Responsive Workspace:** Automatic HiDPI canvas scaling (`js/lab-enhancer.js`), normalized touch/pointer coordinates, and touch-friendly sliders.
- **Gamified Progress & Settings:** XP tracking (`+50 XP` per lab, `+20 XP` per chapter), daily login streaks, frame-rate controls (60/30 FPS), telemetry theme switching, and account security controls.
- **Security Hardening:** CSRF token protection across forms and API endpoints, `HttpOnly` SameSite session cookies, prepared PDO statements, and `.htaccess` / `router.php` path protection.

## Local Setup
1. Import `burmalab.sql` into MySQL (`CREATE DATABASE burmalab;`).
2. Configure `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` environment variables (or edit `includes/db.php`).
3. Run locally with PHP's built-in server:
   ```bash
   php -S localhost:8000 router.php
   ```
