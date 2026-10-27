---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Task Plan: Fix LocaleMenu Globe Click Triggering Dark Theme

## Context
When users click the `LocalMenu/LocaleMenu` button (Globe icon), dark theme is being activated unexpectedly.

## Explore Findings
- `LocaleMenu` only toggles menu open/close from the globe button.
- `ThemeToggle` is rendered only when the menu is open.
- On mount, `ThemeToggle` computes initial theme using:
  1) `localStorage` (`kelor-theme`)
  2) fallback to `prefers-color-scheme: dark`
- This can force `.dark` class on first menu open even when current UI is light.

## Minimal Fix Strategy
1. Keep existing behavior for persisted choice (`localStorage`).
2. Before fallback to media query, read current DOM theme state from `document.documentElement.classList.contains("dark")`.
3. Use that current state as default to avoid theme mutation caused by opening the menu.

## Verification
- Open header, click globe icon: menu should open, theme should remain unchanged.
- Toggle theme from ThemeToggle: still switches and persists normally.

## Scope
- Included: `frontend/components/ThemeToggle.tsx`
- Excluded: database files and `.workplans` from commit per project rule.
